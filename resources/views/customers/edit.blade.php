@extends('admin.layouts.app')

@section('title', 'Edit Customer')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Edit Customer: {{ $customer->name }}</h5>
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.customers.update', $customer) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $customer->name) }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $customer->phone) }}">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="3">{{ old('address', $customer->address) }}</textarea>
                            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Balance (Rs)</label>
                            <input type="text" class="form-control bg-light" value="{{ number_format((float) $customer->balance, 2) }}" readonly disabled>
                            <small class="text-muted">Balance direct edit nahi ho sakta — sirf sales, returns aur payments (ledger) se update hota hai.</small>
                        </div>

                        <div class="p-3 bg-light rounded border mb-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="credit_allowed" id="creditAllowedEdit" value="1" {{ old('credit_allowed', $customer->credit_allowed) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold text-dark" for="creditAllowedEdit">
                                    <i class="bi bi-shield-check text-primary me-1"></i> Allow Credit (Udhaar ki Ijazat)
                                </label>
                            </div>
                            <div id="creditLimitWrapperEdit">
                                <label class="form-label small mb-1 fw-semibold">Credit Limit (Rs) <span class="text-muted fw-normal">(0 = Unlimited)</span></label>
                                <input type="number" step="0.01" min="0" name="credit_limit" class="form-control form-control-sm @error('credit_limit') is-invalid @enderror" value="{{ old('credit_limit', $customer->credit_limit ?? 0) }}" placeholder="e.g. 50000">
                                @error('credit_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Customer</button>
                        <a href="{{ route('admin.customers.index') }}" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
