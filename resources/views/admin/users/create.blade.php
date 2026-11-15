@extends('admin.layouts.app')

@section('title', 'Add New User')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-person-plus-fill text-primary me-2"></i>Add New Staff User</h4>
            <p class="text-muted small mb-0">Create staff credentials, select primary role, or configure individual custom permissions.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Users
        </a>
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

    <form action="{{ route('admin.users.store') }}" method="POST">
        @csrf
        <div class="row g-4">
            <!-- Left Column: User Details -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 mb-4 sticky-top" style="top: 80px;">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-person-badge text-primary me-2"></i>Account Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. Muhammad Ali" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="staff@example.com" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="0300-1234567">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Min. 6 characters" minlength="6" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Assign Primary Role <span class="text-danger">*</span></label>
                            <select name="role_id" id="roleSelect" class="form-select @error('role_id') is-invalid @enderror" required onchange="onRoleChanged()">
                                <option value="">-- Choose Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" 
                                            data-slug="{{ $role->slug }}" 
                                            data-permissions='@json($role->permissions ?? [])'
                                            {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }} {{ $role->is_system ? '(System)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted">Role permissions auto-populate the checkboxes on the right.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active (Allow Login)</option>
                                <option value="inactive" {{ old('status', 'inactive') === 'inactive' ? 'selected' : '' }}>Inactive (Block Login)</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="border-top pt-3 d-flex flex-column gap-2">
                            <button type="submit" class="btn btn-primary fw-bold py-2">
                                <i class="bi bi-check-circle me-1"></i> Create User Account
                            </button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-light border py-2">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Granular Role Permissions & Optional Custom Overrides -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-lock-fill text-warning me-2"></i>Granular Action Permissions</h6>
                            <small class="text-muted">Synchronized with chosen role. Turn on override to customize.</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="overrideSwitch" onchange="toggleCustomOverride(this.checked)">
                                <label class="form-check-label small fw-semibold" for="overrideSwitch">Custom Override</label>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div id="overrideNotice" class="alert alert-warning py-2 small mb-3" style="display: none;">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Custom Override Enabled:</strong> Checking or unchecking specific actions here will override role defaults specifically for this user account.
                        </div>

                        <div class="row g-3">
                            @foreach($groupedPermissions as $groupName => $group)
                            @php $groupSlug = Str::slug($groupName); @endphp
                            <div class="col-md-6">
                                <div class="card border h-100 shadow-none bg-light-subtle">
                                    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark small">
                                            <i class="{{ $group['icon'] ?? 'bi bi-grid' }} me-1 text-primary"></i> {{ $groupName }}
                                        </span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" onclick="toggleGroup('{{ $groupSlug }}')">
                                            Toggle
                                        </button>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column gap-2">
                                        @foreach($group['permissions'] as $permKey => $permLabel)
                                        @php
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
                                                   {{ in_array($permKey, old('permissions', [])) ? 'checked' : '' }}>
                                            <label class="form-check-label user-select-none flex-grow-1" for="perm_{{ str_replace('.', '_', $permKey) }}">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <span class="small text-dark">{{ $permLabel }}</span>
                                                    @if($actionType === 'view')
                                                        <span class="badge bg-secondary-subtle text-secondary border font-monospace ms-1" style="font-size: 0.62rem;">VIEW</span>
                                                    @elseif($actionType === 'create')
                                                        <span class="badge bg-success-subtle text-success border font-monospace ms-1" style="font-size: 0.62rem;">ADD</span>
                                                    @elseif($actionType === 'edit')
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border font-monospace ms-1" style="font-size: 0.62rem;">EDIT</span>
                                                    @elseif($actionType === 'delete')
                                                        <span class="badge bg-danger-subtle text-danger border font-monospace ms-1" style="font-size: 0.62rem;">DEL</span>
                                                    @endif
                                                </div>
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
function onRoleChanged() {
    const roleSelect = document.getElementById('roleSelect');
    const selectedOption = roleSelect.options[roleSelect.selectedIndex];
    const isOverrideActive = document.getElementById('overrideSwitch').checked;

    if (!isOverrideActive && selectedOption && selectedOption.dataset.permissions) {
        const roleSlug = selectedOption.dataset.slug;
        if (roleSlug === 'admin') {
            document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = true);
        } else {
            const permissions = JSON.parse(selectedOption.dataset.permissions || '[]');
            document.querySelectorAll('.perm-checkbox').forEach(cb => {
                cb.checked = permissions.includes(cb.value);
            });
        }
    }
}

function toggleCustomOverride(enabled) {
    const notice = document.getElementById('overrideNotice');
    notice.style.display = enabled ? 'block' : 'none';
    if (!enabled) {
        onRoleChanged();
    }
}

function toggleGroup(groupSlug) {
    const groupCheckboxes = document.querySelectorAll('.perm-group-' + groupSlug);
    const hasUnchecked = Array.from(groupCheckboxes).some(cb => !cb.checked);
    groupCheckboxes.forEach(cb => cb.checked = hasUnchecked);
}

document.addEventListener('DOMContentLoaded', function() {
    const hasOldPermissions = @json(old('permissions') !== null);
    if (hasOldPermissions) {
        document.getElementById('overrideSwitch').checked = true;
        toggleCustomOverride(true);
    } else {
        onRoleChanged();
    }
});
</script>
@endsection
