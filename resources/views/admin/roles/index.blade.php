@extends('admin.layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-shield-lock-fill text-warning me-2"></i>Roles & Permissions</h4>
            <p class="text-muted small mb-0">Define staff roles and control access permissions across all modules.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-people-fill me-1"></i> Manage Users
            </a>
            @if(auth()->user()->hasPermission('roles.create'))
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="bi bi-plus-circle me-1"></i> Add New Role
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

    <!-- Roles Grid & Overview -->
    <div class="row g-3 mb-4">
        @foreach($roles as $role)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0 border-top border-4 {{ $role->slug === 'admin' ? 'border-warning' : ($role->slug === 'cashier' ? 'border-success' : ($role->slug === 'accountant' ? 'border-info' : 'border-primary')) }}">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">{{ $role->name }}</h5>
                            <span class="badge bg-light text-secondary border mt-1 font-monospace" style="font-size: 0.75rem;">{{ $role->slug }}</span>
                        </div>
                        @if($role->is_system)
                            <span class="badge bg-warning text-dark"><i class="bi bi-lock-fill me-1"></i>System</span>
                        @else
                            <span class="badge bg-secondary">Custom</span>
                        @endif
                    </div>

                    <p class="text-muted small mb-3 flex-grow-1">
                        {{ $role->description ?? 'No description provided.' }}
                    </p>

                    <div class="bg-light rounded p-2.5 mb-3">
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted"><i class="bi bi-people me-1"></i> Assigned Staff:</span>
                            <span class="badge bg-dark rounded-pill">{{ $role->users_count }} users</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted"><i class="bi bi-key me-1"></i> Permissions:</span>
                            @if($role->slug === 'admin')
                                <span class="badge bg-success">Full Access (All)</span>
                            @else
                                <span class="badge bg-primary">{{ is_array($role->permissions) ? count($role->permissions) : 0 }} allowed</span>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mb-3" style="max-height: 75px; overflow-y: auto;">
                        @if($role->slug === 'admin')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">all permissions (*.*)</span>
                        @elseif(is_array($role->permissions) && count($role->permissions) > 0)
                            @foreach($role->permissions as $p)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.72rem;">{{ $p }}</span>
                            @endforeach
                        @else
                            <span class="text-muted small fst-italic">No permissions assigned.</span>
                        @endif
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top mt-auto">
                        @if(auth()->user()->hasPermission('roles.edit'))
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-square me-1"></i> Edit Permissions
                        </a>
                        @endif
                        @if(!$role->is_system && auth()->user()->hasPermission('roles.delete'))
                        <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete role \'{{ $role->name }}\'?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" {{ $role->users_count > 0 ? 'disabled title="Cannot delete role assigned to users"' : '' }}>
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Quick Reference of All Permissions -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-check text-success me-2"></i>System Modules & Available Permissions Reference</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach($groupedPermissions as $groupName => $group)
                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-3 h-100 bg-light-subtle">
                        <div class="fw-bold text-primary mb-2">
                            <i class="{{ $group['icon'] ?? 'bi bi-check-circle' }} me-1"></i> {{ $groupName }}
                        </div>
                        <ul class="list-unstyled small mb-0">
                            @foreach($group['permissions'] as $permKey => $permLabel)
                            <li class="py-1 border-bottom border-light d-flex align-items-center justify-content-between">
                                <span class="text-secondary">{{ $permLabel }}</span>
                                <code class="text-muted" style="font-size: 0.75rem;">{{ $permKey }}</code>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
