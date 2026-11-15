@extends('admin.layouts.app')

@section('title', 'Payment In (Wasooli / Recovery)')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-arrow-down-left-circle-fill text-success me-2"></i>Payment In (Customer Recovery & Cash In)</h4>
            <p class="text-muted small mb-0">Record and track all cash/bank recoveries received from customers or other income sources</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.finance.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Finance Dashboard
            </a>
            <button type="button" class="btn btn-success btn-sm fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentInModal">
                <i class="bi bi-plus-lg me-1"></i> Record Payment In
            </button>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.finance.payment-in.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Customer</label>
                    <select name="customer_id" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} (Balance: Rs. {{ number_format($c->balance, 0) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">Account</label>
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
                    <a href="{{ route('admin.finance.payment-in.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <div class="bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded border border-success border-opacity-25 text-nowrap d-flex align-items-center">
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
                            <th>Customer / Source</th>
                            <th>Deposit Account</th>
                            <th>Method</th>
                            <th>Reference #</th>
                            <th class="text-end">Amount Received</th>
                            <th>Received By</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                        <tr>
                            <td>
                                <a href="{{ route('admin.finance.voucher', $t->id) }}" class="fw-bold text-success text-decoration-none">
                                    {{ $t->voucher_number }}
                                </a>
                            </td>
                            <td>{{ $t->payment_date->format('d M, Y') }}</td>
                            <td>
                                @if($t->customer)
                                    <span class="fw-semibold text-dark">{{ $t->customer->name }}</span>
                                    <small class="text-muted d-block">{{ $t->customer->phone }}</small>
                                @else
                                    <span class="badge bg-light text-dark border">Direct Income</span>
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
                            <td class="text-end fw-bold text-success fs-6">
                                + Rs. {{ number_format($t->amount, 2) }}
                            </td>
                            <td>
                                <small class="text-muted">{{ $t->user->name ?? 'Admin' }}</small>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.finance.payment-in.edit', $t->id) }}" class="btn btn-outline-warning" title="Edit Voucher">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="{{ route('admin.finance.voucher', $t->id) }}" class="btn btn-outline-primary" title="Print Receipt / Voucher">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <form action="{{ route('admin.finance.transaction.destroy', $t->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this payment voucher? This will reverse the customer balance and account balance!');" class="d-inline">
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
                                No Payment In records found.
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

<!-- Record Payment In Modal -->
<div class="modal fade" id="recordPaymentInModal" tabindex="-1" aria-labelledby="recordPaymentInModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-success text-white py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="recordPaymentInModalLabel">
                        <i class="bi bi-arrow-down-left-circle-fill me-2"></i>Record Payment In (Cash Received / Recovery)
                    </h5>
                    <small class="text-white-50">Receive payment from customer or record other income</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.finance.payment-in.store') }}" method="POST">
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
                                <input type="radio" class="btn-check" name="category" id="modal_cat_customer" value="customer_payment" checked autocomplete="off" onchange="modalToggleCategory()">
                                <label class="btn btn-outline-success w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold" for="modal_cat_customer">
                                    <i class="bi bi-person-check-fill fs-5"></i> Customer Recovery (Udhaar Wasooli)
                                </label>
                            </div>
                            <div class="col-sm-6">
                                <input type="radio" class="btn-check" name="category" id="modal_cat_direct" value="direct_income" autocomplete="off" onchange="modalToggleCategory()">
                                <label class="btn btn-outline-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold" for="modal_cat_direct">
                                    <i class="bi bi-cash-coin fs-5"></i> Direct Income / Other Source
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Selection Row -->
                    <div id="modal_customer_section" class="mb-3 p-3 bg-light rounded border">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="modal_customer_id" class="form-label fw-semibold">Select Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" id="modal_customer_id" class="form-select" onchange="modalUpdateCustomerInfo()">
                                    <option value="">-- Choose Customer --</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" data-balance="{{ $c->balance }}" data-phone="{{ $c->phone }}" {{ (old('customer_id') == $c->id || request('customer_id') == $c->id) ? 'selected' : '' }}>
                                            {{ $c->name }} {{ $c->phone ? "({$c->phone})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label text-muted small">Current Due Balance (Udhaar)</label>
                                <div class="p-2 bg-white rounded border d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">Owed to Shop:</span>
                                    <span id="modal_cust_balance_display" class="fw-bold text-danger fs-6">Rs. 0.00</span>
                                </div>
                                <div class="mt-1 small text-muted d-flex justify-content-between">
                                    <span>Balance After Pay:</span>
                                    <span id="modal_cust_after_balance" class="fw-semibold text-success">Rs. 0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Account & Amount Row -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="modal_account_id" class="form-label fw-semibold">Deposit Account (Khaata) <span class="text-danger">*</span></label>
                            <select name="account_id" id="modal_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif (Balance: Rs. {{ number_format($acc->current_balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">The cash/bank account where this money will be added</small>
                        </div>

                        <div class="col-md-6">
                            <label for="modal_amount" class="form-label fw-semibold">Amount Received (Rs.) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white fw-bold">Rs.</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="modal_amount" class="form-control form-control-lg fw-bold text-success" value="{{ old('amount') }}" placeholder="0.00" required oninput="modalCalcRemainingBalance()">
                            </div>
                        </div>
                    </div>

                    <!-- Date, Payment Method & Reference -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="modal_payment_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" id="modal_payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label for="modal_payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="modal_payment_method" class="form-select" required>
                                <option value="Cash" {{ old('payment_method') == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bank Transfer" {{ old('payment_method') == 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer / Online</option>
                                <option value="Cheque" {{ old('payment_method') == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                <option value="JazzCash / EasyPaisa" {{ old('payment_method') == 'JazzCash / EasyPaisa' ? 'selected' : '' }}>JazzCash / EasyPaisa</option>
                                <option value="Card" {{ old('payment_method') == 'Card' ? 'selected' : '' }}>Credit / Debit Card</option>
                                <option value="Other" {{ old('payment_method') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="modal_reference_number" class="form-label fw-semibold">Reference / Slip / Trx #</label>
                            <input type="text" name="reference_number" id="modal_reference_number" class="form-control" value="{{ old('reference_number') }}" placeholder="e.g. Chq #1234, Trx ID">
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="mb-0">
                        <label for="modal_notes" class="form-label fw-semibold">Description / Remarks</label>
                        <textarea name="notes" id="modal_notes" rows="2" class="form-control" placeholder="Any remarks or transaction notes...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 py-2 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Save Payment & Generate Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function modalToggleCategory() {
    var isCust = document.getElementById('modal_cat_customer').checked;
    var custSec = document.getElementById('modal_customer_section');
    var custSelect = document.getElementById('modal_customer_id');
    if (isCust) {
        custSec.style.display = 'block';
        custSelect.required = true;
    } else {
        custSec.style.display = 'none';
        custSelect.required = false;
    }
}

function modalUpdateCustomerInfo() {
    var select = document.getElementById('modal_customer_id');
    var opt = select.options[select.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    document.getElementById('modal_cust_balance_display').innerText = 'Rs. ' + bal.toLocaleString('en-US', {minimumFractionDigits: 2});
    modalCalcRemainingBalance();
}

function modalCalcRemainingBalance() {
    var select = document.getElementById('modal_customer_id');
    var opt = select.options[select.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    var amt = parseFloat(document.getElementById('modal_amount').value || 0);
    var after = bal - amt;
    var el = document.getElementById('modal_cust_after_balance');
    el.innerText = 'Rs. ' + after.toLocaleString('en-US', {minimumFractionDigits: 2});
    if (after <= 0) {
        el.className = 'fw-bold text-success';
    } else {
        el.className = 'fw-bold text-warning';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    modalToggleCategory();
    modalUpdateCustomerInfo();

    @if(request('open_modal') || $errors->any() || request('customer_id'))
        var myModal = new bootstrap.Modal(document.getElementById('recordPaymentInModal'));
        myModal.show();
    @endif
});
</script>
@endpush
@endsection
