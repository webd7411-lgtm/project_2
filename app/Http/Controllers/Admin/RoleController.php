<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:roles.view')->only(['index']);
        $this->middleware('permission:roles.create')->only(['create', 'store']);
        $this->middleware('permission:roles.edit')->only(['edit', 'update']);
        $this->middleware('permission:roles.delete')->only(['destroy']);
    }

    /**
     * Display a listing of roles.
     */
    public function index()
    {
        $roles = Role::withCount('users')->get();
        $groupedPermissions = Role::groupedPermissions();

        return view('admin.roles.index', compact('roles', 'groupedPermissions'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        $groupedPermissions = Role::groupedPermissions();
        return view('admin.roles.create', compact('groupedPermissions'));
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255|unique:roles,name',
            'description'   => 'nullable|string|max:500',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $slug = Str::slug($request->name);
        // Ensure slug is unique
        $baseSlug = $slug;
        $counter = 1;
        while (Role::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $role = Role::create([
            'name'        => $request->name,
            'slug'        => $slug,
            'description' => $request->description,
            'permissions' => $request->permissions ?? [],
            'is_system'   => false,
        ]);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Role Created', "Created role '{$role->name}' with " . count($role->permissions ?? []) . " permissions.");
        }

        return redirect()->route('admin.roles.index')->with('success', "Role '{$role->name}' created successfully.");
    }

    /**
     * Show the form for editing a role.
     */
    public function edit(Role $role)
    {
        $groupedPermissions = Role::groupedPermissions();
        return view('admin.roles.edit', compact('role', 'groupedPermissions'));
    }

    /**
     * Update the specified role.
     */
    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name'          => 'required|string|max:255|unique:roles,name,' . $role->id,
            'description'   => 'nullable|string|max:500',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $data = [
            'name'        => $request->name,
            'description' => $request->description,
            'permissions' => $request->permissions ?? [],
        ];

        // Do not change slug for system roles to avoid breaking hardcoded checks
        if (!$role->is_system && $role->slug !== Str::slug($request->name)) {
            $data['slug'] = Str::slug($request->name);
        }

        $role->update($data);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Role Updated', "Updated role '{$role->name}' permissions.");
        }

        return redirect()->route('admin.roles.index')->with('success', "Role '{$role->name}' updated successfully.");
    }

    /**
     * Remove the specified role.
     */
    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return redirect()->back()->with('error', "System role '{$role->name}' is protected and cannot be deleted.");
        }

        if ($role->users()->count() > 0) {
            return redirect()->back()->with('error', "Cannot delete role '{$role->name}' because {$role->users()->count()} users are assigned to it. Please reassign those users first.");
        }

        $roleName = $role->name;
        $role->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Role Deleted', "Deleted role '{$roleName}'.");
        }

        return redirect()->route('admin.roles.index')->with('success', "Role '{$roleName}' deleted successfully.");
    }
}
