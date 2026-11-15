@extends('admin.layouts.app')

@section('title', 'Payment Out (Adaigi / Supplier Payments)')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-arrow-up-right-circle-fill text-danger me-2"></i>Payment Out (Supplier Payments & Cash Out)</h4>
            <p class="text-muted small mb-0">Record and track all cash/bank disbursements paid to suppliers, vendors or direct payments</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.finance.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Finance Dashboard
            </a>
            <button type="button" class="btn btn-danger btn-sm fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentOutModal">
                <i class="bi bi-plus-lg me-1"></i> Record Payment Out
            </button>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.finance.payment-out.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Supplier / Vendor</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->name }} (Payable: Rs. {{ number_format($s->balance, 0) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">Paid From Account</label>
                    <select name="account_id" class="form-select form-select-sm">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">From Date</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">To Date</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                </div>
                <div class="col-md-3 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route('admin.finance.payment-out.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <div class="bg-danger bg-opacity-10 text-danger fw-bold px-3 py-1 rounded border border-danger border-opacity-25 text-nowrap d-flex align-items-center">
                        Total: Rs. {{ number_format($totalAmount, 2) }}
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Voucher #</th>
                            <th>Date</th>
                            <th>Supplier / Payee</th>
                            <th>Paid From Account</th>
                            <th>Method</th>
                            <th>Reference #</th>
                            <th class="text-end">Amount Paid</th>
                            <th>Paid By</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                        <tr>
                            <td>
                                <a href="{{ route('admin.finance.voucher', $t->id) }}" class="fw-bold text-danger text-decoration-none">
                                    {{ $t->voucher_number }}
                                </a>
                            </td>
                            <td>{{ $t->payment_date->format('d M, Y') }}</td>
                            <td>
                                @if($t->supplier)
                                    <span class="fw-semibold text-dark">{{ $t->supplier->name }}</span>
                                    <small class="text-muted d-block">{{ $t->supplier->phone }}</small>
                                @else
                                    <span class="badge bg-light text-dark border">Direct Payment</span>
                                    @if($t->notes)<small class="text-muted d-block">{{ Str::limit($t->notes, 30) }}</small>@endif
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-primary border">{{ $t->account->name ?? 'Cash' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $t->payment_method }}</span>
                            </td>
                            <td>
                                <span class="small font-monospace">{{ $t->reference_number ?: '-' }}</span>
                            </td>
                            <td class="text-end fw-bold text-danger fs-6">
                                - Rs. {{ number_format($t->amount, 2) }}
                            </td>
                            <td>
                                <small class="text-muted">{{ $t->user->name ?? 'Admin' }}</small>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.finance.payment-out.edit', $t->id) }}" class="btn btn-outline-warning" title="Edit Voucher">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="{{ route('admin.finance.voucher', $t->id) }}" class="btn btn-outline-primary" title="Print Payment Voucher">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <form action="{{ route('admin.finance.transaction.destroy', $t->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this payment voucher? This will reverse the supplier balance and account balance!');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete & Reverse">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                No Payment Out records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($transactions->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Record Payment Out Modal -->
<div class="modal fade" id="recordPaymentOutModal" tabindex="-1" aria-labelledby="recordPaymentOutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-danger text-white py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="recordPaymentOutModalLabel">
                        <i class="bi bi-arrow-up-right-circle-fill me-2"></i>Record Payment Out (Cash Paid / Supplier Adaigi)
                    </h5>
                    <small class="text-white-50">Pay supplier balance or record direct business disbursements</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.finance.payment-out.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger py-2 mb-3">
                            <ul class="mb-0 small">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Payment Category Selection -->
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase mb-2">Payment Type <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <input type="radio" class="btn-check" name="category" id="modal_out_cat_supplier" value="supplier_payment" checked autocomplete="off" onchange="modalOutToggleCategory()">
                                <label class="btn btn-outline-danger w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold" for="modal_out_cat_supplier">
                                    <i class="bi bi-truck fs-5"></i> Supplier Payment (Khareedari ki Adaigi)
                                </label>
                            </div>
                            <div class="col-sm-6">
                                <input type="radio" class="btn-check" name="category" id="modal_out_cat_direct" value="direct_expense" autocomplete="off" onchange="modalOutToggleCategory()">
                                <label class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold" for="modal_out_cat_direct">
                                    <i class="bi bi-box-arrow-up-right fs-5"></i> Direct Payment / Other Outflow
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Supplier Selection Row -->
                    <div id="modal_supplier_section" class="mb-3 p-3 bg-light rounded border">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="modal_supplier_id" class="form-label fw-semibold">Select Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="modal_supplier_id" class="form-select" onchange="modalOutUpdateSupplierInfo()">
                                    <option value="">-- Choose Supplier --</option>
                                    @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}" data-balance="{{ $s->balance }}" data-phone="{{ $s->phone }}" {{ (old('supplier_id') == $s->id || request('supplier_id') == $s->id) ? 'selected' : '' }}>
                                            {{ $s->name }} {{ $s->phone ? "({$s->phone})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label text-muted small">Current Payable Balance (Dena Hai)</label>
                                <div class="p-2 bg-white rounded border d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">We Owe Supplier:</span>
                                    <span id="modal_supp_balance_display" class="fw-bold text-danger fs-6">Rs. 0.00</span>
                                </div>
                                <div class="mt-1 small text-muted d-flex justify-content-between">
                                    <span>Remaining to Pay:</span>
                                    <span id="modal_supp_after_balance" class="fw-semibold text-muted">Rs. 0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Account & Amount Row -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="modal_out_account_id" class="form-label fw-semibold">Paid From Account (Khaata) <span class="text-danger">*</span></label>
                            <select name="account_id" id="modal_out_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif (Balance: Rs. {{ number_format($acc->current_balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">The cash/bank account from which money will be deducted</small>
                        </div>

                        <div class="col-md-6">
                            <label for="modal_out_amount" class="form-label fw-semibold">Amount Paid (Rs.) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white fw-bold">Rs.</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="modal_out_amount" class="form-control form-control-lg fw-bold text-danger" value="{{ old('amount') }}" placeholder="0.00" required oninput="modalOutCalcRemainingBalance()">
                            </div>
                        </div>
                    </div>

                    <!-- Date, Payment Method & Reference -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="modal_out_payment_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" id="modal_out_payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label for="modal_out_payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="modal_out_payment_method" class="form-select" required>
                                <option value="Cash" {{ old('payment_method') == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bank Transfer" {{ old('payment_method') == 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer / Online</option>
                                <option value="Cheque" {{ old('payment_method') == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                <option value="JazzCash / EasyPaisa" {{ old('payment_method') == 'JazzCash / EasyPaisa' ? 'selected' : '' }}>JazzCash / EasyPaisa</option>
                                <option value="Card" {{ old('payment_method') == 'Card' ? 'selected' : '' }}>Credit / Debit Card</option>
                                <option value="Other" {{ old('payment_method') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="modal_out_reference_number" class="form-label fw-semibold">Reference / Cheque / Trx #</label>
                            <input type="text" name="reference_number" id="modal_out_reference_number" class="form-control" value="{{ old('reference_number') }}" placeholder="e.g. Chq #1234, Trx ID">
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="mb-0">
                        <label for="modal_out_notes" class="form-label fw-semibold">Description / Remarks</label>
                        <textarea name="notes" id="modal_out_notes" rows="2" class="form-control" placeholder="Any remarks or transaction notes...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4 py-2 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Save Payment & Generate Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function modalOutToggleCategory() {
    var isSupp = document.getElementById('modal_out_cat_supplier').checked;
    var suppSec = document.getElementById('modal_supplier_section');
    var suppSelect = document.getElementById('modal_supplier_id');
    if (isSupp) {
        suppSec.style.display = 'block';
        suppSelect.required = true;
    } else {
        suppSec.style.display = 'none';
        suppSelect.required = false;
    }
}

function modalOutUpdateSupplierInfo() {
    var select = document.getElementById('modal_supplier_id');
    var opt = select.options[select.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    document.getElementById('modal_supp_balance_display').innerText = 'Rs. ' + bal.toLocaleString('en-US', {minimumFractionDigits: 2});
    modalOutCalcRemainingBalance();
}

function modalOutCalcRemainingBalance() {
    var select = document.getElementById('modal_supplier_id');
    var opt = select.options[select.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    var amt = parseFloat(document.getElementById('modal_out_amount').value || 0);
    var after = bal - amt;
    var el = document.getElementById('modal_supp_after_balance');
    el.innerText = 'Rs. ' + after.toLocaleString('en-US', {minimumFractionDigits: 2});
    if (after <= 0) {
        el.className = 'fw-bold text-success';
    } else {
        el.className = 'fw-bold text-danger';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    modalOutToggleCategory();
    modalOutUpdateSupplierInfo();

    @if(request('open_modal') || $errors->any() || request('supplier_id'))
        var myOutModal = new bootstrap.Modal(document.getElementById('recordPaymentOutModal'));
        myOutModal.show();
    @endif
});
</script>
@endpush
@endsection
