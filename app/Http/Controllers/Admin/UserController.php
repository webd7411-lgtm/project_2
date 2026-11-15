<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:users.view')->only(['index']);
        $this->middleware('permission:users.create')->only(['create', 'store']);
        $this->middleware('permission:users.edit')->only(['edit', 'update']);
        $this->middleware('permission:users.delete')->only(['destroy']);
        $this->middleware('permission:users.toggle_status')->only(['toggleStatus']);
    }

    /**
     * Display a listing of users.
     */
    public function index()
    {
        $users = User::with('roleRelation')->orderBy('created_at', 'desc')->get();
        $roles = Role::all();
        $groupedPermissions = Role::groupedPermissions();

        return view('admin.users.index', compact('users', 'roles', 'groupedPermissions'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        $roles = Role::all();
        $groupedPermissions = Role::groupedPermissions();

        return view('admin.users.create', compact('roles', 'groupedPermissions'));
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email',
            'phone'         => 'nullable|string|max:20',
            'password'      => 'required|string|min:6',
            'role_id'       => 'required|exists:roles,id',
            'status'        => 'required|in:active,inactive',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $role = Role::findOrFail($request->role_id);

        $user = User::create([
            'name'        => $request->name,
            'email'       => $request->email,
            'phone'       => $request->phone,
            'password'    => Hash::make($request->password),
            'role_id'     => $role->id,
            'role'        => $role->slug === 'admin' ? 'admin' : 'staff',
            'status'      => $request->status,
            'permissions' => $request->permissions ?? [],
        ]);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('User Created', "Created user '{$user->name}' ({$user->email}) with role '{$role->name}'.");
        }

        return redirect()->route('admin.users.index')->with('success', "User '{$user->name}' created successfully.");
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user)
    {
        $roles = Role::all();
        $groupedPermissions = Role::groupedPermissions();

        return view('admin.users.edit', compact('user', 'roles', 'groupedPermissions'));
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone'         => 'nullable|string|max:20',
            'password'      => 'nullable|string|min:6',
            'role_id'       => 'required|exists:roles,id',
            'status'        => 'required|in:active,inactive',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $role = Role::findOrFail($request->role_id);

        $data = [
            'name'        => $request->name,
            'email'       => $request->email,
            'phone'       => $request->phone,
            'role_id'     => $role->id,
            'role'        => $role->slug === 'admin' ? 'admin' : 'staff',
            'status'      => $request->status,
            'permissions' => $request->permissions ?? [],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('User Updated', "Updated user '{$user->name}' ({$user->email}) with role '{$role->name}'.");
        }

        return redirect()->route('admin.users.index')->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Toggle User status between active and inactive.
     */
    public function toggleStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'You cannot deactivate your own account.');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('User Status Changed', "User '{$user->name}' status changed to '{$newStatus}'.");
        }

        return redirect()->back()->with('success', "User '{$user->name}' status set to " . ucfirst($newStatus) . ".");
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'You cannot delete your own logged-in account.');
        }

        $userName = $user->name;
        $user->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::record('User Deleted', "Deleted user '{$userName}'.");
        }

        return redirect()->route('admin.users.index')->with('success', "User '{$userName}' deleted successfully.");
    }
}
