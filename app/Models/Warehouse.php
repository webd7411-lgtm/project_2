<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = ['name', 'address', 'phone', 'status'];

    public static function getShopWarehouse()
    {
        return static::where('status', true)
            ->where(function ($q) {
                $q->where('name', 'like', '%shop%')
                  ->orWhere('name', 'like', '%counter%')
                  ->orWhere('name', 'like', '%dukan%')
                  ->orWhere('name', 'like', '%outlet%');
            })->first() 
            ?? static::where('status', true)->first()
            ?? static::first();
    }

    public static function getGodownWarehouse()
    {
        return static::where('status', true)
            ->where(function ($q) {
                $q->where('name', 'like', '%warehouse%')
                  ->orWhere('name', 'like', '%godown%')
                  ->orWhere('name', 'like', '%godam%');
            })->first();
    }

    public function stock()
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'warehouse_stock')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
