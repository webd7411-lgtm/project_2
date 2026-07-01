@extends('admin.layouts.app')

@section('title', 'Expenses')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Expenses</h4>
        <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Expense</a>
    </div>

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-auto">
                            <select name="category" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}" placeholder="From">
                        </div>
                        <div class="col-auto">
                            <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}" placeholder="To">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                            <a href="{{ route('admin.expenses.index') }}" class="btn btn-sm btn-secondary">Reset</a>
                        </div>
                        <div class="col-auto ms-auto">
                            <strong>Total: ${{ number_format($totalExpenses, 2) }}</strong>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Description</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenses as $expense)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><span class="badge bg-info">{{ $expense->category }}</span></td>
                        <td>${{ number_format($expense->amount, 2) }}</td>
                        <td>{{ Str::limit($expense->description, 30) ?? '-' }}</td>
                        <td>{{ $expense->expense_date }}</td>
                        <td>
                            <a href="{{ route('admin.expenses.edit', $expense) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('admin.expenses.destroy', $expense) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>$(document).ready(function() { $('.datatable').DataTable(); });</script>
@endpush
