@extends('admin.layouts.app')

@section('title', 'Add New Payment Account')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-bank me-2"></i>Add New Payment Account</h5>
                        <small class="text-muted">Create a cash register, bank account, or mobile wallet</small>
                    </div>
                    <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to Accounts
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

                    <form action="{{ route('admin.finance.accounts.store') }}" method="POST">
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label for="name" class="form-label fw-semibold">Account Title / Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Counter Cash, Meezan Business A/C, JazzCash" value="{{ old('name') }}" required autofocus>
                            </div>
                            <div class="col-md-5">
                                <label for="bank_name" class="form-label fw-semibold">Bank / Channel Name</label>
                                <input type="text" name="bank_name" id="bank_name" class="form-control" placeholder="e.g. Meezan Bank, HBL, Cash, JazzCash" value="{{ old('bank_name') }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="account_number" class="form-label fw-semibold">Account / IBAN Number</label>
                                <input type="text" name="account_number" id="account_number" class="form-control" placeholder="e.g. 0101-0102938475" value="{{ old('account_number') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="branch" class="form-label fw-semibold">Branch Name / Code</label>
                                <input type="text" name="branch" id="branch" class="form-control" placeholder="e.g. Main Market Branch" value="{{ old('branch') }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="opening_balance" class="form-label fw-semibold">Opening Balance (Rs.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white fw-bold">Rs.</span>
                                    <input type="number" step="0.01" min="0" name="opening_balance" id="opening_balance" class="form-control form-control-lg fw-bold text-primary" placeholder="0.00" value="{{ old('opening_balance', '0.00') }}" required>
                                </div>
                                <small class="text-muted">Initial cash or bank balance when starting</small>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label fw-semibold">Description / Remarks</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Any extra information about this account...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                            <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i> Save Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
