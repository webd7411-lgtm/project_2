<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'permissions',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'permissions'       => 'array',
    ];

    public static function allPermissions(): array
    {
        return [
            'dashboard'  => 'Dashboard',
            'categories' => 'Categories',
            'brands'     => 'Brands',
            'products'   => 'Products',
            'customers'  => 'Customers',
            'suppliers'  => 'Suppliers',
            'purchases'  => 'Purchases',
            'sales'      => 'Sales / POS',
            'returns'    => 'Returns',
            'expenses'   => 'Expenses',
            'reports'    => 'Reports',
            'barcode'    => 'Barcode',
            'settings'   => 'Settings',
            'users'      => 'Users',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        $perms = $this->permissions ?? [];
        return in_array($permission, $perms);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        $perms = $this->permissions ?? [];
        return count(array_intersect($permissions, $perms)) > 0;
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
