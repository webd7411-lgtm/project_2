<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bilty;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseTransitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BiltyController extends Controller
{
    protected PurchaseTransitService $transit;

    public function __construct(PurchaseTransitService $transit)
    {
        $this->transit = $transit;

        $this->middleware('permission:purchases.view')->only(['index', 'show', 'print']);
        $this->middleware('permission:purchases.create')->only(['create', 'store']);
        $this->middleware('permission:purchases.edit')->only(['edit', 'update']);
        $this->middleware('permission:purchases.delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $query = Bilty::with(['purchases.supplier', 'purchases.items']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('bilty_number', 'like', "%{$q}%")
                    ->orWhere('transport_company', 'like', "%{$q}%")
                    ->orWhere('vehicle_number', 'like', "%{$q}%")
                    ->orWhereHas('purchases', function ($p) use ($q) {
                        $p->where('purchase_number', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('transport_company')) {
            $query->where('transport_company', 'like', '%' . $request->transport_company . '%');
        }

        if ($request->filled('supplier_id')) {
            $query->whereHas('purchases', fn ($p) => $p->where('supplier_id', $request->supplier_id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from')) {
            $query->whereDate('dispatch_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('dispatch_date', '<=', $request->to);
        }

        $bilties = $query->latest('dispatch_date')->latest('id')->paginate(25)->withQueryString();
        $suppliers = Supplier::orderBy('name')->get();
        $transportCompanies = Bilty::whereNotNull('transport_company')->distinct()->orderBy('transport_company')->pluck('transport_company');

        return view('bilties.index', compact('bilties', 'suppliers', 'transportCompanies'));
    }

    public function create(Request $request)
    {
        $purchases = $this->linkablePurchases();
        $suppliers = Supplier::orderBy('name')->get();
        $preselected = array_filter([(int) $request->query('purchase_id')]);
        $biltyNumber = \App\Services\CodeGenerator::next('bilties', 'bilty_number', 'BLT');

        return view('bilties.create', compact('purchases', 'suppliers', 'preselected', 'biltyNumber'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $purchaseIds = $data['purchase_ids'];
        unset($data['purchase_ids']);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('bilties', 'public');
        }
        $data['created_by'] = Auth::id();
        $data['status'] = $data['status'] ?? 'in_transit';

        DB::transaction(function () use ($data, $purchaseIds) {
            $bilty = Bilty::create($data);
            $bilty->purchases()->sync($purchaseIds);

            Purchase::whereIn('id', $purchaseIds)->whereNull('dispatched_at')->update(['dispatched_at' => now()]);

            foreach (Purchase::whereIn('id', $purchaseIds)->get() as $purchase) {
                $this->transit->refreshStatus($purchase->load('items'));
            }
        });

        return redirect()->route('admin.bilties.index')->with('success', 'Bilty recorded. Linked purchases are now in transit.');
    }

    public function show(Bilty $bilty)
    {
        $bilty->load(['purchases.supplier', 'purchases.items.product', 'purchases.items.variant', 'receipts']);
        return view('bilties.show', compact('bilty'));
    }

    public function print(Bilty $bilty)
    {
        $bilty->load(['purchases.supplier', 'purchases.items.product', 'purchases.items.variant']);
        return view('bilties.print', compact('bilty'));
    }

    public function edit(Bilty $bilty)
    {
        $bilty->load('purchases');
        $purchases = $this->linkablePurchases($bilty);
        $suppliers = Supplier::orderBy('name')->get();

        return view('bilties.edit', compact('bilty', 'purchases', 'suppliers'));
    }

    public function update(Request $request, Bilty $bilty)
    {
        $data = $this->validated($request, $bilty);
        $purchaseIds = $data['purchase_ids'];
        unset($data['purchase_ids']);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('bilties', 'public');
        }

        DB::transaction(function () use ($bilty, $data, $purchaseIds) {
            $oldPurchaseIds = $bilty->purchases()->pluck('purchases.id')->all();
            $bilty->update($data);
            $bilty->purchases()->sync($purchaseIds);

            foreach (Purchase::whereIn('id', array_unique(array_merge($oldPurchaseIds, $purchaseIds)))->get() as $purchase) {
                $this->transit->refreshStatus($purchase->load('items'));
            }
        });

        return redirect()->route('admin.bilties.show', $bilty)->with('success', 'Bilty updated successfully.');
    }

    public function destroy(Bilty $bilty)
    {
        if ($bilty->receipts()->exists()) {
            return back()->with('error', 'Is bilty par goods receiving ho chuki hai, is liye delete nahi ho sakti.');
        }

        DB::transaction(function () use ($bilty) {
            $purchases = $bilty->purchases;
            $bilty->purchases()->detach();
            $bilty->delete();

            foreach ($purchases as $purchase) {
                $this->transit->refreshStatus($purchase->load('items'));
            }
        });

        return redirect()->route('admin.bilties.index')->with('success', 'Bilty deleted.');
    }

    /**
     * Non-cancelled purchases plus any already linked to this bilty (so an edit
     * can never silently unlink a purchase that was cancelled later).
     */
    protected function linkablePurchases(?Bilty $bilty = null)
    {
        $linked = $bilty ? $bilty->purchases()->pluck('purchases.id')->all() : [];

        return Purchase::with(['supplier', 'items'])
            ->where(function ($q) use ($linked) {
                $q->where('is_cancelled', false);
                if ($linked) {
                    $q->orWhereIn('id', $linked);
                }
            })
            ->latest()
            ->get();
    }

    protected function validated(Request $request, ?Bilty $bilty = null): array
    {
        $data = $request->validate([
            'bilty_number' => 'required|string|max:100|unique:bilties,bilty_number' . ($bilty ? ',' . $bilty->id : ''),
            'transport_company' => 'nullable|string|max:150',
            'bilty_date' => 'nullable|date',
            'dispatch_date' => 'nullable|date',
            'origin_city' => 'nullable|string|max:100',
            'destination_city' => 'nullable|string|max:100',
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:50',
            'expected_arrival_date' => 'nullable|date',
            'transport_charges' => 'nullable|numeric|min:0',
            'bilty_charges' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
            'status' => 'nullable|in:in_transit,arrived,cancelled',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'purchase_ids' => 'required|array|min:1',
            'purchase_ids.*' => 'exists:purchases,id',
        ]);

        foreach (['transport_charges', 'bilty_charges', 'other_charges'] as $money) {
            $data[$money] = (float) ($data[$money] ?? 0);
        }

        return $data;
    }
}
