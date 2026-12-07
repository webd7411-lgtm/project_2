<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Warehouse;

/**
 * Shared lookup / formatting helpers used by the AI action services.
 *
 * Every lookup refuses ambiguous names instead of guessing, so the AI can
 * never post money to the wrong customer, supplier or account.
 */
class AiRecordResolver
{
    public function resolveCustomer(string $value): Customer
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException('Customer ka naam batayein.');
        }

        if (ctype_digit($value)) {
            $byId = Customer::find((int) $value);
            if ($byId) {
                return $byId;
            }
        }

        $exact = Customer::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->get();
        if ($exact->count() === 1) {
            return $exact->first();
        }

        $matches = Customer::where('name', 'like', '%' . $value . '%')
            ->orWhere('phone', 'like', '%' . $value . '%')
            ->orderBy('name')
            ->take(6)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->isEmpty()) {
            throw new \RuntimeException('Customer "' . $value . '" nahi mila. Poora naam batayein ya Customers page se check karein.');
        }

        throw new \RuntimeException('Ek se zyada customer mil gaye: ' . $matches->pluck('name')->implode(', ') . '. Poora naam batayein.');
    }

    public function resolveSupplier(string $value): Supplier
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException('Vendor / supplier ka naam batayein.');
        }

        if (ctype_digit($value)) {
            $byId = Supplier::find((int) $value);
            if ($byId) {
                return $byId;
            }
        }

        $exact = Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->get();
        if ($exact->count() === 1) {
            return $exact->first();
        }

        $matches = Supplier::where('name', 'like', '%' . $value . '%')
            ->orWhere('phone', 'like', '%' . $value . '%')
            ->orderBy('name')
            ->take(6)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->isEmpty()) {
            throw new \RuntimeException('Vendor "' . $value . '" nahi mila. Poora naam batayein ya Vendors page se check karein.');
        }

        throw new \RuntimeException('Ek se zyada vendor mil gaye: ' . $matches->pluck('name')->implode(', ') . '. Poora naam batayein.');
    }

    public function resolveProduct(string $value): Product
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException('Product ka naam batayein.');
        }

        if (ctype_digit($value)) {
            $byId = Product::find((int) $value);
            if ($byId) {
                return $byId;
            }
        }

        $exact = Product::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->first();
        if ($exact) {
            return $exact;
        }

        $matches = Product::where('name', 'like', '%' . $value . '%')
            ->orWhere('barcode', 'like', '%' . $value . '%')
            ->orderBy('name')
            ->take(6)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->isEmpty()) {
            throw new \RuntimeException('Product "' . $value . '" nahi mila.');
        }

        throw new \RuntimeException('Ek se zyada product mil gaye: ' . $matches->pluck('name')->implode(', ') . '. Poora naam batayein.');
    }

    public function resolveWarehouse(string $value): Warehouse
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException('Warehouse ka naam batayein.');
        }

        $warehouses = Warehouse::where('status', true)->get();
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::all();
        }

        if ($warehouses->isEmpty()) {
            throw new \RuntimeException('Koi warehouse nahi bana. Pehle Warehouses page se warehouse banayein.');
        }

        $needle = mb_strtolower($value);

        $found = $warehouses->first(fn ($w) => mb_strtolower($w->name) === $needle)
            ?: $warehouses->first(fn ($w) => str_contains(mb_strtolower($w->name), $needle))
            ?: $warehouses->first(fn ($w) => str_contains($needle, mb_strtolower($w->name)));

        if (! $found) {
            throw new \RuntimeException('Warehouse "' . $value . '" nahi mila. Available: ' . $warehouses->pluck('name')->implode(', '));
        }

        return $found;
    }

    public function resolveAccount($value): Account
    {
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }

        if ($accounts->isEmpty()) {
            throw new \RuntimeException('Koi cash/bank account nahi bana. Pehle Finance > Accounts me account banayein.');
        }

        $value = trim((string) $value);

        if ($value !== '') {
            $needle = mb_strtolower($value);

            $found = $accounts->first(fn ($a) => mb_strtolower($a->name) === $needle)
                ?: $accounts->first(fn ($a) => str_contains(mb_strtolower($a->name), $needle))
                ?: $accounts->first(fn ($a) => str_contains($needle, mb_strtolower($a->name)));

            if (! $found) {
                throw new \RuntimeException('Account "' . $value . '" nahi mila. Available: ' . $accounts->pluck('name')->implode(', '));
            }

            return $found;
        }

        return $accounts->first(fn ($a) => str_contains(mb_strtolower($a->name), 'cash')) ?: $accounts->first();
    }

    public function positiveAmount($value, string $label): float
    {
        if (! is_numeric($value)) {
            throw new \RuntimeException($label . ' number me batayein.');
        }

        $amount = round((float) $value, 2);

        if ($amount <= 0) {
            throw new \RuntimeException($label . ' zero se zyada honi chahiye.');
        }

        if ($amount > 99999999) {
            throw new \RuntimeException($label . ' bohot zyada hai. Sahi amount batayein.');
        }

        return $amount;
    }

    public function nonNegative($value, string $label): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (! is_numeric($value)) {
            throw new \RuntimeException($label . ' number me batayein.');
        }

        $amount = round((float) $value, 2);

        if ($amount < 0) {
            throw new \RuntimeException($label . ' negative nahi ho sakti.');
        }

        if ($amount > 99999999) {
            throw new \RuntimeException($label . ' bohot zyada hai. Sahi amount batayein.');
        }

        return $amount;
    }

    public function cleanText($value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $max);
    }

    public function money(float $amount): string
    {
        $symbol = (string) Setting::getValue('currency_symbol', 'Rs.');

        return $symbol . number_format($amount, 2);
    }

    public function qty(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.') ?: '0';
    }
}
