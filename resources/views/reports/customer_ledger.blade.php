@extends('admin.layouts.app')

@section('title', 'Customer Ledger - ' . ($selectedCustomer->name ?? 'Statement'))

@push('styles')
<style>
    .ledger-card {
        border-radius: 0.85rem;
        border: none;
    }
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-info { background-color: #e0f2fe; color: #0284c7; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4f46e5; }
    
    @media print {
        #sidebar, .navbar, .ledger-filter-card, .btn-print-hide {
            display: none !important;
        }
        .page-content, .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        .print-statement-header {
            display: block !important;
            margin-bottom: 25px;
        }
    }
    .print-statement-header {
        display: none;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4">

    <!-- Print Header -->
    <div class="print-statement-header">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <div>
                <h2 class="fw-bold text-dark mb-0">Ali Cut Peace</h2>
                <p class="text-muted small mb-0">Premium Cloth Shop • Customer Account Statement</p>
            </div>
            <div class="text-end">
                <h5 class="fw-bold text-primary mb-1">CUSTOMER STATEMENT</h5>
                <small class="text-muted">Generated: {{ now()->format('d M Y, h:i A') }}</small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-6">
                <h6 class="fw-bold mb-1">Customer Details:</h6>
                <p class="mb-0"><strong>{{ $selectedCustomer->name }}</strong></p>
                <p class="mb-0 text-muted small">Phone: {{ $selectedCustomer->phone ?? '-' }}</p>
                <p class="mb-0 text-muted small">Address: {{ $selectedCustomer->address ?? '-' }}</p>
            </div>
            <div class="col-6 text-end">
                <h6 class="fw-bold mb-1">Statement Period:</h6>
                <p class="mb-0 small">{{ request('from') ? \Carbon\Carbon::parse(request('from'))->format('d M Y') : 'Beginning' }} to {{ request('to') ? \Carbon\Carbon::parse(request('to'))->format('d M Y') : 'Today' }}</p>
                <h5 class="fw-bold text-danger mt-2">Closing Due: Rs. {{ number_format($summary['closing_balance'], 2) }}</h5>
            </div>
        </div>
    </div>

    <!-- Page Title & Top Actions -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 btn-print-hide">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.reports.customer-ledger') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> All Customers
                </a>
                <h4 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person-lines-fill text-primary me-2"></i>Customer Account Ledger
                </h4>
            </div>
            <p class="text-muted small mb-0 mt-1">Detailed chronological transaction statement and running balances</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Statement
            </button>
            <button onclick="exportLedgerTableToCSV('customer_ledger_{{ Str::slug($selectedCustomer->name) }}.csv')" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-file-earmark-excel"></i> Export CSV
            </button>
            <a href="{{ route('admin.customers.show', $selectedCustomer) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-person"></i> View Profile
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card ledger-filter-card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.customer-ledger') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Select Customer</label>
                    <select name="customer_id" class="form-select form-select-sm" required onchange="this.form.submit()">
                        <option value="">-- Choose Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ $selectedCustomer->id == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} (Due: Rs. {{ number_format($c->balance, 0) }}) {{ $c->phone ? '• ' . $c->phone : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                </div>

                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-funnel"></i> Apply Filter
                    </button>
                    @if(request()->hasAny(['from', 'to']))
                        <a href="{{ route('admin.reports.customer-ledger', ['customer_id' => $selectedCustomer->id]) }}" class="btn btn-outline-secondary btn-sm" title="Clear Date Range">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Customer Profile Summary Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-md-5 border-end-md">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-soft-primary p-3 rounded-circle text-primary fs-3">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1 text-dark">{{ $selectedCustomer->name }}</h4>
                            <p class="text-muted small mb-0"><i class="bi bi-telephone me-1"></i>{{ $selectedCustomer->phone ?? 'No phone' }}</p>
                            <p class="text-muted small mb-0"><i class="bi bi-geo-alt me-1"></i>{{ $selectedCustomer->address ?? 'No address registered' }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="row text-center g-2">
                        <div class="col-3">
                            <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Opening Due</small>
                            <span class="fw-bold fs-6 text-dark">Rs. {{ number_format($summary['opening_balance'], 2) }}</span>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Total Invoiced</small>
                            <span class="fw-bold fs-6 text-primary">Rs. {{ number_format($summary['total_debit'], 2) }}</span>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Total Paid</small>
                            <span class="fw-bold fs-6 text-success">Rs. {{ number_format($summary['total_credit'], 2) }}</span>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Closing Balance</small>
                            <span class="fw-bold fs-5 text-danger">Rs. {{ number_format($summary['closing_balance'], 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Ledger Statement Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-journal-text me-2 text-primary"></i>Statement of Account (Running Ledger)
            </h6>
            <span class="badge bg-light text-muted border px-2.5 py-1">
                {{ $ledgerEntries->count() }} Transactions Recorded
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="ledgerReportTable">
                    <thead class="table-light border-bottom">
                        <tr class="text-uppercase small fw-bold text-muted">
                            <th class="ps-3">Date</th>
                            <th>Transaction Type</th>
                            <th>Ref / Invoice #</th>
                            <th>Description</th>
                            <th>Method</th>
                            <th class="text-end text-primary">Debit (Invoiced)</th>
                            <th class="text-end text-success">Credit (Paid)</th>
                            <th class="text-end pe-3">Running Balance Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Opening Balance Row -->
                        <tr class="table-light">
                            <td class="ps-3 fw-semibold text-muted">{{ request('from') ? \Carbon\Carbon::parse(request('from'))->format('d M Y') : '-' }}</td>
                            <td><span class="badge bg-secondary">Opening</span></td>
                            <td class="text-muted small">BAL-FORWARD</td>
                            <td class="fw-semibold">Opening Balance Brought Forward</td>
                            <td>-</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end pe-3 fw-bold text-dark">Rs. {{ number_format($summary['opening_balance'], 2) }}</td>
                        </tr>

                        @forelse($ledgerEntries as $entry)
                            <tr>
                                <td class="ps-3 text-dark small fw-semibold">
                                    {{ \Carbon\Carbon::parse($entry['date'])->format('d M Y') }}
                                </td>
                                <td>
                                    @if($entry['type'] === 'Invoice')
                                        <span class="badge badge-soft-primary">Sale Invoice</span>
                                    @elseif($entry['type'] === 'Recovery Payment')
                                        <span class="badge badge-soft-success">Payment Received</span>
                                    @elseif($entry['type'] === 'Sales Return')
                                        <span class="badge badge-soft-danger">Sales Return</span>
                                    @else
                                        <span class="badge bg-light text-dark">{{ $entry['type'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($entry['url']))
                                        <a href="{{ $entry['url'] }}" class="fw-bold text-decoration-none text-primary">
                                            {{ $entry['ref'] }}
                                        </a>
                                    @else
                                        <code class="text-dark">{{ $entry['ref'] }}</code>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $entry['description'] }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $entry['payment_method'] ?? '-' }}</span>
                                </td>
                                <td class="text-end fw-semibold text-primary">
                                    {{ $entry['debit'] > 0 ? 'Rs. ' . number_format($entry['debit'], 2) : '-' }}
                                </td>
                                <td class="text-end fw-semibold text-success">
                                    {{ $entry['credit'] > 0 ? 'Rs. ' . number_format($entry['credit'], 2) : '-' }}
                                </td>
                                <td class="text-end pe-3 fw-bold {{ $entry['balance'] > 0 ? 'text-danger' : 'text-success' }}">
                                    Rs. {{ number_format($entry['balance'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    No transactions found for this customer in the selected date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="5" class="ps-3 text-end">Totals:</td>
                            <td class="text-end text-primary">Rs. {{ number_format($summary['total_debit'], 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($summary['total_credit'], 2) }}</td>
                            <td class="text-end pe-3 fs-6 text-danger">Rs. {{ number_format($summary['closing_balance'], 2) }}</td>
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
function exportLedgerTableToCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("#ledgerReportTable tr");
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll("td, th");
        for (let j = 0; j < cols.length; j++) {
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
