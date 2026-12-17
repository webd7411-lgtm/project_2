<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'account_number',
        'bank_name',
        'branch',
        'opening_balance',
        'current_balance',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    public function transactions()
    {
        return $this->hasMany(FinanceTransaction::class, 'account_id');
    }

    public function incomingTransfers()
    {
        return $this->hasMany(FinanceTransaction::class, 'to_account_id');
    }

    public function sales()
    {
        return $this->hasMany(Sale::class, 'account_id');
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class, 'account_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'account_id');
    }

    public function returns()
    {
        return $this->hasMany(ProductReturn::class, 'account_id');
    }

    public function credit(float $amount): void
    {
        $this->increment('current_balance', $amount);
    }

    public function debit(float $amount): void
    {
        $this->decrement('current_balance', $amount);
    }
}
