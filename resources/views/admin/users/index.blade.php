@extends('admin.layouts.app')

@section('title', 'Users Management')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-people-fill text-primary me-2"></i>Staff & Users Management</h4>
            <p class="text-muted small mb-0">Manage staff accounts, assign roles, toggle access, and configure custom permissions.</p>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->hasPermission('roles.view'))
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-warning btn-sm fw-semibold text-dark">
                <i class="bi bi-shield-lock-fill me-1"></i> Roles & Permissions
            </a>
            @endif
            @if(auth()->user()->hasPermission('users.create'))
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="bi bi-person-plus-fill me-1"></i> Add New User
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <!-- Users Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">All Staff Users ({{ $users->count() }})</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 50px;">#</th>
                            <th>Staff Member</th>
                            <th>Contact</th>
                            <th>Assigned Role</th>
                            <th>Status</th>
                            <th>Permissions Mode</th>
                            <th>Joined</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                        <tr>
                            <td class="ps-3 text-muted fw-semibold">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar-circle bg-primary text-white fw-bold me-2" style="width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.95rem;">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $user->name }}</div>
                                        @if($user->id === Auth::id())
                                            <span class="badge bg-light text-primary border" style="font-size: 0.7rem;">You (Current Session)</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small text-dark"><i class="bi bi-envelope me-1 text-muted"></i>{{ $user->email }}</div>
                                @if($user->phone)
                                <div class="small text-muted"><i class="bi bi-telephone me-1 text-muted"></i>{{ $user->phone }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $roleSlug = $user->roleRelation->slug ?? $user->role;
                                    $roleBadgeColor = match($roleSlug) {
                                        'admin' => 'warning text-dark',
                                        'manager' => 'primary',
                                        'cashier' => 'success',
                                        'accountant' => 'info',
                                        'stock-keeper' => 'secondary',
                                        default => 'dark',
                                    };
                                @endphp
                                <span class="badge bg-{{ $roleBadgeColor }} px-2 py-1">
                                    <i class="bi bi-shield-check me-1"></i>{{ $user->roleName() }}
                                </span>
                            </td>
                            <td>
                                @if($user->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i> Active
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                        <i class="bi bi-x-circle-fill me-1"></i> Inactive
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($user->isAdmin())
                                    <span class="badge bg-light text-secondary border">Super Admin (All)</span>
                                @elseif(!empty($user->permissions) && count($user->permissions) > 0)
                                    <span class="badge bg-purple-subtle text-primary border" title="{{ implode(', ', $user->permissions) }}">
                                        <i class="bi bi-sliders me-1"></i>Custom ({{ count($user->permissions) }})
                                    </span>
                                @else
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-arrow-repeat me-1"></i>Inherited from Role
                                    </span>
                                @endif
                            </td>
                            <td class="text-muted small">
                                {{ $user->created_at ? $user->created_at->format('d M, Y') : 'N/A' }}
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <!-- Toggle Status Button -->
                                    @if($user->id !== Auth::id() && auth()->user()->hasPermission('users.toggle_status'))
                                    <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $user->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $user->status === 'active' ? 'Deactivate User' : 'Activate User' }}">
                                            <i class="bi {{ $user->status === 'active' ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        </button>
                                    </form>
                                    @endif

                                    <!-- Edit Button -->
                                    @if(auth()->user()->hasPermission('users.edit'))
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="Edit User">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @endif

                                    <!-- Delete Button -->
                                    @if($user->id !== Auth::id() && auth()->user()->hasPermission('users.delete'))
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete user \'{{ $user->name }}\'?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                No users found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
