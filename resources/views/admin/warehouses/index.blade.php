@extends('admin.layouts.app')

@section('title', 'Warehouses')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-building me-2 text-primary"></i>Warehouses & Outlets</h5>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createWarehouseModal">
                <i class="bi bi-plus-lg me-1"></i> Add Warehouse
            </button>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show m-3 mb-0" role="alert">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Warehouse / Outlet Name</th>
                            <th>Address</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($warehouses as $w)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold text-dark">{{ $w->name }}</td>
                            <td>{{ $w->address ?? '-' }}</td>
                            <td>{{ $w->phone ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $w->status ? 'success' : 'danger' }} px-2 py-1">
                                    {{ $w->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-warning" 
                                        onclick="editWarehouse({{ $w->id }}, '{{ addslashes($w->name) }}', '{{ addslashes($w->address ?? '') }}', '{{ addslashes($w->phone ?? '') }}', {{ $w->status ? 1 : 0 }})" 
                                        title="Edit Warehouse">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('admin.warehouses.destroy', $w) }}" method="POST" class="d-inline" onsubmit="return confirm('Kya aap is warehouse ko delete karna chahte hain?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Koi warehouse nahi mila.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Warehouse Modal -->
<div class="modal fade" id="createWarehouseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-building-add me-1"></i> Add New Warehouse</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.warehouses.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Warehouse Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Main Godown, Shop Outlet 1" required autofocus>
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="03xx-xxxxxxx">
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Address / Location</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Warehouse address..."></textarea>
                    </div>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="status" value="1" id="createWarehouseStatus" checked>
                        <label class="form-check-label fw-semibold small" for="createWarehouseStatus">Active Status</label>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Save Warehouse</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Warehouse Modal -->
<div class="modal fade" id="editWarehouseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Warehouse</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editWarehouseForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Warehouse Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_warehouse_name" class="form-control" required>
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Phone</label>
                        <input type="text" name="phone" id="edit_warehouse_phone" class="form-control">
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Address / Location</label>
                        <textarea name="address" id="edit_warehouse_address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="status" value="1" id="edit_warehouse_status">
                        <label class="form-check-label fw-semibold small" for="edit_warehouse_status">Active Status</label>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">Update Warehouse</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function editWarehouse(id, name, address, phone, status) {
    document.getElementById('editWarehouseForm').action = '/admin/warehouses/' + id;
    document.getElementById('edit_warehouse_name').value = name;
    document.getElementById('edit_warehouse_address').value = address;
    document.getElementById('edit_warehouse_phone').value = phone;
    document.getElementById('edit_warehouse_status').checked = status == 1;

    var modal = new bootstrap.Modal(document.getElementById('editWarehouseModal'));
    modal.show();
}
</script>
@endpush
