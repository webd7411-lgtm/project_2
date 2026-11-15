@extends('admin.layouts.app')

@section('title', 'Customer Ledger Summary')

@push('styles')
<style>
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4f46e5; }
    @media print {
        #sidebar, .navbar, .btn-print-hide, .filter-select-box {
            display: none !important;
        }
        .card { border: none !important; box-shadow: none !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4">

    <!-- Top Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-person-lines-fill text-primary me-2"></i>Customer Accounts & Ledger Summary
            </h4>
            <p class="text-muted small mb-0">Overview of all customer receivables, total sales, collections, and outstanding dues</p>
        </div>
        <div class="d-flex gap-2 btn-print-hide">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Summary
            </button>
            <button onclick="exportCustomerSummaryCSV('customer_accounts_summary.csv')" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-file-earmark-excel"></i> Export CSV
            </button>
        </div>
    </div>

    <!-- Quick Customer Select Box -->
    <div class="card border-0 shadow-sm mb-4 filter-select-box bg-light">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.customer-ledger') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <label class="form-label small fw-bold text-dark mb-1">Search & Open Single Customer Ledger Statement:</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">-- Choose Customer to Open Detailed Account Ledger --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">
                                {{ $c->name }} (Outstanding Due: Rs. {{ number_format($c->balance, 2) }}) {{ $c->phone ? '• Phone: ' . $c->phone : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-journal-text me-1"></i> Open Customer Statement
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Overall KPI Cards -->
    @php
        $totalCustomersCount = $customersList->count();
        $totalReceivables = $customersList->sum('balance');
        $customersWithDues = $customersList->filter(fn($c) => $c->balance > 0)->count();
        $totalSalesSum = $customersList->sum('sales_sum_total');
        $totalPaidSum = $customersList->sum('sales_sum_paid_amount');
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-primary">
                <small class="text-muted fw-semibold text-uppercase">Total Customers</small>
                <h4 class="fw-bold text-dark mt-2 mb-0">{{ number_format($totalCustomersCount) }}</h4>
                <small class="text-muted mt-1">{{ $customersWithDues }} with pending dues</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-danger">
                <small class="text-muted fw-semibold text-uppercase">Total Market Dues</small>
                <h4 class="fw-bold text-danger mt-2 mb-0">Rs. {{ number_format($totalReceivables, 0) }}</h4>
                <small class="text-danger mt-1">Outstanding Receivables</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-info">
                <small class="text-muted fw-semibold text-uppercase">Total Invoiced (Sales)</small>
                <h4 class="fw-bold text-dark mt-2 mb-0">Rs. {{ number_format($totalSalesSum, 0) }}</h4>
                <small class="text-muted mt-1">Gross Invoiced</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-success">
                <small class="text-muted fw-semibold text-uppercase">Total Collected</small>
                <h4 class="fw-bold text-success mt-2 mb-0">Rs. {{ number_format($totalPaidSum, 0) }}</h4>
                <small class="text-muted mt-1">Paid on sales</small>
            </div>
        </div>
    </div>

    <!-- Master Customers Summary Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-people-fill text-primary me-2"></i>All Customer Balances & Receivables Summary
            </h6>
            <span class="badge bg-light text-muted border px-2.5 py-1">
                {{ $customersList->count() }} Customer Accounts
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="customerSummaryTable">
                    <thead class="table-light border-bottom">
                        <tr class="text-uppercase small fw-bold text-muted">
                            <th class="ps-3">#</th>
                            <th>Customer Name</th>
                            <th>Contact Phone</th>
                            <th>Address</th>
                            <th class="text-center">Orders Count</th>
                            <th class="text-end">Total Invoiced</th>
                            <th class="text-end">Total Paid</th>
                            <th class="text-end">Outstanding Due</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3 btn-print-hide">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customersList as $index => $customer)
                            <tr class="{{ $customer->balance > 0 ? 'table-warning-subtle' : '' }}">
                                <td class="ps-3 text-muted small">{{ $index + 1 }}</td>
                                <td>
                                    <a href="{{ route('admin.reports.customer-ledger', ['customer_id' => $customer->id]) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $customer->name }}
                                    </a>
                                </td>
                                <td>
                                    @if($customer->phone)
                                        <a href="tel:{{ $customer->phone }}" class="text-muted small text-decoration-none">
                                            <i class="bi bi-telephone text-primary me-1"></i>{{ $customer->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ Str::limit($customer->address ?? '-', 30) }}</td>
                                <td class="text-center">
                                    <span class="badge badge-soft-primary">{{ $customer->sales_count }}</span>
                                </td>
                                <td class="text-end small">Rs. {{ number_format($customer->sales_sum_total ?? 0, 2) }}</td>
                                <td class="text-end text-success small">Rs. {{ number_format($customer->sales_sum_paid_amount ?? 0, 2) }}</td>
                                <td class="text-end fw-bold {{ $customer->balance > 0 ? 'text-danger' : 'text-success' }}">
                                    Rs. {{ number_format($customer->balance, 2) }}
                                </td>
                                <td class="text-center">
                                    @if($customer->balance > 0)
                                        <span class="badge badge-soft-danger">Due Active</span>
                                    @else
                                        <span class="badge badge-soft-success">All Clear</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 btn-print-hide">
                                    <a href="{{ route('admin.reports.customer-ledger', ['customer_id' => $customer->id]) }}" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" style="font-size: 0.8rem;">
                                        <i class="bi bi-journal-text me-1"></i> Statement
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    No customer accounts registered yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="5" class="ps-3 text-end">Grand Totals:</td>
                            <td class="text-end">Rs. {{ number_format($totalSalesSum, 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($totalPaidSum, 2) }}</td>
                            <td class="text-end text-danger fs-6">Rs. {{ number_format($totalReceivables, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function exportCustomerSummaryCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("#customerSummaryTable tr");
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll("td, th");
        for (let j = 0; j < cols.length - 1; j++) {
            let text = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, " ").trim();
            text = text.replace(/"/g, '""');
            row.push('"' + text + '"');
        }
        if (row.length > 0) {
            csv.push(row.join(","));
        }
    }

    let csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
    let downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>
@endpush
