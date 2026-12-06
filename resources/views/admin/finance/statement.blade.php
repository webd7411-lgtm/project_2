@extends('admin.layouts.app')

@section('title', 'Account Statement (Ledger History)')

@push('styles')
<style>
    .stat-card-finance {
        border-radius: 12px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border: none;
    }
    .stat-card-finance:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.08) !important;
    }
    .badge-payment-in {
        background-color: #d1fae5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    .badge-payment-out {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    .badge-transfer {
        background-color: #e0e7ff;
        color: #3730a3;
        border: 1px solid #c7d2fe;
    }
    .quick-date-pill {
        cursor: pointer;
        font-size: 0.78rem;
        padding: 4px 10px;
        border-radius: 20px;
        background: #f1f5f9;
        color: #475569;
        transition: all 0.15s ease;
        border: 1px solid #cbd5e1;
        text-decoration: none;
    }
    .quick-date-pill:hover, .quick-date-pill.active {
        background: #7c3aed;
        color: #fff;
        border-color: #7c3aed;
    }

    @media print {
        body * { visibility: hidden; }
        #printableStatement, #printableStatement * { visibility: visible; }
        #printableStatement {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            background: #fff;
            color: #000;
            padding: 15px;
        }
        .no-print, nav, header, aside, .btn, .card-header, form { display: none !important; }
        .table { font-size: 11px !important; }
        .table th, .table td { padding: 4px 6px !important; border: 1px solid #ddd !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-2 px-md-3">

    <!-- Top Bar: Title & Actions -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-file-earmark-spreadsheet text-primary me-2"></i>Account Statement
            </h4>
            <p class="text-muted small mb-0">
                Complete financial ledger history & cash flow statement.
                @if($selectedAccount)
                    Viewing: <strong class="text-primary">{{ $selectedAccount->name }}</strong> ({{ $selectedAccount->bank_name ?? 'Cash Account' }})
                @else
                    Viewing: <strong class="text-success">All Accounts (Consolidated Statement)</strong>
                @endif
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm fw-semibold">
                <i class="bi bi-printer me-1"></i> Print Statement
            </button>
            <button type="button" onclick="exportStatementCSV()" class="btn btn-outline-success btn-sm fw-semibold">
                <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
            </button>
            <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-secondary btn-sm fw-semibold">
                <i class="bi bi-bank2 me-1"></i> Manage Accounts
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('admin.finance.statement') }}" method="GET" id="statementFilterForm">
                <div class="row g-3 align-items-end">
                    
                    <!-- Account Selector -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">
                            <i class="bi bi-bank me-1"></i>Select Account
                        </label>
                        <select name="account_id" class="form-select form-select-sm" onchange="document.getElementById('statementFilterForm').submit()">
                            <option value="">-- All Accounts (Consolidated) --</option>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $selectedAccountId == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 0) }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- From Date -->
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">From Date</label>
                        <input type="date" name="from" id="fromDateInput" class="form-control form-control-sm" value="{{ $from }}">
                    </div>

                    <!-- To Date -->
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">To Date</label>
                        <input type="date" name="to" id="toDateInput" class="form-control form-control-sm" value="{{ $to }}">
                    </div>

                    <!-- Transaction Type -->
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">Transaction Type</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <option value="payment_in" {{ $type === 'payment_in' ? 'selected' : '' }}>Payment In (Wasooli)</option>
                            <option value="payment_out" {{ $type === 'payment_out' ? 'selected' : '' }}>Payment Out (Adaigi)</option>
                            <option value="transfer" {{ $type === 'transfer' ? 'selected' : '' }}>Fund Transfers</option>
                        </select>
                    </div>

                    <!-- Keyword Search -->
                    <div class="col-md-3 col-sm-12">
                        <label class="form-label small fw-bold text-muted mb-1">Search Keyword</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" placeholder="Voucher #, Person, Notes..." value="{{ $search }}">
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="bi bi-funnel-fill"></i> Filter
                            </button>
                            @if($selectedAccountId || $from || $to || $type || $search)
                            <a href="{{ route('admin.finance.statement') }}" class="btn btn-outline-secondary" title="Reset Filters">
                                <i class="bi bi-x-lg"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Quick Date Range Shortcuts -->
                <div class="d-flex align-items-center gap-2 flex-wrap mt-3 pt-2 border-top">
                    <span class="small text-muted fw-semibold me-1"><i class="bi bi-clock-history me-1"></i>Quick Ranges:</span>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('today')">Today</button>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('yesterday')">Yesterday</button>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('this_week')">This Week</button>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('this_month')">This Month</button>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('last_month')">Last Month</button>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('this_year')">This Year</button>
                    <button type="button" class="quick-date-pill" onclick="setQuickDate('all_time')">All Time</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- 1. Opening Balance -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-finance shadow-sm bg-white p-3 h-100 border-start border-4 border-secondary">
                <span class="text-muted text-uppercase small fw-bold d-block mb-1">Opening Balance</span>
                <h4 class="fw-bold mb-0 text-dark">Rs. {{ number_format($openingBalance, 2) }}</h4>
                <small class="text-muted" style="font-size: 11px;">
                    {{ $from ? 'Position as of ' . \Carbon\Carbon::parse($from)->format('d M Y') : 'Account Initial Balance' }}
                </small>
            </div>
        </div>

        <!-- 2. Total Inflow (Credit) -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-finance shadow-sm bg-white p-3 h-100 border-start border-4 border-success">
                <span class="text-success text-uppercase small fw-bold d-block mb-1">Total Inflow (Credit)</span>
                <h4 class="fw-bold mb-0 text-success">+ Rs. {{ number_format($totalIn, 2) }}</h4>
                <small class="text-muted" style="font-size: 11px;">Customer recoveries & deposits</small>
            </div>
        </div>

        <!-- 3. Total Outflow (Debit) -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-finance shadow-sm bg-white p-3 h-100 border-start border-4 border-danger">
                <span class="text-danger text-uppercase small fw-bold d-block mb-1">Total Outflow (Debit)</span>
                <h4 class="fw-bold mb-0 text-danger">- Rs. {{ number_format($totalOut, 2) }}</h4>
                <small class="text-muted" style="font-size: 11px;">Vendor payments & expenses</small>
            </div>
        </div>

        <!-- 4. Closing Balance -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-finance shadow-sm p-3 h-100 border-start border-4 border-primary {{ $closingBalance >= 0 ? 'bg-white' : 'bg-danger bg-opacity-10' }}">
                <div class="d-flex justify-content-between align-items-start">
                    <span class="text-primary text-uppercase small fw-bold d-block mb-1">Closing Balance</span>
                    <span class="badge {{ $netCashFlow >= 0 ? 'bg-success' : 'bg-danger' }}" style="font-size: 10px;">
                        Net: {{ $netCashFlow >= 0 ? '+' : '' }}{{ number_format($netCashFlow, 0) }}
                    </span>
                </div>
                <h4 class="fw-bold mb-0 text-primary">Rs. {{ number_format($closingBalance, 2) }}</h4>
                <small class="text-muted" style="font-size: 11px;">
                    {{ $to ? 'Closing as of ' . \Carbon\Carbon::parse($to)->format('d M Y') : 'Current Ledger Balance' }}
                </small>
            </div>
        </div>
    </div>

    <!-- Printable & Screen Statement Card -->
    <div class="card border-0 shadow-sm" id="printableStatement">
        
        <!-- Printable Header (Visible on print) -->
        <div class="d-none d-print-block text-center pb-3 mb-3 border-bottom">
            @php 
                $shopLogo = \App\Models\Setting::getValue('shop_logo'); 
                $hasLogo = $shopLogo && file_exists(public_path('storage/' . $shopLogo));
            @endphp
            @if($hasLogo)
                <img src="{{ asset('storage/' . $shopLogo) }}" alt="Logo" style="max-height: 50px; margin-bottom: 6px;">
            @endif
            <h3 class="fw-bold mb-1">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
            <p class="mb-1 text-muted small">{{ \App\Models\Setting::getValue('shop_address', '') }} | Phone: {{ \App\Models\Setting::getValue('shop_phone', '') }}</p>
            <h5 class="fw-bold text-uppercase mt-2 mb-1">
                Account Statement / Ledger Sheet
            </h5>
            <p class="mb-0 small">
                <strong>Account:</strong> {{ $selectedAccount ? $selectedAccount->name . ' (' . ($selectedAccount->account_number ?? 'N/A') . ')' : 'Consolidated (All Accounts)' }}
                <span class="mx-2">•</span>
                <strong>Period:</strong> {{ $from ?: 'Beginning' }} to {{ $to ?: 'Today' }}
                <span class="mx-2">•</span>
                <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}
            </p>
        </div>

        <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-dark">
                <i class="bi bi-list-check text-primary me-2"></i>Ledger Entries ({{ count($statementRows) }} records)
            </h6>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-dark border px-2 py-1">
                    Opening: <strong>Rs. {{ number_format($openingBalance, 2) }}</strong>
                </span>
                <span class="badge bg-primary px-2 py-1">
                    Closing: <strong>Rs. {{ number_format($closingBalance, 2) }}</strong>
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="statementTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 40px;">#</th>
                            <th>Date</th>
                            <th>Voucher #</th>
                            <th>Account</th>
                            <th>Party / Particulars</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th class="text-end text-danger">Debit (Out)</th>
                            <th class="text-end text-success">Credit (In)</th>
                            <th class="text-end pe-3">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Row 0: Opening Balance -->
                        <tr class="table-secondary fw-semibold">
                            <td class="ps-3 text-muted">-</td>
                            <td>{{ $from ? \Carbon\Carbon::parse($from)->format('d M Y') : 'Initial' }}</td>
                            <td><span class="badge bg-secondary">OPENING</span></td>
                            <td>{{ $selectedAccount ? $selectedAccount->name : 'All Accounts' }}</td>
                            <td>Brought Forward Balance (Starting Position)</td>
                            <td>-</td>
                            <td>-</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end pe-3 fw-bold text-dark">
                                Rs. {{ number_format($openingBalance, 2) }}
                            </td>
                        </tr>

                        @forelse($statementRows as $index => $row)
                        @php 
                            $t = $row['transaction']; 
                            $isTransfer = $t->type === 'transfer';
                        @endphp
                        <tr>
                            <td class="ps-3 text-muted">{{ $index + 1 }}</td>
                            <td class="fw-semibold text-nowrap">
                                {{ \Carbon\Carbon::parse($t->payment_date)->format('d M Y') }}
                            </td>
                            <td>
                                <a href="{{ route('admin.finance.voucher', $t->id) }}" class="fw-bold text-decoration-none text-primary" data-print-inline="true" title="Print Voucher">
                                    {{ $t->voucher_number }}
                                </a>
                                @if($t->reference_number)
                                    <small class="text-muted d-block" style="font-size: 10px;">Ref: {{ $t->reference_number }}</small>
                                @endif
                            </td>
                            <td>
                                @if($isTransfer)
                                    <span class="d-block small fw-bold text-dark">{{ $t->account->name ?? 'N/A' }} <i class="bi bi-arrow-right text-primary"></i> {{ $t->toAccount->name ?? 'N/A' }}</span>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $t->account->name ?? 'N/A' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($t->category === 'customer_payment' && $t->customer)
                                    <span class="fw-semibold text-dark"><i class="bi bi-person me-1 text-success"></i>{{ $t->customer->name }}</span>
                                    <small class="text-muted d-block" style="font-size: 11px;">Customer Recovery / Wasooli</small>
                                @elseif($t->category === 'supplier_payment' && $t->supplier)
                                    <span class="fw-semibold text-dark"><i class="bi bi-truck me-1 text-danger"></i>{{ $t->supplier->name }}</span>
                                    <small class="text-muted d-block" style="font-size: 11px;">Vendor Payment / Adaigi</small>
                                @elseif($isTransfer)
                                    <span class="fw-semibold text-info"><i class="bi bi-arrow-left-right me-1"></i>Internal Fund Transfer</span>
                                @else
                                    <span class="fw-semibold text-dark">{{ ucfirst(str_replace('_', ' ', $t->category)) }}</span>
                                @endif

                                @if($t->notes)
                                    <small class="text-muted d-block" style="font-size: 11px;">Note: {{ $t->notes }}</small>
                                @endif
                            </td>
                            <td>
                                @if($t->type === 'payment_in')
                                    <span class="badge badge-payment-in">Inflow (In)</span>
                                @elseif($t->type === 'payment_out')
                                    <span class="badge badge-payment-out">Outflow (Out)</span>
                                @else
                                    <span class="badge badge-transfer">Transfer</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border small">{{ $t->payment_method }}</span>
                            </td>
                            <!-- Debit -->
                            <td class="text-end text-danger fw-semibold">
                                @if($row['out'] > 0)
                                    - {{ number_format($row['out'], 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <!-- Credit -->
                            <td class="text-end text-success fw-semibold">
                                @if($row['in'] > 0)
                                    + {{ number_format($row['in'], 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <!-- Running Balance -->
                            <td class="text-end pe-3 fw-bold {{ $row['running_balance'] >= 0 ? 'text-primary' : 'text-danger' }}">
                                Rs. {{ number_format($row['running_balance'], 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                No ledger transactions found matching the selected filters.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold border-top-2">
                        <tr>
                            <td colspan="7" class="text-end pe-3">TOTALS (PERIOD SUMMARY):</td>
                            <td class="text-end text-danger fs-6">- Rs. {{ number_format($totalOut, 2) }}</td>
                            <td class="text-end text-success fs-6">+ Rs. {{ number_format($totalIn, 2) }}</td>
                            <td class="text-end pe-3 text-primary fs-6">Rs. {{ number_format($closingBalance, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Printable Footer (Signatures & Verification) -->
        <div class="d-none d-print-block p-4 mt-4 border-top">
            <div class="row text-center pt-4">
                <div class="col-4">
                    <p class="border-top pt-2 mb-0 small">Prepared By</p>
                </div>
                <div class="col-4">
                    <p class="border-top pt-2 mb-0 small">Accountant Signature</p>
                </div>
                <div class="col-4">
                    <p class="border-top pt-2 mb-0 small">Authorized Signature & Stamp</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Quick date setter
function setQuickDate(range) {
    var fromInput = document.getElementById('fromDateInput');
    var toInput = document.getElementById('toDateInput');
    var today = new Date();

    function formatDate(d) {
        var month = '' + (d.getMonth() + 1);
        var day = '' + d.getDate();
        var year = d.getFullYear();
        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;
        return [year, month, day].join('-');
    }

    if (range === 'today') {
        fromInput.value = formatDate(today);
        toInput.value = formatDate(today);
    } else if (range === 'yesterday') {
        var yest = new Date();
        yest.setDate(yest.getDate() - 1);
        fromInput.value = formatDate(yest);
        toInput.value = formatDate(yest);
    } else if (range === 'this_week') {
        var firstDay = new Date(today.setDate(today.getDate() - today.getDay() + 1));
        var lastDay = new Date();
        fromInput.value = formatDate(firstDay);
        toInput.value = formatDate(lastDay);
    } else if (range === 'this_month') {
        var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        var lastDay = new Date();
        fromInput.value = formatDate(firstDay);
        toInput.value = formatDate(lastDay);
    } else if (range === 'last_month') {
        var firstDay = new Date(today.getFullYear(), today.getMonth() - 1, 1);
        var lastDay = new Date(today.getFullYear(), today.getMonth(), 0);
        fromInput.value = formatDate(firstDay);
        toInput.value = formatDate(lastDay);
    } else if (range === 'this_year') {
        var firstDay = new Date(today.getFullYear(), 0, 1);
        var lastDay = new Date();
        fromInput.value = formatDate(firstDay);
        toInput.value = formatDate(lastDay);
    } else if (range === 'all_time') {
        fromInput.value = '';
        toInput.value = '';
    }

    document.getElementById('statementFilterForm').submit();
}

// Export statement table to CSV
function exportStatementCSV() {
    var table = document.getElementById('statementTable');
    if (!table) return;

    var csv = [];
    var rows = table.querySelectorAll('tr');

    for (var i = 0; i < rows.length; i++) {
        var row = [];
        var cols = rows[i].querySelectorAll('th, td');
        for (var j = 0; j < cols.length; j++) {
            var data = cols[j].innerText.replace(/"/g, '""').replace(/\r?\n|\r/g, ' ').trim();
            row.push('"' + data + '"');
        }
        csv.push(row.join(','));
    }

    var csvString = csv.join('\n');
    var filename = 'Account_Statement_' + new Date().toISOString().slice(0,10) + '.csv';
    var blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
    
    if (navigator.msSaveBlob) {
        navigator.msSaveBlob(blob, filename);
    } else {
        var link = document.createElement('a');
        if (link.download !== undefined) {
            var url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }
}
</script>
@endpush
