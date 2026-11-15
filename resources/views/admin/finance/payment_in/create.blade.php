@extends('admin.layouts.app')

@section('title', 'Record Payment In (Wasooli)')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0 text-success"><i class="bi bi-arrow-down-left-circle-fill me-2"></i>Record Payment In (Cash Received / Recovery)</h5>
                        <small class="text-muted">Receive payment from customer or record other income</small>
                    </div>
                    <a href="{{ route('admin.finance.payment-in.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to List
                    </a>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('admin.finance.payment-in.store') }}" method="POST">
                        @csrf

                        <!-- Payment Category Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Payment Type <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <input type="radio" class="btn-check" name="category" id="cat_customer" value="customer_payment" checked autocomplete="off" onchange="toggleCategory()">
                                    <label class="btn btn-outline-success w-100 py-2 d-flex align-items-center justify-content-center gap-2" for="cat_customer">
                                        <i class="bi bi-person-check-fill fs-5"></i> Customer Recovery (Udhaar Wasooli)
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <input type="radio" class="btn-check" name="category" id="cat_direct" value="direct_income" autocomplete="off" onchange="toggleCategory()">
                                    <label class="btn btn-outline-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2" for="cat_direct">
                                        <i class="bi bi-cash-coin fs-5"></i> Direct Income / Other Source
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Selection Row -->
                        <div id="customer_section" class="mb-3 p-3 bg-light rounded border">
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label for="customer_id" class="form-label fw-semibold">Select Customer <span class="text-danger">*</span></label>
                                    <select name="customer_id" id="customer_id" class="form-select" onchange="updateCustomerInfo()">
                                        <option value="">-- Choose Customer --</option>
                                        @foreach($customers as $c)
                                            <option value="{{ $c->id }}" data-balance="{{ $c->balance }}" data-phone="{{ $c->phone }}" {{ (old('customer_id') == $c->id || (isset($selectedCustomer) && $selectedCustomer->id == $c->id)) ? 'selected' : '' }}>
                                                {{ $c->name }} {{ $c->phone ? "({$c->phone})" : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label text-muted small">Current Due Balance (Udhaar)</label>
                                    <div class="p-2 bg-white rounded border d-flex justify-content-between align-items-center">
                                        <span class="text-muted small">Owed to Shop:</span>
                                        <span id="cust_balance_display" class="fw-bold text-danger fs-6">Rs. 0.00</span>
                                    </div>
                                    <div class="mt-1 small text-muted d-flex justify-content-between">
                                        <span>Balance After Pay:</span>
                                        <span id="cust_after_balance" class="fw-semibold text-success">Rs. 0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Account & Amount Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="account_id" class="form-label fw-semibold">Deposit Account (Khaata) <span class="text-danger">*</span></label>
                                <select name="account_id" id="account_id" class="form-select" required>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Balance: Rs. {{ number_format($acc->current_balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">The cash/bank account where this money will be added</small>
                            </div>

                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-semibold">Amount Received (Rs.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white fw-bold">Rs.</span>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control form-control-lg fw-bold text-success" value="{{ old('amount') }}" placeholder="0.00" required oninput="calcRemainingBalance()">
                                </div>
                            </div>
                        </div>

                        <!-- Date, Payment Method & Reference -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="payment_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" id="payment_method" class="form-select" required>
                                    <option value="Cash" {{ old('payment_method') == 'Cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="Bank Transfer" {{ old('payment_method') == 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer / Online</option>
                                    <option value="Cheque" {{ old('payment_method') == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                    <option value="JazzCash / EasyPaisa" {{ old('payment_method') == 'JazzCash / EasyPaisa' ? 'selected' : '' }}>JazzCash / EasyPaisa</option>
                                    <option value="Card" {{ old('payment_method') == 'Card' ? 'selected' : '' }}>Credit / Debit Card</option>
                                    <option value="Other" {{ old('payment_method') == 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="reference_number" class="form-label fw-semibold">Reference / Slip / Trx #</label>
                                <input type="text" name="reference_number" id="reference_number" class="form-control" value="{{ old('reference_number') }}" placeholder="e.g. Chq #1234, Trx ID">
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="mb-4">
                            <label for="notes" class="form-label fw-semibold">Description / Remarks</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Any remarks or transaction notes...">{{ old('notes') }}</textarea>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                            <a href="{{ route('admin.finance.payment-in.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success px-4 py-2 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i> Save Payment & Generate Voucher
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCategory() {
    var isCust = document.getElementById('cat_customer').checked;
    var custSec = document.getElementById('customer_section');
    var custSelect = document.getElementById('customer_id');
    if (isCust) {
        custSec.style.display = 'block';
        custSelect.required = true;
    } else {
        custSec.style.display = 'none';
        custSelect.required = false;
    }
}

function updateCustomerInfo() {
    var select = document.getElementById('customer_id');
    var opt = select.options[select.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    document.getElementById('cust_balance_display').innerText = 'Rs. ' + bal.toLocaleString('en-US', {minimumFractionDigits: 2});
    calcRemainingBalance();
}

function calcRemainingBalance() {
    var select = document.getElementById('customer_id');
    var opt = select.options[select.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    var amt = parseFloat(document.getElementById('amount').value || 0);
    var after = bal - amt;
    var el = document.getElementById('cust_after_balance');
    el.innerText = 'Rs. ' + after.toLocaleString('en-US', {minimumFractionDigits: 2});
    if (after <= 0) {
        el.className = 'fw-bold text-success';
    } else {
        el.className = 'fw-bold text-warning';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleCategory();
    updateCustomerInfo();
});
</script>
@endsection
