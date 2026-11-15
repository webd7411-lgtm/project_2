@extends('admin.layouts.app')

@section('title', 'Edit Role: ' . $role->name)

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Role: {{ $role->name }}</h4>
            <p class="text-muted small mb-0">Modify role information and configure granular CRUD action permissions.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Roles
            </a>
        </div>
    </div>

    @if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <form action="{{ route('admin.roles.update', $role) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <!-- Left: Basic Info -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-info-circle me-1 text-primary"></i> Role Details</h6>
                            @if($role->is_system)
                                <span class="badge bg-warning text-dark"><i class="bi bi-lock-fill me-1"></i>System Role</span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Role Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $role->name) }}" {{ $role->is_system && $role->slug === 'admin' ? 'readonly' : '' }} required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="mt-1">
                                <span class="badge bg-light text-secondary border font-monospace">{{ $role->slug }}</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Role description...">{{ old('description', $role->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="alert alert-info py-2 small mb-3">
                            <i class="bi bi-people me-1"></i> Currently assigned to <strong>{{ $role->users()->count() }}</strong> staff user(s).
                        </div>

                        <div class="border-top pt-3 d-flex flex-column gap-2">
                            <button type="submit" class="btn btn-primary fw-bold py-2">
                                <i class="bi bi-check-circle me-1"></i> Update Role Permissions
                            </button>
                            <a href="{{ route('admin.roles.index') }}" class="btn btn-light border py-2">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Module Permissions -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-key-fill text-warning me-1"></i> Granular Action Permissions</h6>
                            <small class="text-muted">Changes here immediately reflect on all staff assigned to this role.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="toggleAllPermissions(true)">
                                <i class="bi bi-check-all"></i> Check All
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAllPermissions(false)">
                                <i class="bi bi-dash"></i> Uncheck All
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        @if($role->slug === 'admin')
                        <div class="alert alert-warning d-flex align-items-center mb-4">
                            <i class="bi bi-shield-check fs-4 me-3 text-warning"></i>
                            <div>
                                <strong>Super Admin System Role:</strong> Users with Administrator role always have complete access to every module and function.
                            </div>
                        </div>
                        @endif

                        <div class="row g-3">
                            @foreach($groupedPermissions as $groupName => $group)
                            @php $groupSlug = Str::slug($groupName); @endphp
                            <div class="col-md-6">
                                <div class="card border h-100 shadow-none bg-light-subtle">
                                    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="fw-bold text-dark small">
                                                <i class="{{ $group['icon'] ?? 'bi bi-grid' }} me-1 text-primary"></i> {{ $groupName }}
                                            </span>
                                            @if(!empty($group['description']))
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ $group['description'] }}</div>
                                            @endif
                                        </div>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" title="Toggle All in this group" onclick="toggleGroup('{{ $groupSlug }}')">
                                                Toggle
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column gap-2">
                                        @foreach($group['permissions'] as $permKey => $permLabel)
                                        @php
                                            $isChecked = old('permissions') !== null 
                                                ? in_array($permKey, old('permissions', []))
                                                : $role->hasPermission($permKey);

                                            $actionType = 'other';
                                            if (str_ends_with($permKey, '.view') || $permKey === 'dashboard.view') $actionType = 'view';
                                            elseif (str_ends_with($permKey, '.create')) $actionType = 'create';
                                            elseif (str_ends_with($permKey, '.edit')) $actionType = 'edit';
                                            elseif (str_ends_with($permKey, '.delete')) $actionType = 'delete';
                                            elseif (str_contains($permKey, 'payment') || str_contains($permKey, 'transfers')) $actionType = 'payment';
                                        @endphp
                                        <div class="form-check d-flex align-items-start gap-2">
                                            <input class="form-check-input perm-checkbox perm-group-{{ $groupSlug }} mt-1 flex-shrink-0" 
                                                   type="checkbox" 
                                                   name="permissions[]" 
                                                   value="{{ $permKey }}" 
                                                   id="perm_{{ str_replace('.', '_', $permKey) }}"
                                                   {{ $isChecked ? 'checked' : '' }}>
                                            <label class="form-check-label user-select-none flex-grow-1" for="perm_{{ str_replace('.', '_', $permKey) }}">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <span class="small fw-semibold text-dark">{{ $permLabel }}</span>
                                                    @if($actionType === 'view')
                                                        <span class="badge bg-secondary-subtle text-secondary border font-monospace ms-1" style="font-size: 0.65rem;">VIEW</span>
                                                    @elseif($actionType === 'create')
                                                        <span class="badge bg-success-subtle text-success border font-monospace ms-1" style="font-size: 0.65rem;">ADD</span>
                                                    @elseif($actionType === 'edit')
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border font-monospace ms-1" style="font-size: 0.65rem;">EDIT</span>
                                                    @elseif($actionType === 'delete')
                                                        <span class="badge bg-danger-subtle text-danger border font-monospace ms-1" style="font-size: 0.65rem;">DELETE</span>
                                                    @else
                                                        <span class="badge bg-info-subtle text-info-emphasis border font-monospace ms-1" style="font-size: 0.65rem;">ACTION</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted font-monospace d-block" style="font-size: 0.68rem;">{{ $permKey }}</small>
                                            </label>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleAllPermissions(checked) {
    document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = checked);
}

function toggleGroup(groupSlug) {
    const groupCheckboxes = document.querySelectorAll('.perm-group-' + groupSlug);
    const hasUnchecked = Array.from(groupCheckboxes).some(cb => !cb.checked);
    groupCheckboxes.forEach(cb => cb.checked = hasUnchecked);
}
</script>
@endsection
