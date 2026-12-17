@extends('admin.layouts.app')

@section('title', 'Payment Accounts (Khatay)')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-bank2 text-primary me-2"></i>Payment Accounts & Bank Channels</h4>
            <p class="text-muted small mb-0">Manage cash counters, bank accounts, Easypaisa/Jazzcash wallets and view individual account ledgers</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.finance.statement') }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-file-earmark-spreadsheet"></i> Account Statement
            </a>
            <a href="{{ route('admin.finance.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Finance Dashboard
            </a>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createAccountModal">
                <i class="bi bi-plus-lg me-1"></i> Add New Account
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Total Banner -->
    <div class="alert alert-light border border-primary border-opacity-25 shadow-sm d-flex justify-content-between align-items-center py-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle fs-4">
                <i class="bi bi-safe2"></i>
            </div>
            <div>
                <h6 class="mb-0 text-muted">Combined Liquid Balance Across All Accounts</h6>
                <h3 class="mb-0 fw-bold text-primary">Rs. {{ number_format($totalBalance, 2) }}</h3>
            </div>
        </div>
        <div>
            <span class="badge bg-primary px-3 py-2 fs-6">{{ $accounts->count() }} Total Accounts</span>
        </div>
    </div>

    <!-- Tabs: Active / Deleted -->
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link active show text-primary fw-bold" id="tab-active" data-bs-toggle="tab" href="#active-accounts">
                <i class="bi bi-check-circle me-1"></i> Active Accounts
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-muted fw-bold" id="tab-deleted" data-bs-toggle="tab" href="{{ route('admin.finance.accounts.deleted') }}">
                <i class="bi bi-trash me-1"></i> Deleted Accounts
            </a>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade active show" id="active-accounts">
            <!-- Accounts Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Account Name</th>
                                    <th>Bank Name</th>
                                    <th>Account / IBAN #</th>
                                    <th>Branch</th>
                                    <th class="text-end">Opening Balance</th>
                                    <th class="text-end">Current Balance</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($accounts as $acc)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="fw-bold text-dark">{{ $acc->name }}</span>
                                        @if($acc->notes)
                                            <small class="text-muted d-block">{{ Str::limit($acc->notes, 30) }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $acc->bank_name ?: 'Cash Account' }}</span>
                                    </td>
                                    <td>
                                        <span class="small font-monospace">{{ $acc->account_number ?: '-' }}</span>
                                    </td>
                                    <td>{{ $acc->branch ?: '-' }}</td>
                                    <td class="text-end text-muted">
                                        Rs. {{ number_format($acc->opening_balance, 2) }}
                                    </td>
                                    <td class="text-end fw-bold fs-6 {{ $acc->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                                        Rs. {{ number_format($acc->current_balance, 2) }}
                                    </td>
                                    <td>
                                        @if($acc->is_active)
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('admin.finance.statement', ['account_id' => $acc->id]) }}" class="btn btn-outline-info" title="View Account Statement">
                                                <i class="bi bi-file-earmark-spreadsheet"></i> Statement
                                            </a>
                                            <a href="{{ route('admin.finance.accounts.show', $acc->id) }}" class="btn btn-outline-primary" title="View Full Ledger">
                                                <i class="bi bi-receipt"></i> Ledger
                                            </a>
                                            <button type="button" class="btn btn-outline-warning" 
                                                    onclick="editAccount({{ $acc->id }}, '{{ addslashes($acc->name) }}', '{{ addslashes($acc->bank_name ?? '') }}', '{{ addslashes($acc->account_number ?? '') }}', '{{ addslashes($acc->branch ?? '') }}', '{{ addslashes($acc->notes ?? '') }}', {{ $acc->is_active ? 1 : 0 }}, {{ (float)$acc->current_balance }})" 
                                                    title="Edit Account">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            @if($acc->transactions_count > 0 || (float)$acc->current_balance != 0)
                                            <button type="button" class="btn btn-outline-warning" 
                                                    onclick="confirmDeactivateAccount({{ $acc->id }}, '{{ addslashes($acc->name) }}')"
                                                    title="Deactivate (has transactions/balance)">
                                                <i class="bi bi-pause-circle"></i> Unactive
                                            </button>
                                            @else
                                            <form action="{{ route('admin.finance.accounts.destroy', $acc->id) }}" method="POST" onsubmit="return confirmDeleteAccount(event, '{{ addslashes($acc->name) }}');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger" title="Delete Account">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        No active accounts created yet. Click "+ Add New Account" above to create one.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Account Modal -->
<div class="modal fade" id="createAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-bank me-1"></i> Add New Payment Account</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.finance.accounts.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="row g-2 mb-2.5">
                        <div class="col-7">
                            <label class="form-label small fw-bold mb-1">Account Title / Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Counter Cash, Meezan, JazzCash" required autofocus>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold mb-1">Bank / Channel Name</label>
                            <input type="text" name="bank_name" class="form-control form-control-sm" placeholder="Meezan, HBL, Cash">
                        </div>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Account / IBAN #</label>
                            <input type="text" name="account_number" class="form-control form-control-sm" placeholder="0101-0102938475">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Branch Name / Code</label>
                            <input type="text" name="branch" class="form-control form-control-sm" placeholder="Main Market Branch">
                        </div>
                    </div>

                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Opening Balance (Rs) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white">Rs.</span>
                            <input type="number" step="0.01" min="0" name="opening_balance" class="form-control fw-bold text-primary" value="0.00" required>
                        </div>
                        <small class="text-muted" style="font-size:11px;">Initial cash or bank balance when starting</small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Remarks / Notes</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Any extra information..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Account Modal -->
<div class="modal fade" id="editAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Payment Account</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editAccountForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3">
                    <div class="row g-2 mb-2.5">
                        <div class="col-7">
                            <label class="form-label small fw-bold mb-1">Account Title / Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_account_name" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold mb-1">Bank / Channel Name</label>
                            <input type="text" name="bank_name" id="edit_account_bank" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Account / IBAN #</label>
                            <input type="text" name="account_number" id="edit_account_number" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Branch Name / Code</label>
                            <input type="text" name="branch" id="edit_account_branch" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Current Balance</label>
                            <div class="fs-6 fw-bold text-primary p-1.5 bg-light rounded border" id="edit_account_balance_display">
                                Rs. 0.00
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Status</label>
                            <select name="is_active" id="edit_account_status" class="form-select form-select-sm">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Remarks / Notes</label>
                        <textarea name="notes" id="edit_account_notes" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">Update Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function editAccount(id, name, bank, number, branch, notes, isActive, currentBalance) {
    document.getElementById('editAccountForm').action = '/admin/finance/accounts/' + id;
    document.getElementById('edit_account_name').value = name;
    document.getElementById('edit_account_bank').value = bank;
    document.getElementById('edit_account_number').value = number;
    document.getElementById('edit_account_branch').value = branch;
    document.getElementById('edit_account_notes').value = notes;
    document.getElementById('edit_account_status').value = isActive ? '1' : '0';
    document.getElementById('edit_account_balance_display').textContent = 'Rs. ' + parseFloat(currentBalance).toLocaleString('en-US', { minimumFractionDigits: 2 });

    var modal = new bootstrap.Modal(document.getElementById('editAccountModal'));
    modal.show();
}

function confirmDeactivateAccount(id, name) {
    if(confirm("Kya aap is account '" + name + "' ko unactive (deactivate) karna chahte hain? Isme transactions ya balance mojood hai, isliye ye delete nahi hoga, sirf unactive hoga.")) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/finance/accounts/' + id;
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

function confirmDeleteAccount(event, name) {
    return confirm("Kya aap is account '" + name + "' ko delete karna chahte hain? Isme koi transaction ya balance nahi hai, isliye ye permanently delete ho jayega.");
}
</script>
@endpush
