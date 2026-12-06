<?php

namespace App\Services;

use App\Models\Purchase;

/**
 * Single source of truth for purchase receiving status and quantity math.
 * Status is always derived from quantities, never set by hand.
 */
class PurchaseTransitService
{
    public const STATUS_AWAITING_DISPATCH = 'awaiting_dispatch';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    private const EPSILON = 0.00001;

    /**
     * @return array{ordered:float,dispatched:float,received:float,damaged:float,short:float,pending:float,in_transit:float}
     */
    public function totals(Purchase $purchase): array
    {
        $purchase->loadMissing('items', 'bilties');

        $ordered = $received = $damaged = $short = 0.0;

        foreach ($purchase->items as $item) {
            $ordered += (float) $item->quantity;
            $received += (float) $item->received_quantity;
            $damaged += (float) $item->damaged_quantity;
            $short += (float) $item->short_quantity;
        }

        // A purchase counts as dispatched once any bilty is linked to it.
        $dispatched = $purchase->bilties->isNotEmpty() ? $ordered : 0.0;
        $accounted = $received + $damaged + $short;

        return [
            'ordered' => $ordered,
            'dispatched' => $dispatched,
            'received' => $received,
            'damaged' => $damaged,
            'short' => $short,
            'pending' => max(0.0, $ordered - $accounted),
            'in_transit' => max(0.0, $dispatched - $accounted),
        ];
    }

    /**
     * Recalculate and persist the purchase status from its quantities.
     */
    public function refreshStatus(Purchase $purchase): string
    {
        $totals = $this->totals($purchase);

        if ($purchase->is_cancelled) {
            $status = self::STATUS_CANCELLED;
        } elseif ($totals['received'] + $totals['damaged'] + $totals['short'] <= self::EPSILON) {
            $status = $totals['dispatched'] > 0 ? self::STATUS_IN_TRANSIT : self::STATUS_AWAITING_DISPATCH;
        } elseif ($totals['pending'] > self::EPSILON) {
            $status = self::STATUS_PARTIALLY_RECEIVED;
        } else {
            $status = self::STATUS_RECEIVED;
        }

        if ($purchase->status !== $status) {
            $purchase->forceFill(['status' => $status])->save();
        }

        return $status;
    }

    public static function label(?string $status): string
    {
        return match ($status) {
            self::STATUS_AWAITING_DISPATCH => 'Awaiting Dispatch',
            self::STATUS_IN_TRANSIT => 'In Transit',
            self::STATUS_PARTIALLY_RECEIVED => 'Partially Received',
            self::STATUS_RECEIVED => 'Fully Received',
            self::STATUS_CANCELLED => 'Cancelled',
            default => 'Unknown',
        };
    }

    public static function color(?string $status): string
    {
        return match ($status) {
            self::STATUS_AWAITING_DISPATCH => 'secondary',
            self::STATUS_IN_TRANSIT => 'primary',
            self::STATUS_PARTIALLY_RECEIVED => 'warning',
            self::STATUS_RECEIVED => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'dark',
        };
    }
}
