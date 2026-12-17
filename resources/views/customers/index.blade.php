@extends('admin.layouts.app')

@section('title', 'Customers')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-people me-2"></i>Customers</h4>
        @if(auth()->user()->hasPermission('customers.create'))
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCustomerModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add Customer
        </button>
        @endif
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <!-- Tabs: Active / Deleted -->
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link active show text-primary fw-bold" id="tab-active" data-bs-toggle="tab" href="#active-customers">
                        <i class="bi bi-check-circle me-1"></i> Active Customers
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-muted fw-bold" id="tab-deleted" data-bs-toggle="tab" href="{{ route('admin.customers.deleted') }}">
                        <i class="bi bi-trash me-1"></i> Deleted Customers
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade active show" id="active-customers">
                    <table class="table table-hover align-middle datatable">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Balance</th>
                                <th>Credit Allowed</th>
                                <th>Credit Limit</th>
                                <th>Sales</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($customers as $customer)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <span class="fw-bold text-dark">{{ $customer->name }}</span>
                                </td>
                                <td>{{ $customer->phone ?: '-' }}</td>
                                <td>{{ Str::limit($customer->address, 30) ?: '-' }}</td>
                                <td>
                                    <span class="fw-bold {{ $customer->balance > 0 ? 'text-danger' : 'text-success' }}">
                                        Rs. {{ number_format($customer->balance, 2) }}
                                    </span>
                                </td>
                                <td>
                                    @if($customer->credit_allowed ?? true)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="bi bi-check-circle me-1"></i> Allowed
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                            <i class="bi bi-x-circle me-1"></i> Blocked
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if(($customer->credit_limit ?? 0) > 0)
                                        <span class="fw-semibold text-dark">Rs. {{ number_format($customer->credit_limit, 2) }}</span>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-1">Unlimited</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-info">{{ $customer->sales_count ?? $customer->sales->count() }}</span></td>
                                <td class="text-end">
                                    @if(auth()->user()->hasPermission('customers.payment') || auth()->user()->hasPermission('finance.payment_in'))
                                    <a href="{{ route('admin.finance.payment-in.create', ['customer_id' => $customer->id]) }}" class="btn btn-sm btn-success" title="Receive Payment (Wasooli)"><i class="bi bi-cash-coin"></i></a>
                                    @endif
                                    @if(auth()->user()->hasPermission('customers.edit'))
                                    <button type="button" class="btn btn-sm btn-warning" 
                                            onclick="editCustomer({{ $customer->id }}, '{{ addslashes($customer->name) }}', '{{ addslashes($customer->phone ?? '') }}', '{{ addslashes($customer->address ?? '') }}', {{ (float)$customer->balance }}, {{ ($customer->credit_allowed ?? true) ? 1 : 0 }}, {{ (float)($customer->credit_limit ?? 0) }})" 
                                            title="Edit Customer">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @endif
                                    @if(auth()->user()->hasPermission('customers.delete'))
                                    @if($customer->sales_count > 0 || (float)$customer->balance != 0)
                                    <button type="button" class="btn btn-sm btn-warning" 
                                            onclick="confirmDeactivateCustomer({{ $customer->id }}, '{{ addslashes($customer->name) }}')"
                                            title="Deactivate (has ledger/balance)">
                                        <i class="bi bi-pause-circle"></i> Unactive
                                    </button>
                                    @else
                                    <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" class="d-inline" onsubmit="return confirmDeleteCustomer(event, '{{ addslashes($customer->name) }}');">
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

<!-- Create Customer Modal -->
<div class="modal fade" id="createCustomerModal" tabindex="-1" aria-labelledby="createCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-2.5 px-3">
                <h5 class="modal-title fs-6 fw-bold" id="createCustomerModalLabel">
                    <i class="bi bi-person-plus text-primary me-2"></i> Add New Customer
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.customers.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Enter customer full name" required autofocus>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Phone / Mobile</label>
                            <input type="text" name="phone" class="form-control" placeholder="03xx-xxxxxxx">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Opening Balance (Rs)</label>
                            <input type="number" step="0.01" min="0" name="balance" class="form-control" value="0.00" placeholder="0.00">
                        </div>
                    </div>

                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Address / Location</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Customer shop/home address..."></textarea>
                    </div>

                    <!-- Credit Setting Section -->
                    <div class="p-2.5 bg-light rounded border">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="credit_allowed" id="modalCreditAllowed" value="1" checked onchange="toggleModalCreditLimit(this.checked)">
                            <label class="form-check-label fw-bold text-dark small" for="modalCreditAllowed">
                                <i class="bi bi-shield-check text-success me-1"></i> Allow Credit (Udhaar ki Ijazat)
                            </label>
                        </div>
                        <div id="modalCreditLimitContainer">
                            <label class="form-label small mb-1 fw-semibold text-muted">
                                Credit Limit (Rs) <span class="fw-normal">(0 = Unlimited Udhaar)</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">Rs.</span>
                                <input type="number" step="0.01" min="0" name="credit_limit" id="modalCreditLimitInput" class="form-control" value="0.00" placeholder="0.00">
                            </div>
                            <small class="text-muted" style="font-size: 11px;">Agar customer ko credit limit deni ho toh yahan limit amount darj karein.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Save Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Edit Customer Modal -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark py-2.5 px-3">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-pencil-square me-2"></i> Edit Customer
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCustomerForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Customer Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_cust_name" class="form-control" required>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Mobile / Phone</label>
                            <input type="text" name="phone" id="edit_cust_phone" class="form-control" placeholder="03XXXXXXXXX">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Current Balance (Rs)</label>
                            <input type="number" step="0.01" name="balance" id="edit_cust_balance" class="form-control" value="0.00">
                        </div>
                    </div>

                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Address / Location</label>
                        <textarea name="address" id="edit_cust_address" class="form-control" rows="2"></textarea>
                    </div>

                    <!-- Credit Setting Section -->
                    <div class="p-2.5 bg-light rounded border">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="credit_allowed" id="edit_cust_credit_allowed" value="1" onchange="toggleEditCreditLimit(this.checked)">
                            <label class="form-check-label fw-bold text-dark small" for="edit_cust_credit_allowed">
                                <i class="bi bi-shield-check text-success me-1"></i> Allow Credit (Udhaar ki Ijazat)
                            </label>
                        </div>
                        <div>
                            <label class="form-label small mb-1 fw-semibold text-muted">
                                Credit Limit (Rs) <span class="fw-normal">(0 = Unlimited Udhaar)</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">Rs.</span>
                                <input type="number" step="0.01" min="0" name="credit_limit" id="edit_cust_credit_limit" class="form-control" value="0.00">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">
                        <i class="bi bi-save me-1"></i> Update Customer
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
    var myModal = new bootstrap.Modal(document.getElementById('createCustomerModal'));
    myModal.show();
    @endif
});

function toggleModalCreditLimit(allowed) {
    var input = document.getElementById('modalCreditLimitInput');
    if (!allowed) {
        input.value = '0.00';
        input.disabled = true;
    } else {
        input.disabled = false;
    }
}

function toggleEditCreditLimit(allowed) {
    var input = document.getElementById('edit_cust_credit_limit');
    if (!allowed) {
        input.value = '0.00';
        input.disabled = true;
    } else {
        input.disabled = false;
    }
}

function editCustomer(id, name, phone, address, balance, creditAllowed, creditLimit) {
    document.getElementById('editCustomerForm').action = '/admin/customers/' + id;
    document.getElementById('edit_cust_name').value = name;
    document.getElementById('edit_cust_phone').value = phone;
    document.getElementById('edit_cust_address').value = address;
    document.getElementById('edit_cust_balance').value = balance;
    
    var chk = document.getElementById('edit_cust_credit_allowed');
    chk.checked = creditAllowed == 1;
    document.getElementById('edit_cust_credit_limit').value = creditLimit;
    toggleEditCreditLimit(chk.checked);

    var modal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
    modal.show();
}

function confirmDeactivateCustomer(id, name) {
    if(confirm("Kya aap is customer '" + name + "' ko unactive (deactivate) karna chahte hain? Iske ledger/sales ya balance mojood hai, isliye ye delete nahi hoga, sirf unactive hoga.")) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/customers/' + id;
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

function confirmDeleteCustomer(event, name) {
    return confirm("Kya aap is customer '" + name + "' ko delete karna chahte hain? Iske koi ledger/record nahi hai, isliye ye delete ho jayega.");
}
</script>
@endpush
