@extends('admin.layouts.app')

@section('title', 'Expense Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-wallet2 text-danger me-2"></i>Expense Report</h4>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>
    <div class="card mb-3">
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
                <div class="col-auto"><input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}"></div>
                <div class="col-auto"><input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}"></div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <a href="{{ route('admin.reports.expenses') }}" class="btn btn-sm btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <div class="card bg-danger text-white"><div class="card-body"><h5>{{ number_format($totalExpenses, 2) }}</h5><small>Total Expenses</small></div></div>
        </div>
        <div class="col-md-6">
            <div class="card"><div class="card-body">
                <h6>By Category</h6>
                @foreach($categoryTotals as $cat => $amt)
                <div class="d-flex justify-content-between"><span>{{ $cat }}</span><strong>{{ number_format($amt, 2) }}</strong></div>
                @endforeach
            </div></div>
        </div>
    </div>

    <div class="card"><div class="card-body">
        <table class="table table-hover datatable">
            <thead><tr><th>Date</th><th>Category</th><th>Amount</th><th>Description</th></tr></thead>
            <tbody>
                @foreach($expenses as $e)
                <tr><td>{{ $e->expense_date }}</td><td><span class="badge bg-info">{{ $e->category }}</span></td><td>{{ number_format($e->amount, 2) }}</td><td>{{ $e->description ?? '-' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div></div>
</div>
@endsection
