<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Builds the top-navbar notification feed.
 *
 * Everything is permission-aware and cached for a short window so the bell
 * never slows a page down. Every query is guarded with try/catch: if one
 * module's table is missing/mid-migration the rest of the feed still works.
 */
class NotificationService
{
    private const TTL_SECONDS = 120;

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return ['items' => [], 'total' => 0];
        }

        $cacheKey = 'acp.notify.' . $user->id . '.' . md5(json_encode([
            $user->role,
            $user->permissions,
        ]));

        return Cache::remember($cacheKey, now()->addSeconds(self::TTL_SECONDS), function () use ($user) {
            return $this->build($user);
        });
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    private function build(User $user): array
    {
        $items = [];

        if ($user->hasPermission('products') && Route::has('admin.reports.stock')) {
            $low = $this->count(function () {
                $products = Product::query()
                    ->where('min_stock_alert', '>', 0)
                    ->whereColumn('quantity', '<=', 'min_stock_alert')
                    ->count();

                $variants = ProductVariant::query()
                    ->where('min_stock_alert', '>', 0)
                    ->whereColumn('quantity', '<=', 'min_stock_alert')
                    ->count();

                return $products + $variants;
            });

            if ($low > 0) {
                $items[] = [
                    'key'   => 'low-stock',
                    'label' => 'Low stock items',
                    'hint'  => 'Inventory below alert level',
                    'count' => $low,
                    'icon'  => 'bi-exclamation-triangle-fill',
                    'tone'  => 'warning',
                    'url'   => route('admin.reports.stock'),
                ];
            }
        }

        if ($user->hasPermission('sales') && Route::has('admin.sales.held')) {
            $held = $this->count(fn () => Sale::query()->where('is_held', true)->count());

            if ($held > 0) {
                $items[] = [
                    'key'   => 'held-sales',
                    'label' => 'Held sales',
                    'hint'  => 'Parked carts waiting to resume',
                    'count' => $held,
                    'icon'  => 'bi-pause-circle-fill',
                    'tone'  => 'info',
                    'url'   => route('admin.sales.held'),
                ];
            }
        }

        if ($user->hasPermission('customers') && Route::has('admin.customers.index')) {
            $dues = $this->count(fn () => Customer::query()->where('balance', '>', 0)->count());

            if ($dues > 0) {
                $items[] = [
                    'key'   => 'customer-dues',
                    'label' => 'Customers with dues',
                    'hint'  => 'Outstanding receivables (udhar)',
                    'count' => $dues,
                    'icon'  => 'bi-person-dash-fill',
                    'tone'  => 'danger',
                    'url'   => route('admin.customers.index'),
                ];
            }
        }

        if ($user->hasPermission('suppliers') && Route::has('admin.suppliers.index')) {
            $payables = $this->count(fn () => Supplier::query()->where('balance', '>', 0)->count());

            if ($payables > 0) {
                $items[] = [
                    'key'   => 'supplier-payables',
                    'label' => 'Suppliers to pay',
                    'hint'  => 'Outstanding payables (adaigi)',
                    'count' => $payables,
                    'icon'  => 'bi-truck',
                    'tone'  => 'gold',
                    'url'   => route('admin.suppliers.index'),
                ];
            }
        }

        // Show the loudest three first; the bell badge carries the full total.
        usort($items, fn ($a, $b) => $b['count'] <=> $a['count']);
        $items = array_slice($items, 0, 6);

        return [
            'items' => $items,
            'total' => array_sum(array_column($items, 'count')),
        ];
    }

    private function count(callable $query): int
    {
        try {
            return (int) $query();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
