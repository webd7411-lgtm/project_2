<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\PurchaseTransitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GoodsReceiptController extends Controller
{
    protected InventoryService $inventory;
    protected PurchaseTransitService $transit;

    public function __construct(InventoryService $inventory, PurchaseTransitService $transit)
    {
        $this->inventory = $inventory;
        $this->transit = $transit;

        $this->middleware('permission:purchases.view')->only(['index', 'show', 'print']);
        $this->middleware('permission:purchases.create')->only(['create', 'store']);
        $this->middleware('permission:purchases.delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $query = GoodsReceipt::with(['purchase.supplier', 'bilty']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('grn_number', 'like', "%{$q}%")
                    ->orWhereHas('purchase', function ($p) use ($q) {
                        $p->where('purchase_number', 'like', "%{$q}%")
                            ->orWhere('supplier_invoice_no', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('from')) {
            $query->whereDate('receipt_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('receipt_date', '<=', $request->to);
        }

        $receipts = $query->latest('receipt_date')->latest('id')->paginate(25)->withQueryString();

        return view('grn.index', compact('receipts'));
    }

    public function create(Purchase $purchase)
    {
        if ($purchase->is_cancelled) {
            return redirect()->route('admin.purchases.show', $purchase)->with('error', 'Cancelled purchase receive nahi ho sakti.');
        }

        $purchase->load(['items.product', 'items.variant', 'supplier', 'bilties']);
        $totals = $this->transit->totals($purchase);

        if ($totals['pending'] <= 0) {
            return redirect()->route('admin.purchases.show', $purchase)->with('error', 'Is purchase ki poori quantity receive ho chuki hai.');
        }

        $grnNumber = \App\Services\CodeGenerator::next('goods_receipts', 'grn_number', 'GRN');

        return view('grn.create', compact('purchase', 'totals', 'grnNumber'));
    }

    public function store(Request $request, Purchase $purchase)
    {
        if ($purchase->is_cancelled) {
            return back()->with('error', 'Cancelled purchase receive nahi ho sakti.');
        }

        $request->validate([
            'grn_number' => 'required|string|unique:goods_receipts,grn_number',
            'receipt_date' => 'required|date',
            'bilty_id' => 'nullable|exists:bilties,id',
            'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.received' => 'nullable|numeric|min:0',
            'items.*.damaged' => 'nullable|numeric|min:0',
            'items.*.short' => 'nullable|numeric|min:0',
            'items.*.unit' => 'nullable|string',
            'items.*.remarks' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request, $purchase) {
                // Lock the purchase while receiving so two GRNs saved at the same
                // moment cannot both pass the pending-quantity check.
                $locked = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
                if ($locked->is_cancelled) {
                    throw new \RuntimeException('Cancelled purchase receive nahi ho sakti.');
                }

                $receipt = GoodsReceipt::create([
                    'grn_number' => $request->grn_number,
                    'purchase_id' => $locked->id,
                    'bilty_id' => $request->bilty_id,
                    'receipt_date' => $request->receipt_date,
                    'remarks' => $request->remarks,
                    'received_by' => Auth::id(),
                ]);

                $totalReceived = 0.0;
                $totalDamaged = 0.0;
                $totalShort = 0.0;
                $totalShortageCost = 0.0;

                foreach ($request->items as $row) {
                    // Re-read the line under lock so counters are never stale.
                    $item = PurchaseItem::where('purchase_id', $locked->id)
                        ->with('product')
                        ->lockForUpdate()
                        ->findOrFail($row['purchase_item_id']);
                    $product = $item->product;
                    if (!$product) {
                        continue;
                    }

                    $unit = $row['unit'] ?? ($item->unit ?: ($product->unit ?: 'pc'));
                    $factor = $this->unitFactor($product, $unit);

                    $received = (float) ($row['received'] ?? 0) * $factor;
                    $damaged = (float) ($row['damaged'] ?? 0) * $factor;
                    $short = (float) ($row['short'] ?? 0) * $factor;

                    if ($received <= 0 && $damaged <= 0 && $short <= 0) {
                        continue;
                    }

                    $remaining = $item->pending_quantity;
                    if (($received + $damaged + $short) > $remaining + 0.00001) {
                        throw new \RuntimeException(
                            "{$product->name}: receiving quantity (" . ($received + $damaged + $short) . ") pending quantity ({$remaining}) se zyada hai."
                        );
                    }

                    $previouslyReceived = (float) $item->received_quantity;

                    $receipt->items()->create([
                        'purchase_item_id' => $item->id,
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'unit' => $unit,
                        'ordered_quantity' => $item->quantity,
                        'previously_received_quantity' => $previouslyReceived,
                        'received_quantity' => $received,
                        'damaged_quantity' => $damaged,
                        'short_quantity' => $short,
                        'remarks' => $row['remarks'] ?? null,
                    ]);

                    // Only saleable (received) quantity enters physical stock.
                    if ($received > 0) {
                        $this->inventory->change($product, $received, [
                            'warehouse_id' => $locked->warehouse_id,
                            'variant_id' => $item->variant_id,
                            'type' => 'Purchase Received',
                            'reference_number' => $receipt->grn_number,
                            'unit' => $product->unit ?: 'pc',
                            'reason' => 'GRN ' . $receipt->grn_number . ' for Purchase #' . $locked->purchase_number,
                        ]);
                    }

                    $item->increment('received_quantity', $received);
                    $item->increment('damaged_quantity', $damaged);
                    $item->increment('short_quantity', $short);

                    if (($damaged + $short) > 0) {
                        $lineUnitCost = ((float) $item->quantity > 0)
                            ? (((float) $item->cost_price * (float) ($item->unit_quantity ?: $item->quantity)) / (float) $item->quantity)
                            : (float) ($product->purchase_price ?? 0);
                        $totalShortageCost += round(($damaged + $short) * $lineUnitCost, 2);
                    }

                    $totalReceived += $received;
                    $totalDamaged += $damaged;
                    $totalShort += $short;
                }

                if ($receipt->items()->count() === 0) {
                    throw new \RuntimeException('Koi quantity enter nahi ki gayi. Kam az kam ek item ki received/damaged/short quantity likhein.');
                }

                // Business rule: Reduce supplier payable for damaged/short goods not received into stock.
                if ($totalShortageCost > 0 && $locked->supplier_id) {
                    $supplier = Supplier::find($locked->supplier_id);
                    if ($supplier) {
                        $supplier->decrement('balance', $totalShortageCost);
                    }
                }

                $receipt->update([
                    'total_received' => $totalReceived,
                    'total_damaged' => $totalDamaged,
                    'total_short' => $totalShort,
                ]);

                $this->transit->refreshStatus($locked->load('items', 'bilties'));
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'Goods receiving save nahi ho saki. Dobara koshish karein.');
        }

        return redirect()->route('admin.purchases.show', $purchase)
            ->with('success', 'Goods receiving saved. Stock updated only for received quantities.');
    }

    public function show(GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load(['purchase.supplier', 'purchase.warehouse', 'bilty', 'items.product', 'items.variant', 'receivedBy']);
        return view('grn.show', compact('goodsReceipt'));
    }

    public function print(GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load(['purchase.supplier', 'purchase.warehouse', 'bilty', 'items.product', 'items.variant', 'receivedBy']);
        return view('grn.print', compact('goodsReceipt'));
    }

    /**
     * Deleting a GRN reverses exactly the stock it added (never more).
     */
    public function destroy(GoodsReceipt $goodsReceipt)
    {
        // Cancelling a purchase already reversed its received stock, so deleting
        // the GRN afterwards would remove the same pieces a second time.
        $goodsReceipt->loadMissing('purchase');
        if ($goodsReceipt->purchase?->is_cancelled) {
            return back()->with('error', 'Cancelled purchase ki GRN delete nahi ho sakti; uska stock pehle hi reverse ho chuka hai.');
        }

        try {
            DB::transaction(function () use ($goodsReceipt) {
                $goodsReceipt->load(['purchase', 'items']);

                $totalShortageCostReversed = 0.0;
                foreach ($goodsReceipt->items as $line) {
                    $item = PurchaseItem::find($line->purchase_item_id);
                    $product = $line->product;

                    if ($line->received_quantity > 0 && $product) {
                        $this->inventory->change($product, -(float) $line->received_quantity, [
                            'warehouse_id' => $goodsReceipt->purchase->warehouse_id,
                            'variant_id' => $line->variant_id,
                            'type' => 'GRN Reversal',
                            'reference_number' => $goodsReceipt->grn_number,
                            'unit' => $product->unit ?: 'pc',
                            'reason' => 'GRN ' . $goodsReceipt->grn_number . ' deleted',
                        ]);
                    }

                    $lineLostQty = (float) $line->damaged_quantity + (float) $line->short_quantity;
                    if ($lineLostQty > 0 && $item) {
                        $lineUnitCost = ((float) $item->quantity > 0)
                            ? (((float) $item->cost_price * (float) ($item->unit_quantity ?: $item->quantity)) / (float) $item->quantity)
                            : (float) ($product?->purchase_price ?? 0);
                        $totalShortageCostReversed += round($lineLostQty * $lineUnitCost, 2);
                    }

                    if ($item) {
                        $item->received_quantity = max(0, (float) $item->received_quantity - (float) $line->received_quantity);
                        $item->damaged_quantity = max(0, (float) $item->damaged_quantity - (float) $line->damaged_quantity);
                        $item->short_quantity = max(0, (float) $item->short_quantity - (float) $line->short_quantity);
                        $item->save();
                    }
                }

                if ($totalShortageCostReversed > 0 && $goodsReceipt->purchase?->supplier_id) {
                    $supplier = Supplier::find($goodsReceipt->purchase->supplier_id);
                    if ($supplier) {
                        $supplier->increment('balance', $totalShortageCostReversed);
                    }
                }

                $purchase = $goodsReceipt->purchase;
                $goodsReceipt->items()->delete();
                $goodsReceipt->delete();

                if ($purchase) {
                    $this->transit->refreshStatus($purchase->fresh('items'));
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'GRN delete nahi ho saki: ' . $e->getMessage());
        }

        return redirect()->route('admin.grn.index')->with('success', 'GRN deleted and its stock reversed.');
    }

    /**
     * Convert an entered quantity into base units (set -> pieces).
     */
    protected function unitFactor($product, ?string $unit): float
    {
        if ($unit && $product->sub_unit && strcasecmp($unit, $product->sub_unit) === 0 && $product->conversion_factor > 0) {
            return (float) $product->conversion_factor;
        }

        return 1.0;
    }
}
