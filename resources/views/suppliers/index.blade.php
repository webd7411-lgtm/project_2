@extends('admin.layouts.app')

@section('title', 'Suppliers / Vendors')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-truck me-2"></i>Suppliers / Vendors</h4>
        @if(auth()->user()->hasPermission('suppliers.create'))
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSupplierModal">
            <i class="bi bi-plus-lg me-1"></i> Add Vendor / Supplier
        </button>
        @endif
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <!-- Tabs: Active / Deleted -->
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link active show text-primary fw-bold" id="tab-active" data-bs-toggle="tab" href="#active-suppliers">
                        <i class="bi bi-check-circle me-1"></i> Active Suppliers
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-muted fw-bold" id="tab-deleted" data-bs-toggle="tab" href="{{ route('admin.suppliers.deleted') }}">
                        <i class="bi bi-trash me-1"></i> Deleted Suppliers
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade active show" id="active-suppliers">
                    <table class="table table-hover align-middle datatable">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Payable Balance</th>
                                <th>Purchases</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($suppliers as $supplier)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <span class="fw-bold text-dark">{{ $supplier->name }}</span>
                                </td>
                                <td>{{ $supplier->phone ?: '-' }}</td>
                                <td>{{ Str::limit($supplier->address, 30) ?: '-' }}</td>
                                <td>
                                    <span class="fw-bold {{ $supplier->balance > 0 ? 'text-danger' : 'text-success' }}">
                                        Rs. {{ number_format($supplier->balance, 2) }}
                                    </span>
                                </td>
                                <td><span class="badge bg-info">{{ $supplier->purchases_count ?? $supplier->purchases->count() }}</span></td>
                                <td class="text-end">
                                    @if(auth()->user()->hasPermission('suppliers.payment') || auth()->user()->hasPermission('finance.payment_out'))
                                    <a href="{{ route('admin.finance.payment-out.create', ['supplier_id' => $supplier->id]) }}" class="btn btn-sm btn-danger" title="Pay Supplier (Adaigi)"><i class="bi bi-cash-coin"></i></a>
                                    @endif
                                    @if(auth()->user()->hasPermission('suppliers.edit'))
                                    <button type="button" class="btn btn-sm btn-warning" 
                                             onclick="editSupplier({{ $supplier->id }}, '{{ addslashes($supplier->name) }}', '{{ addslashes($supplier->phone ?? '') }}', '{{ addslashes($supplier->address ?? '') }}', {{ (float)$supplier->balance }})" 
                                             title="Edit Vendor">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @endif
                                    @if(auth()->user()->hasPermission('suppliers.delete'))
                                    @if($supplier->purchases_count > 0 || (float)$supplier->balance != 0)
                                    <button type="button" class="btn btn-sm btn-warning" 
                                            onclick="confirmDeactivateSupplier({{ $supplier->id }}, '{{ addslashes($supplier->name) }}')"
                                            title="Deactivate (has ledger/balance)">
                                        <i class="bi bi-pause-circle"></i> Unactive
                                    </button>
                                    @else
                                    <form action="{{ route('admin.suppliers.destroy', $supplier) }}" method="POST" class="d-inline" onsubmit="return confirmDeleteSupplier(event, '{{ addslashes($supplier->name) }}');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="bi bi-trash"></i> Delete</button>
                                    </form>
                                    @endif
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Supplier / Vendor Modal -->
<div class="modal fade" id="createSupplierModal" tabindex="-1" aria-labelledby="createSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-2.5 px-3">
                <h5 class="modal-title fs-6 fw-bold" id="createSupplierModalLabel">
                    <i class="bi bi-truck text-primary me-2"></i> Add New Vendor / Supplier
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.suppliers.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Vendor / Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Al-Karam Mills, Ahmad Fabrics" required autofocus>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Phone / Mobile</label>
                            <input type="text" name="phone" class="form-control" placeholder="03xx-xxxxxxx">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Opening Payable (Rs)</label>
                            <input type="number" step="0.01" min="0" name="balance" class="form-control" value="0.00" placeholder="0.00">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Address / Market Location</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="e.g. Shop # 12, Cloth Market, Karachi"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Save Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Edit Supplier / Vendor Modal -->
<div class="modal fade" id="editSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark py-2.5 px-3">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-pencil-square me-2"></i> Edit Vendor / Supplier
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSupplierForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Vendor / Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_supplier_name" class="form-control" required>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Phone / Mobile</label>
                            <input type="text" name="phone" id="edit_supplier_phone" class="form-control" placeholder="03xx-xxxxxxx">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Payable Balance (Rs)</label>
                            <input type="number" step="0.01" name="balance" id="edit_supplier_balance" class="form-control" value="0.00">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Address / Market Location</label>
                        <textarea name="address" id="edit_supplier_address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">
                        <i class="bi bi-save me-1"></i> Update Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() { 
    $('.datatable').DataTable(); 

    @if(request('open_modal'))
    var myModal = new bootstrap.Modal(document.getElementById('createSupplierModal'));
    myModal.show();
    @endif
});

function editSupplier(id, name, phone, address, balance) {
    document.getElementById('editSupplierForm').action = '/admin/suppliers/' + id;
    document.getElementById('edit_supplier_name').value = name;
    document.getElementById('edit_supplier_phone').value = phone;
    document.getElementById('edit_supplier_address').value = address;
    document.getElementById('edit_supplier_balance').value = balance;

    var modal = new bootstrap.Modal(document.getElementById('editSupplierModal'));
    modal.show();
}

function confirmDeactivateSupplier(id, name) {
    if(confirm("Kya aap is supplier/vendor '" + name + "' ko unactive (deactivate) karna chahte hain? Iske purchases/payments ya balance mojood hai, isliye ye delete nahi hoga, sirf unactive hoga.")) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/suppliers/' + id;
        var csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = document.querySelector('meta[name="csrf-token"]').content;
        form.appendChild(csrf);
        var method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'DELETE';
        form.appendChild(method);
        document.body.appendChild(form);
        form.submit();
    }
}

function confirmDeleteSupplier(event, name) {
    return confirm("Kya aap is supplier/vendor '" + name + "' ko delete karna chahte hain? Iske koi ledger/record nahi hai, isliye ye delete ho jayega.");
}
</script>
@endpush
