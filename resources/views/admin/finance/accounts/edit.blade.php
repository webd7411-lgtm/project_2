@extends('admin.layouts.app')

@section('title', 'Edit Payment Account')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-pencil me-2"></i>Edit Payment Account</h5>
                        <small class="text-muted">Update details for {{ $account->name }}</small>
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

                    <form action="{{ route('admin.finance.accounts.update', $account->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label for="name" class="form-label fw-semibold">Account Title / Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $account->name) }}" required>
                            </div>
                            <div class="col-md-5">
                                <label for="bank_name" class="form-label fw-semibold">Bank / Channel Name</label>
                                <input type="text" name="bank_name" id="bank_name" class="form-control" value="{{ old('bank_name', $account->bank_name) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="account_number" class="form-label fw-semibold">Account / IBAN Number</label>
                                <input type="text" name="account_number" id="account_number" class="form-control" value="{{ old('account_number', $account->account_number) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="branch" class="form-label fw-semibold">Branch Name / Code</label>
                                <input type="text" name="branch" id="branch" class="form-control" value="{{ old('branch', $account->branch) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small">Current Balance (Calculated)</label>
                                <div class="fs-5 fw-bold text-primary p-2 bg-light rounded border">
                                    Rs. {{ number_format($account->current_balance, 2) }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="is_active" class="form-label fw-semibold">Account Status</label>
                                <select name="is_active" id="is_active" class="form-select">
                                    <option value="1" {{ old('is_active', $account->is_active) ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ !old('is_active', $account->is_active) ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label fw-semibold">Description / Remarks</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control">{{ old('notes', $account->notes) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                            <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i> Update Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
