@extends('admin.layouts.app')

@section('title', 'Transfer Funds Between Accounts')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0 text-info"><i class="bi bi-arrow-left-right me-2"></i>Transfer Funds Between Accounts</h5>
                        <small class="text-muted">Deposit cash to bank, withdraw from bank, or transfer between wallets</small>
                    </div>
                    <a href="{{ route('admin.finance.transfers.index') }}" class="btn btn-outline-secondary btn-sm">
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

                    <form action="{{ route('admin.finance.transfers.store') }}" method="POST">
                        @csrf

                        <!-- From & To Accounts -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="from_account_id" class="form-label fw-bold text-danger">Transfer From (Debit) <span class="text-danger">*</span></label>
                                <select name="from_account_id" id="from_account_id" class="form-select form-select-lg" required onchange="updateTransferLimits()">
                                    <option value="">-- Select Source Account --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" data-balance="{{ $acc->current_balance }}" {{ old('from_account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="mt-1 small text-muted">
                                    Available: <span id="from_avail_span" class="fw-bold text-danger">Rs. 0.00</span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="to_account_id" class="form-label fw-bold text-success">Transfer To (Credit) <span class="text-danger">*</span></label>
                                <select name="to_account_id" id="to_account_id" class="form-select form-select-lg" required>
                                    <option value="">-- Select Destination Account --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('to_account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Amount & Date -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-bold">Transfer Amount (Rs.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white fw-bold">Rs.</span>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control form-control-lg fw-bold text-primary" value="{{ old('amount') }}" placeholder="0.00" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="payment_date" class="form-label fw-bold">Transfer Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="payment_date" class="form-control form-control-lg" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                            </div>
                        </div>

                        <!-- Remarks -->
                        <div class="mb-4">
                            <label for="notes" class="form-label fw-semibold">Description / Reference Note</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="e.g. Bank deposit slip #123, ATM cash withdrawal, etc.">{{ old('notes') }}</textarea>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                            <a href="{{ route('admin.finance.transfers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-info text-white px-4 py-2 fw-semibold">
                                <i class="bi bi-arrow-left-right me-1"></i> Complete Transfer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateTransferLimits() {
    var sel = document.getElementById('from_account_id');
    var opt = sel.options[sel.selectedIndex];
    var bal = opt ? parseFloat(opt.getAttribute('data-balance') || 0) : 0;
    document.getElementById('from_avail_span').innerText = 'Rs. ' + bal.toLocaleString('en-US', {minimumFractionDigits: 2});
}

document.addEventListener('DOMContentLoaded', updateTransferLimits);
</script>
@endsection
