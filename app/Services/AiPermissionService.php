<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;

class AiPermissionService
{
    public const SETTING_KEY = 'ai_assistant_permissions';

    /**
     * All controllable read scopes for the AI's live business snapshot.
     */
    public static function readScopes(): array
    {
        return [
            'sales' => [
                'label'       => 'Sales Summary & Top Products',
                'description' => 'Today, yesterday, and monthly sales totals, paid/udhaar breakdown, and top selling items.',
                'icon'        => 'bi-cart-check-fill',
                'default'     => true,
            ],
            'purchases' => [
                'label'       => 'Purchases Summary',
                'description' => 'Today and monthly purchase totals and vendor purchase history.',
                'icon'        => 'bi-bag-fill',
                'default'     => true,
            ],
            'expenses' => [
                'label'       => 'Expenses Summary',
                'description' => 'Today and monthly shop expenses.',
                'icon'        => 'bi-receipt',
                'default'     => true,
            ],
            'customers' => [
                'label'       => 'Customer Udhaar & Ledgers',
                'description' => 'Total receivables, top customer dues, and individual customer ledger lookups.',
                'icon'        => 'bi-people-fill',
                'default'     => true,
            ],
            'suppliers' => [
                'label'       => 'Vendor Payables & Ledgers',
                'description' => 'Total payables, top vendor balances, and individual vendor ledger lookups.',
                'icon'        => 'bi-truck',
                'default'     => true,
            ],
            'accounts' => [
                'label'       => 'Cash & Bank Account Balances',
                'description' => 'Individual cash/bank account balances and total cash+bank.',
                'icon'        => 'bi-bank2',
                'default'     => true,
            ],
            'stock' => [
                'label'       => 'Inventory & Low Stock Alerts',
                'description' => 'Out-of-stock counts, low-stock items, and product stock quantities.',
                'icon'        => 'bi-boxes',
                'default'     => true,
            ],
            'product_cost' => [
                'label'       => 'Product Purchase / Cost Prices',
                'description' => 'Allow AI to see product purchase/cost price (off = only selling price & stock shown).',
                'icon'        => 'bi-currency-dollar',
                'default'     => true,
            ],
        ];
    }

    /**
     * All controllable AI actions (must match keys in AiActionService::definitions()).
     */
    public static function actionDefinitions(): array
    {
        return [
            'customer_payment' => [
                'label'       => 'Receive Customer Payment (Payment In)',
                'description' => 'Propose recording money received from a customer against their udhaar.',
                'icon'        => 'bi-cash-coin',
                'has_limit'   => true,
                'default'     => true,
            ],
            'add_expense' => [
                'label'       => 'Add Shop Expense',
                'description' => 'Propose recording a shop expense and deducting it from a cash/bank account.',
                'icon'        => 'bi-wallet2',
                'has_limit'   => true,
                'default'     => true,
            ],
            'stock_adjustment' => [
                'label'       => 'Stock Adjustment (Add / Subtract / Set)',
                'description' => 'Propose changing simple product stock quantities.',
                'icon'        => 'bi-sliders',
                'has_limit'   => false,
                'default'     => true,
            ],
            'print_slip' => [
                'label'       => 'Print Slip / Voucher / Invoice Link',
                'description' => 'Generate printable receipt or payment voucher links.',
                'icon'        => 'bi-printer-fill',
                'has_limit'   => false,
                'default'     => true,
            ],
            'quick_sale' => [
                'label'       => 'Quick Sale (Create Sale)',
                'description' => 'Create a POS sale bill: deduct stock, add cash to the account and record any udhaar.',
                'icon'        => 'bi-cart-check-fill',
                'has_limit'   => true,
                'default'     => true,
            ],
            'quick_purchase' => [
                'label'       => 'Quick Purchase (Create Purchase)',
                'description' => 'Create a vendor purchase bill (goods stay in transit until a GRN is received).',
                'icon'        => 'bi-bag-plus-fill',
                'has_limit'   => true,
                'default'     => true,
            ],
            'vendor_payment' => [
                'label'       => 'Vendor Payment (Payment Out)',
                'description' => 'Pay a vendor against their payable balance from a cash/bank account.',
                'icon'        => 'bi-cash-stack',
                'has_limit'   => true,
                'default'     => true,
            ],
            'account_transfer' => [
                'label'       => 'Account Transfer (Cash \u2194 Bank)',
                'description' => 'Transfer money between two cash/bank accounts.',
                'icon'        => 'bi-arrow-left-right',
                'has_limit'   => true,
                'default'     => true,
            ],
            'stock_transfer' => [
                'label'       => 'Stock Transfer (Warehouse to Warehouse)',
                'description' => 'Move a product\'s stock from one warehouse to another.',
                'icon'        => 'bi-box-seam',
                'has_limit'   => false,
                'default'     => true,
            ],
            'create_customer' => [
                'label'       => 'Create Customer',
                'description' => 'Add a new customer record with name, phone and address.',
                'icon'        => 'bi-person-plus-fill',
                'has_limit'   => false,
                'default'     => true,
            ],
            'create_supplier' => [
                'label'       => 'Create Vendor / Supplier',
                'description' => 'Add a new vendor / supplier record.',
                'icon'        => 'bi-truck',
                'has_limit'   => false,
                'default'     => true,
            ],
            'create_product' => [
                'label'       => 'Create Product',
                'description' => 'Add a new simple product with prices and optional opening stock.',
                'icon'        => 'bi-box-fill',
                'has_limit'   => false,
                'default'     => true,
            ],
            'create_test_products' => [
                'label'       => 'Create Test Products',
                'description' => 'Add up to 20 generated placeholder products for testing.',
                'icon'        => 'bi-boxes',
                'has_limit'   => false,
                'default'     => true,
            ],
            'update_customer' => [
                'label'       => 'Edit Customer',
                'description' => 'Change an existing customer\'s name, phone or address.',
                'icon'        => 'bi-pencil-square',
                'has_limit'   => false,
                'default'     => true,
            ],
            'update_supplier' => [
                'label'       => 'Edit Vendor / Supplier',
                'description' => 'Change an existing vendor\'s name, phone or address.',
                'icon'        => 'bi-pencil-square',
                'has_limit'   => false,
                'default'     => true,
            ],
            'update_product' => [
                'label'       => 'Edit Product (Name / Prices)',
                'description' => 'Change a product name, selling price, purchase price or low stock alert.',
                'icon'        => 'bi-pencil-square',
                'has_limit'   => false,
                'default'     => true,
            ],
            'cancel_sale' => [
                'label'       => 'Cancel / Void Sale',
                'description' => 'Void a sale invoice and reverse its stock, udhaar and account payment (admin only).',
                'icon'        => 'bi-x-octagon-fill',
                'has_limit'   => false,
                'default'     => false,
            ],
            'cancel_purchase' => [
                'label'       => 'Cancel / Void Purchase',
                'description' => 'Void a purchase bill and reverse received stock, payable and payment (admin only).',
                'icon'        => 'bi-x-octagon-fill',
                'has_limit'   => false,
                'default'     => false,
            ],
            'delete_expense' => [
                'label'       => 'Delete Expense',
                'description' => 'Delete an expense and refund the amount back to its account (admin only).',
                'icon'        => 'bi-trash3-fill',
                'has_limit'   => false,
                'default'     => false,
            ],
        ];
    }

    /**
     * Default configuration when nothing has been saved yet.
     */
    public static function defaults(): array
    {
        $read = [];
        foreach (self::readScopes() as $key => $meta) {
            $read[$key] = $meta['default'];
        }

        $actions = [];
        foreach (self::actionDefinitions() as $key => $meta) {
            $actions[$key] = [
                'enabled'    => $meta['default'],
                'max_amount' => null,
                'roles'      => [], // empty = all roles allowed (subject to user's own permissions)
            ];
        }

        return [
            'enabled'       => true,
            'allowed_roles' => [], // empty = all authenticated admin-panel users
            'read'          => $read,
            'actions'       => $actions,
        ];
    }

    /**
     * Load merged AI permission settings from database.
     */
    public function config(): array
    {
        $defaults = self::defaults();
        $raw = Setting::getValue(self::SETTING_KEY);

        if (! $raw) {
            return $defaults;
        }

        $saved = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (! is_array($saved)) {
            return $defaults;
        }

        $config = $defaults;
        if (array_key_exists('enabled', $saved)) {
            $config['enabled'] = (bool) $saved['enabled'];
        }
        if (isset($saved['allowed_roles']) && is_array($saved['allowed_roles'])) {
            $config['allowed_roles'] = array_values(array_map('intval', $saved['allowed_roles']));
        }
        if (isset($saved['read']) && is_array($saved['read'])) {
            foreach ($config['read'] as $key => $val) {
                if (array_key_exists($key, $saved['read'])) {
                    $config['read'][$key] = (bool) $saved['read'][$key];
                }
            }
        }
        if (isset($saved['actions']) && is_array($saved['actions'])) {
            foreach ($config['actions'] as $key => $val) {
                if (isset($saved['actions'][$key]) && is_array($saved['actions'][$key])) {
                    $entry = $saved['actions'][$key];
                    $config['actions'][$key]['enabled'] = array_key_exists('enabled', $entry)
                        ? (bool) $entry['enabled']
                        : $val['enabled'];
                    $config['actions'][$key]['max_amount'] = isset($entry['max_amount']) && $entry['max_amount'] !== '' && $entry['max_amount'] !== null
                        ? (float) $entry['max_amount']
                        : null;
                    $config['actions'][$key]['roles'] = isset($entry['roles']) && is_array($entry['roles'])
                        ? array_values(array_map('intval', $entry['roles']))
                        : [];
                }
            }
        }

        return $config;
    }

    /**
     * Persist AI permission settings.
     */
    public function save(array $config): void
    {
        Setting::setValue(self::SETTING_KEY, json_encode($config));
    }

    /**
     * Check if AI assistant is enabled globally and accessible to this user.
     */
    public function canUseAssistant(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $config = $this->config();
        if (! $config['enabled']) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $allowedRoles = $config['allowed_roles'] ?? [];
        if (empty($allowedRoles)) {
            return true;
        }

        return $user->role_id && in_array((int) $user->role_id, $allowedRoles, true);
    }

    /**
     * Map each AI read scope to the user role permissions required to view it.
     * A non-admin user must have at least one of the listed role permissions
     * AND the global AI read scope must be enabled.
     */
    public static function readScopeRolePermissions(): array
    {
        return [
            'sales'        => ['sales', 'reports'],
            'purchases'    => ['purchases', 'reports'],
            'product_cost' => ['purchases'],
            'expenses'     => ['expenses', 'finance'],
            'customers'    => ['customers', 'sales'],
            'suppliers'    => ['suppliers', 'purchases'],
            'accounts'     => ['finance', 'reports'],
            'stock'        => ['products', 'warehouses'],
        ];
    }

    /**
     * Check if AI is allowed to read a specific business context scope
     * strictly within the given user's own role permissions.
     */
    public function canReadForUser(?User $user, string $scope): bool
    {
        if (! $user || ! $this->canUseAssistant($user)) {
            return false;
        }

        $config = $this->config();
        if (empty($config['read'][$scope])) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $required = self::readScopeRolePermissions()[$scope] ?? [];
        if (empty($required)) {
            return false;
        }

        return $user->hasAnyPermission($required);
    }

    /**
     * Check if AI is allowed to read a specific business context scope.
     * Automatically enforces the current authenticated user's role permissions when available.
     */
    public function canRead(string $scope, ?User $user = null): bool
    {
        $resolvedUser = $user ?? auth()->user();
        if ($resolvedUser instanceof User) {
            return $this->canReadForUser($resolvedUser, $scope);
        }

        $config = $this->config();

        return (bool) ($config['read'][$scope] ?? false);
    }

    /**
     * Check if a specific AI action is enabled for this user.
     */
    public function canRunAction(User $user, string $action): bool
    {
        if (! $this->canUseAssistant($user)) {
            return false;
        }

        $config = $this->config();
        $actionCfg = $config['actions'][$action] ?? null;

        if (! $actionCfg || empty($actionCfg['enabled'])) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $roles = $actionCfg['roles'] ?? [];
        if (! empty($roles)) {
            if (! $user->role_id || ! in_array((int) $user->role_id, $roles, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Optional maximum monetary limit configured for an action.
     */
    public function actionMaxAmount(string $action): ?float
    {
        $config = $this->config();
        $limit = $config['actions'][$action]['max_amount'] ?? null;

        return $limit !== null && $limit > 0 ? (float) $limit : null;
    }

    /**
     * All roles available for selection in the UI.
     */
    public static function availableRoles()
    {
        return Role::orderBy('name')->get(['id', 'name', 'slug']);
    }

}
