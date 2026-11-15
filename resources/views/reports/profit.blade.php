@extends('admin.layouts.app')

@section('title', 'Profit Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-cash-stack text-warning me-2"></i>Profit & Loss Report</h4>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-auto">
                    <label class="form-label small">From</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                </div>
                <div class="col-auto">
                    <label class="form-label small">To</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                </div>
                <div class="col-auto">
                    <label class="form-label small">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <a href="{{ route('admin.reports.profit') }}" class="btn btn-sm btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body"><h5>{{ number_format($totalRevenue, 2) }}</h5><small>Total Revenue</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body"><h5>{{ number_format($totalCost, 2) }}</h5><small>Total Cost</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body"><h5>{{ number_format($totalProfit, 2) }}</h5><small>Gross Profit</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card {{ $netProfit >= 0 ? 'bg-success' : 'bg-danger' }} text-white">
                <div class="card-body"><h5>{{ number_format($netProfit, 2) }}</h5><small>Net Profit (after expenses)</small></div>
            </div>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-md-6">
            <div class="card"><div class="card-header">Revenue vs Cost</div>
                <div class="card-body">
                    <canvas id="profitChart" height="200"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card"><div class="card-header">Summary</div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr><td>Total Revenue (Sales)</td><td class="text-end">{{ number_format($totalRevenue, 2) }}</td></tr>
                        <tr><td>Total Cost of Goods Sold</td><td class="text-end">{{ number_format($totalCost, 2) }}</td></tr>
                        <tr class="fw-bold"><td>Gross Profit</td><td class="text-end">{{ number_format($totalProfit, 2) }}</td></tr>
                        <tr><td>Total Expenses</td><td class="text-end">{{ number_format($totalExpenses, 2) }}</td></tr>
                        <tr class="fw-bold {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}"><td>Net Profit</td><td class="text-end">{{ number_format($netProfit, 2) }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('profitChart'), {
    type: 'bar',
    data: {
        labels: ['Revenue', 'Cost', 'Gross Profit', 'Net Profit'],
        datasets: [{
            data: [{{ $totalRevenue }}, {{ $totalCost }}, {{ $totalProfit }}, {{ $netProfit }}],
            backgroundColor: ['#0d6efd', '#dc3545', '#198754', '#{{ $netProfit >= 0 ? '198754' : 'dc3545' }}']
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>
@endpush
