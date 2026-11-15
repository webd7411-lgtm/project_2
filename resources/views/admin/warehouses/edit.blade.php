@extends('admin.layouts.app')

@section('title', 'Edit Warehouse')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Edit Warehouse</h5>
            <a href="{{ route('admin.warehouses.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Warehouses
            </a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.warehouses.update', $warehouse) }}" method="POST">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $warehouse->name) }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $warehouse->phone) }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2">{{ old('address', $warehouse->address) }}</textarea>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" name="status" class="form-check-input" id="status" value="1" {{ $warehouse->status ? 'checked' : '' }}>
                    <label class="form-check-label" for="status">Active</label>
                </div>
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="{{ route('admin.warehouses.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
