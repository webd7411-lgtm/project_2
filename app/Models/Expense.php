<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = ['category', 'account_id', 'amount', 'description', 'expense_date'];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
