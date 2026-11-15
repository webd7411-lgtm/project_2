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
        'phone',
        'password',
        'role',
        'role_id',
        'status',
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
            'finance'    => 'Finance & Accounts',
            'reports'    => 'Reports',
            'barcode'    => 'Barcode',
            'warehouses' => 'Warehouses',
            'stock-transfers' => 'Stock Transfers',
            'stock-adjustments' => 'Stock Adjustments',
            'settings'   => 'Settings',
            'users'      => 'Users',
        ];
    }

    public function roleRelation()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function roleName(): string
    {
        return $this->roleRelation?->name ?? ($this->role === 'admin' ? 'Administrator' : ucfirst($this->role ?? 'Staff'));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || ($this->roleRelation && $this->roleRelation->slug === 'admin');
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->status === 'inactive') {
            return false;
        }

        // Direct custom permissions override role permissions if explicitly set
        $hasCustom = is_array($this->permissions) && count($this->permissions) > 0;
        $perms = $hasCustom ? $this->permissions : ($this->roleRelation?->permissions ?? []);

        if (empty($perms)) {
            return false;
        }

        // 1. Direct exact match or all wildcard
        if (in_array($permission, $perms) || in_array('*', $perms)) {
            return true;
        }

        $parts = explode('.', $permission);
        $module = $parts[0];

        // 2. Module wildcard check (e.g. 'products.*')
        if (in_array($module . '.*', $perms)) {
            return true;
        }

        // 3. Backward compatibility: If has 'products', grants 'products.view', 'products.create', etc.
        if (in_array($module, $perms)) {
            return true;
        }

        // 4. If checking module e.g. 'products' or 'finance' for menu visibility, check if any sub-permission exists
        if (count($parts) === 1) {
            foreach ($perms as $p) {
                if (str_starts_with($p, $module . '.')) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->status === 'inactive') {
            return false;
        }

        foreach ($permissions as $p) {
            if ($this->hasPermission($p)) {
                return true;
            }
        }

        return false;
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
