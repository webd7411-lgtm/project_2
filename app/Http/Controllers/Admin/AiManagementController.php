<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiActionProposal;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\AiPermissionService;
use Illuminate\Http\Request;

class AiManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:settings.view')->only(['index']);
        $this->middleware('permission:settings.edit')->only(['update']);
    }

    public function index(AiPermissionService $aiPermissions)
    {
        $config        = $aiPermissions->config();
        $readScopes    = AiPermissionService::readScopes();
        $actionDefs    = AiPermissionService::actionDefinitions();
        $roles         = AiPermissionService::availableRoles();
        $currency      = Setting::getValue('currency_symbol', 'Rs.');
        $recentLogs    = AiActionProposal::with('user:id,name')
            ->latest()
            ->take(20)
            ->get();

        return view('admin.ai.manage', compact(
            'config',
            'readScopes',
            'actionDefs',
            'roles',
            'currency',
            'recentLogs'
        ));
    }

    public function update(Request $request, AiPermissionService $aiPermissions)
    {
        $request->validate([
            'allowed_roles'        => ['nullable', 'array'],
            'allowed_roles.*'      => ['integer', 'exists:roles,id'],
            'read'                 => ['nullable', 'array'],
            'actions'              => ['nullable', 'array'],
            'actions.*.max_amount' => ['nullable', 'numeric', 'min:0'],
            'actions.*.roles'      => ['nullable', 'array'],
            'actions.*.roles.*'    => ['integer', 'exists:roles,id'],
        ]);

        $read = [];
        foreach (array_keys(AiPermissionService::readScopes()) as $scope) {
            $read[$scope] = $request->boolean("read.$scope");
        }

        $actions = [];
        foreach (AiPermissionService::actionDefinitions() as $actionKey => $meta) {
            $maxAmount = $request->input("actions.$actionKey.max_amount");
            $roles = $request->input("actions.$actionKey.roles", []);

            $actions[$actionKey] = [
                'enabled'    => $request->boolean("actions.$actionKey.enabled"),
                'max_amount' => ($meta['has_limit'] && $maxAmount !== null && $maxAmount !== '')
                    ? (float) $maxAmount
                    : null,
                'roles'      => is_array($roles) ? array_values(array_map('intval', $roles)) : [],
            ];
        }

        $allowedRoles = $request->input('allowed_roles', []);

        $config = [
            'enabled'       => $request->boolean('enabled'),
            'allowed_roles' => is_array($allowedRoles) ? array_values(array_map('intval', $allowedRoles)) : [],
            'read'          => $read,
            'actions'       => $actions,
        ];

        $aiPermissions->save($config);

        AuditLog::record('AI Settings', 'Updated AI Assistant permissions and read/action rules.');

        return redirect()
            ->route('admin.ai.manage')
            ->with('success', 'AI Assistant permissions updated successfully.');
    }
}
