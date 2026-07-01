@extends('admin.layouts.app')

@section('title', 'Edit Expense')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header"><h5 class="mb-0">Edit Expense</h5></div>
        <div class="card-body">
            <form action="{{ route('admin.expenses.update', $expense) }}" method="POST">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">Select Category</option>
                            <option value="Rent" {{ old('category', $expense->category) == 'Rent' ? 'selected' : '' }}>Rent</option>
                            <option value="Electricity" {{ old('category', $expense->category) == 'Electricity' ? 'selected' : '' }}>Electricity</option>
                            <option value="Salary" {{ old('category', $expense->category) == 'Salary' ? 'selected' : '' }}>Salary</option>
                            <option value="Transport" {{ old('category', $expense->category) == 'Transport' ? 'selected' : '' }}>Transport</option>
                            <option value="Internet" {{ old('category', $expense->category) == 'Internet' ? 'selected' : '' }}>Internet</option>
                            <option value="Maintenance" {{ old('category', $expense->category) == 'Maintenance' ? 'selected' : '' }}>Maintenance</option>
                            <option value="Miscellaneous" {{ old('category', $expense->category) == 'Miscellaneous' ? 'selected' : '' }}>Miscellaneous</option>
                        </select>
                        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $expense->amount) }}" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="expense_date" class="form-control @error('expense_date') is-invalid @enderror" value="{{ old('expense_date', $expense->expense_date) }}" required>
                        @error('expense_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $expense->description) }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-primary">Update Expense</button>
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
