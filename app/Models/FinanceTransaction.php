<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinanceTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_number',
        'type',             // payment_in, payment_out, transfer
        'category',         // customer_payment, supplier_payment, direct_income, direct_expense, transfer
        'account_id',
        'to_account_id',
        'customer_id',
        'supplier_id',
        'sale_id',
        'purchase_id',
        'amount',
        'payment_method',
        'payment_date',
        'reference_number',
        'notes',
        'user_id',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate unique voucher number
     */
    public static function generateVoucherNumber(string $type): string
    {
        $prefix = match($type) {
            'payment_in'  => 'PIN',
            'payment_out' => 'POUT',
            'transfer'    => 'TRF',
            default       => 'TX',
        };

        $dateStr = now()->format('Ymd');
        $count = self::whereDate('created_at', now()->toDateString())
            ->where('type', $type)
            ->count() + 1;

        return sprintf('%s-%s-%04d', $prefix, $dateStr, $count);
    }
}
