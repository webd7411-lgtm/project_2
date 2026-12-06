@extends('admin.layouts.app')

@section('title', 'Edit Payment Out #' . $transaction->voucher_number)

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-pencil-square me-2"></i>Edit Payment Out (Voucher #{{ $transaction->voucher_number }})</h5>
                        <small class="text-muted">Update supplier payment or direct expense record</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.finance.voucher', $transaction->id) }}" class="btn btn-outline-dark btn-sm" data-print-inline="true">
                            <i class="bi bi-printer"></i> Voucher
                        </a>
                        <a href="{{ route('admin.finance.payment-out.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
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

                    <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-3">
                        <i class="bi bi-info-circle-fill me-2 fs-5 text-info"></i>
                        <span><strong>Automatic Adjustment:</strong> Update karne se pehle purani amount account aur supplier ke ledger se revert ho kar nayi amount ke mutabiq theek ho jayegi.</span>
                    </div>

                    <form action="{{ route('admin.finance.payment-out.update', $transaction->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Payment Category Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Payment Type <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <input type="radio" class="btn-check" name="category" id="cat_supplier" value="supplier_payment" {{ old('category', $transaction->category) === 'supplier_payment' ? 'checked' : '' }} autocomplete="off" onchange="toggleCategory()">
                                    <label class="btn btn-outline-danger w-100 py-2 d-flex align-items-center justify-content-center gap-2" for="cat_supplier">
                                        <i class="bi bi-truck fs-5"></i> Supplier Payment (Khareedari ki Adaigi)
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <input type="radio" class="btn-check" name="category" id="cat_direct" value="direct_expense" {{ old('category', $transaction->category) === 'direct_expense' ? 'checked' : '' }} autocomplete="off" onchange="toggleCategory()">
                                    <label class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2" for="cat_direct">
                                        <i class="bi bi-box-arrow-up-right fs-5"></i> Direct Payment / Other Outflow
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Supplier Selection Row -->
                        <div id="supplier_section" class="mb-3 p-3 bg-light rounded border">
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label for="supplier_id" class="form-label fw-semibold">Select Supplier <span class="text-danger">*</span></label>
                                    <select name="supplier_id" id="supplier_id" class="form-select" onchange="updateSupplierInfo()">
                                        <option value="">-- Choose Supplier --</option>
                                        @foreach($suppliers as $s)
                                            <option value="{{ $s->id }}" data-balance="{{ $s->balance }}" data-phone="{{ $s->phone }}" {{ old('supplier_id', $transaction->supplier_id) == $s->id ? 'selected' : '' }}>
                                                {{ $s->name }} {{ $s->phone ? "({$s->phone})" : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label text-muted small">Payable Balance (Shop owes supplier)</label>
                                    <div class="p-2 bg-white rounded border d-flex justify-content-between align-items-center">
                                        <span class="text-muted small">Total Payable:</span>
                                        <span id="sup_balance_display" class="fw-bold text-danger fs-6">Rs. 0.00</span>
                                    </div>
                                    <div class="mt-1 small text-muted d-flex justify-content-between">
                                        <span>Balance After Pay:</span>
                                        <span id="sup_after_balance" class="fw-semibold text-success">Rs. 0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Account & Amount Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="account_id" class="form-label fw-semibold">Paid From Account (Khaata) <span class="text-danger">*</span></label>
                                <select name="account_id" id="account_id" class="form-select" required>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('account_id', $transaction->account_id) == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Available: Rs. {{ number_format($acc->current_balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">The cash counter or bank account where money will be deducted</small>
                            </div>

                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-semibold">Amount to Pay (Rs.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white fw-bold">Rs.</span>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control form-control-lg fw-bold text-danger" value="{{ old('amount', (float)$transaction->amount) }}" required oninput="calcRemainingBalance()">
                                </div>
                            </div>
                        </div>

                        <!-- Date & Payment Method Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="payment_date" class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="payment_date" class="form-control" value="{{ old('payment_date', \Carbon\Carbon::parse($transaction->payment_date)->format('Y-m-d')) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label for="payment_method" class="form-label fw-semibold">Payment Mode <span class="text-danger">*</span></label>
                                <select name="payment_method" id="payment_method" class="form-select" required>
                                    <option value="Cash" {{ old('payment_method', $transaction->payment_method) == 'Cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="Bank Transfer" {{ old('payment_method', $transaction->payment_method) == 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                    <option value="Cheque" {{ old('payment_method', $transaction->payment_method) == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                    <option value="EasyPaisa" {{ old('payment_method', $transaction->payment_method) == 'EasyPaisa' ? 'selected' : '' }}>EasyPaisa</option>
                                    <option value="JazzCash" {{ old('payment_method', $transaction->payment_method) == 'JazzCash' ? 'selected' : '' }}>JazzCash</option>
                                    <option value="Online / Card" {{ old('payment_method', $transaction->payment_method) == 'Online / Card' ? 'selected' : '' }}>Online / Card</option>
                                    <option value="Other" {{ old('payment_method', $transaction->payment_method) == 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="reference_number" class="form-label fw-semibold">Reference # (Optional)</label>
                                <input type="text" name="reference_number" id="reference_number" class="form-control" value="{{ old('reference_number', $transaction->reference_number) }}" placeholder="e.g. Bill #, Cheque #">
                            </div>
                        </div>

                        <!-- Notes / Remarks -->
                        <div class="mb-4">
                            <label for="notes" class="form-label fw-semibold">Description / Notes</label>
                            <textarea name="notes" id="notes" class="form-control" rows="2" placeholder="Details about this payment to supplier...">{{ old('notes', $transaction->notes) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.finance.payment-out.index') }}" class="btn btn-secondary px-4">Cancel</a>
                            <button type="submit" class="btn btn-danger px-5 fw-bold">
                                <i class="bi bi-check-circle me-1"></i> Update Payment Out
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleCategory() {
    var isSupplier = document.getElementById('cat_supplier').checked;
    var supplierSection = document.getElementById('supplier_section');
    var supplierSelect = document.getElementById('supplier_id');

    if (isSupplier) {
        supplierSection.style.display = 'block';
        supplierSelect.required = true;
    } else {
        supplierSection.style.display = 'none';
        supplierSelect.required = false;
        supplierSelect.value = '';
        updateSupplierInfo();
    }
}

function updateSupplierInfo() {
    var select = document.getElementById('supplier_id');
    var balanceDisplay = document.getElementById('sup_balance_display');
    var selectedOption = select.options[select.selectedIndex];

    if (selectedOption && selectedOption.dataset.balance !== undefined) {
        var bal = parseFloat(selectedOption.dataset.balance) || 0;
        balanceDisplay.textContent = 'Rs. ' + bal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } else {
        balanceDisplay.textContent = 'Rs. 0.00';
    }
    calcRemainingBalance();
}

function calcRemainingBalance() {
    var select = document.getElementById('supplier_id');
    var selectedOption = select.options[select.selectedIndex];
    var currentBalance = 0;

    if (selectedOption && selectedOption.dataset.balance !== undefined) {
        currentBalance = parseFloat(selectedOption.dataset.balance) || 0;
    }

    var payAmount = parseFloat(document.getElementById('amount').value) || 0;
    var remaining = currentBalance - payAmount;
    var afterDisplay = document.getElementById('sup_after_balance');

    afterDisplay.textContent = 'Rs. ' + remaining.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (remaining > 0) {
        afterDisplay.className = 'fw-semibold text-danger';
    } else {
        afterDisplay.className = 'fw-semibold text-success';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleCategory();
    updateSupplierInfo();
});
</script>
@endpush
