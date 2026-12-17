<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Ctrl + K command palette — live entity search.
 *
 * GET /admin/quick-search?q=...
 *
 * Returns grouped JSON results. Permission-gated per module, wildcard-escaped
 * LIKE patterns and hard limits so it always stays fast.
 */
class QuickSearchController extends Controller
{
    private const LIMIT = 5;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $term = trim((string) $request->query('q', ''));

        if (! $user || mb_strlen($term) < 2) {
            return response()->json(['groups' => []]);
        }

        $like = '%' . $this->escapeLike($term) . '%';
        $groups = [];

        if ($user->hasPermission('products') && Route::has('admin.products.show')) {
            $items = $this->safely(function () use ($like) {
                return Product::query()
                    ->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                          ->orWhere('barcode', 'like', $like);
                    })
                    ->orderBy('name')
                    ->limit(self::LIMIT)
                    ->get(['id', 'name', 'barcode', 'quantity'])
                    ->map(fn (Product $p) => [
                        'title'    => $p->name,
                        'subtitle' => trim(($p->barcode ? $p->barcode . ' · ' : '') . 'Stock: ' . rtrim(rtrim(number_format((float) $p->quantity, 2, '.', ''), '0'), '.')),
                        'url'      => route('admin.products.show', $p->id),
                        'icon'     => 'bi-box-seam-fill',
                    ])
                    ->all();
            });

            if ($items) {
                $groups[] = ['label' => 'Products', 'icon' => 'bi-box-seam-fill', 'items' => $items];
            }
        }

        if ($user->hasPermission('customers')) {
            $routeName = Route::has('admin.customers.show') ? 'admin.customers.show' : 'admin.customers.index';

            $items = $this->safely(function () use ($like, $routeName) {
                return Customer::query()
                    ->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                          ->orWhere('phone', 'like', $like);
                    })
                    ->orderBy('name')
                    ->limit(self::LIMIT)
                    ->get(['id', 'name', 'phone', 'balance'])
                    ->map(function (Customer $c) use ($routeName) {
                        $balance = (float) $c->balance;

                        return [
                            'title'    => $c->name,
                            'subtitle' => trim(($c->phone ? $c->phone . ' · ' : '') . ($balance > 0 ? 'Due: ' . number_format($balance, 0) : 'No dues')),
                            'url'      => route($routeName, $c->id),
                            'icon'     => 'bi-person-fill',
                        ];
                    })
                    ->all();
            });

            if ($items) {
                $groups[] = ['label' => 'Customers', 'icon' => 'bi-person-fill', 'items' => $items];
            }
        }

        if ($user->hasPermission('suppliers')) {
            $routeName = Route::has('admin.suppliers.show') ? 'admin.suppliers.show' : 'admin.suppliers.index';

            $items = $this->safely(function () use ($like, $routeName) {
                return Supplier::query()
                    ->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                          ->orWhere('phone', 'like', $like);
                    })
                    ->orderBy('name')
                    ->limit(self::LIMIT)
                    ->get(['id', 'name', 'phone', 'balance'])
                    ->map(fn (Supplier $s) => [
                        'title'    => $s->name,
                        'subtitle' => trim(($s->phone ? $s->phone . ' · ' : '') . 'Payable: ' . number_format((float) $s->balance, 0)),
                        'url'      => route($routeName, $s->id),
                        'icon'     => 'bi-truck',
                    ])
                    ->all();
            });

            if ($items) {
                $groups[] = ['label' => 'Suppliers', 'icon' => 'bi-truck', 'items' => $items];
            }
        }

        if ($user->hasPermission('sales') && Route::has('admin.sales.show')) {
            $items = $this->safely(function () use ($like) {
                return Sale::query()
                    ->where('invoice_number', 'like', $like)
                    ->orderByDesc('id')
                    ->limit(self::LIMIT)
                    ->get(['id', 'invoice_number', 'total', 'sale_date'])
                    ->map(fn (Sale $s) => [
                        'title'    => 'Invoice ' . $s->invoice_number,
                        'subtitle' => number_format((float) $s->total, 0) . ' · ' . optional($s->sale_date)->format('d M Y'),
                        'url'      => route('admin.sales.show', $s->id),
                        'icon'     => 'bi-receipt',
                    ])
                    ->all();
            });

            if ($items) {
                $groups[] = ['label' => 'Sales', 'icon' => 'bi-receipt', 'items' => $items];
            }
        }

        return response()->json(['groups' => $groups]);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }

    /**
     * A search group must never break the palette: swallow DB issues and
     * simply return no results for that group.
     */
    private function safely(callable $callback): array
    {
        try {
            return $callback() ?: [];
        } catch (Throwable $e) {
            // Never break the palette — but keep the failure discoverable.
            logger()->warning('Quick search group failed', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
