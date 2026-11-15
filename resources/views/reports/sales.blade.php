@extends('admin.layouts.app')

@section('title', 'Sales Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-graph-up text-success me-2"></i>Sales Report</h4>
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
                    <button type="submit" class="btn btn-sm btn-primary me-1">Filter</button>
                    <a href="{{ route('admin.reports.sales') }}" class="btn btn-sm btn-secondary me-1">Reset</a>
                    <button type="button" class="btn btn-sm btn-success" onclick="exportExcel()"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body"><h5>{{ number_format($totalSales, 2) }}</h5><small>Total Sales</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body"><h5>{{ number_format($totalPaid, 2) }}</h5><small>Total Collected</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body"><h5>{{ number_format($totalDue, 2) }}</h5><small>Total Due</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body"><h5>{{ number_format($totalDiscount, 2) }}</h5><small>Total Discount</small></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable" id="salesTable">
                <thead><tr><th>Invoice</th><th>Customer</th><th>Warehouse</th><th>Date</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($sales as $sale)
                    <tr>
                        <td><span class="fw-semibold text-dark font-monospace">{{ $sale->invoice_number }}</span></td>
                        <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                        <td>{{ $sale->warehouse->name ?? 'N/A' }}</td>
                        <td>{{ $sale->sale_date }}</td>
                        <td>{{ number_format($sale->total, 2) }}</td>
                        <td>{{ number_format($sale->paid_amount, 2) }}</td>
                        <td>{{ number_format($sale->total - $sale->paid_amount, 2) }}</td>
                        <td>{!! $sale->payment_status == 'Paid' ? '<span class="badge bg-success">Paid</span>' : ($sale->payment_status == 'Partial' ? '<span class="badge bg-warning">Partial</span>' : '<span class="badge bg-danger">Due</span>') !!}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function exportExcel() {
    let table = document.getElementById('salesTable');
    let html = table.outerHTML;
    let blob = new Blob(['\uFEFF' + html], {type: 'application/vnd.ms-excel'});
    let url = URL.createObjectURL(blob);
    let a = document.createElement('a');
    a.href = url;
    a.download = 'sales_report.xls';
    a.click();
}
</script>
@endpush
