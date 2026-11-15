@extends('admin.layouts.app')

@section('title', 'Vendor Ledger Summary')

@push('styles')
<style>
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-warning { background-color: #fef3c7; color: #d97706; }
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
                <i class="bi bi-truck text-primary me-2"></i>Vendor / Supplier Accounts & Ledger Summary
            </h4>
            <p class="text-muted small mb-0">Overview of all vendor payables, total inventory purchases, payments made, and outstanding balances</p>
        </div>
        <div class="d-flex gap-2 btn-print-hide">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Summary
            </button>
            <button onclick="exportVendorSummaryCSV('vendor_accounts_summary.csv')" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-file-earmark-excel"></i> Export CSV
            </button>
        </div>
    </div>

    <!-- Quick Vendor Select Box -->
    <div class="card border-0 shadow-sm mb-4 filter-select-box bg-light">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.vendor-ledger') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <label class="form-label small fw-bold text-dark mb-1">Search & Open Single Vendor Statement:</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">-- Choose Vendor to Open Detailed Account Ledger --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">
                                {{ $s->name }} (Outstanding Payable: Rs. {{ number_format($s->balance, 2) }}) {{ $s->phone ? '• Phone: ' . $s->phone : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-journal-text me-1"></i> Open Vendor Statement
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Overall KPI Cards -->
    @php
        $totalSuppliersCount = $suppliersList->count();
        $totalPayables = $suppliersList->sum('balance');
        $suppliersWithDues = $suppliersList->filter(fn($s) => $s->balance > 0)->count();
        $totalPurchasesSum = $suppliersList->sum('purchases_sum_total_cost');
        $totalPaidSum = $suppliersList->sum('purchases_sum_paid_amount');
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-primary">
                <small class="text-muted fw-semibold text-uppercase">Total Vendors</small>
                <h4 class="fw-bold text-dark mt-2 mb-0">{{ number_format($totalSuppliersCount) }}</h4>
                <small class="text-muted mt-1">{{ $suppliersWithDues }} with pending payables</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-warning">
                <small class="text-muted fw-semibold text-uppercase">Total Market Payables</small>
                <h4 class="fw-bold text-warning mt-2 mb-0">Rs. {{ number_format($totalPayables, 0) }}</h4>
                <small class="text-muted mt-1">Owed to Vendors</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-info">
                <small class="text-muted fw-semibold text-uppercase">Total Purchased</small>
                <h4 class="fw-bold text-dark mt-2 mb-0">Rs. {{ number_format($totalPurchasesSum, 0) }}</h4>
                <small class="text-muted mt-1">Gross Purchases</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-success">
                <small class="text-muted fw-semibold text-uppercase">Total Paid to Vendors</small>
                <h4 class="fw-bold text-success mt-2 mb-0">Rs. {{ number_format($totalPaidSum, 0) }}</h4>
                <small class="text-muted mt-1">Paid on purchases</small>
            </div>
        </div>
    </div>

    <!-- Master Vendors Summary Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-truck text-primary me-2"></i>All Vendor Balances & Payables Summary
            </h6>
            <span class="badge bg-light text-muted border px-2.5 py-1">
                {{ $suppliersList->count() }} Vendor Accounts
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="vendorSummaryTable">
                    <thead class="table-light border-bottom">
                        <tr class="text-uppercase small fw-bold text-muted">
                            <th class="ps-3">#</th>
                            <th>Vendor Name</th>
                            <th>Contact Phone</th>
                            <th>Address</th>
                            <th class="text-center">Purchase Bills</th>
                            <th class="text-end">Total Purchased</th>
                            <th class="text-end">Total Paid</th>
                            <th class="text-end">Outstanding Payable</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3 btn-print-hide">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliersList as $index => $supplier)
                            <tr class="{{ $supplier->balance > 0 ? 'table-warning-subtle' : '' }}">
                                <td class="ps-3 text-muted small">{{ $index + 1 }}</td>
                                <td>
                                    <a href="{{ route('admin.reports.vendor-ledger', ['supplier_id' => $supplier->id]) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $supplier->name }}
                                    </a>
                                </td>
                                <td>
                                    @if($supplier->phone)
                                        <a href="tel:{{ $supplier->phone }}" class="text-muted small text-decoration-none">
                                            <i class="bi bi-telephone text-primary me-1"></i>{{ $supplier->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ Str::limit($supplier->address ?? '-', 30) }}</td>
                                <td class="text-center">
                                    <span class="badge badge-soft-primary">{{ $supplier->purchases_count }}</span>
                                </td>
                                <td class="text-end small">Rs. {{ number_format($supplier->purchases_sum_total_cost ?? 0, 2) }}</td>
                                <td class="text-end text-success small">Rs. {{ number_format($supplier->purchases_sum_paid_amount ?? 0, 2) }}</td>
                                <td class="text-end fw-bold {{ $supplier->balance > 0 ? 'text-warning' : 'text-success' }}">
                                    Rs. {{ number_format($supplier->balance, 2) }}
                                </td>
                                <td class="text-center">
                                    @if($supplier->balance > 0)
                                        <span class="badge badge-soft-warning">Payable Due</span>
                                    @else
                                        <span class="badge badge-soft-success">All Clear</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 btn-print-hide">
                                    <a href="{{ route('admin.reports.vendor-ledger', ['supplier_id' => $supplier->id]) }}" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" style="font-size: 0.8rem;">
                                        <i class="bi bi-journal-text me-1"></i> Statement
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    No vendor accounts registered yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="5" class="ps-3 text-end">Grand Totals:</td>
                            <td class="text-end">Rs. {{ number_format($totalPurchasesSum, 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($totalPaidSum, 2) }}</td>
                            <td class="text-end text-warning fs-6">Rs. {{ number_format($totalPayables, 2) }}</td>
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
function exportVendorSummaryCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("#vendorSummaryTable tr");
    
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
