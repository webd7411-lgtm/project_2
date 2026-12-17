@extends('admin.layouts.app')

@section('title', 'Daily Cashbook Register (Roznamcha)')

@section('content')
<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Daily Cashbook Register (Roznamcha)</h4>
            <p class="text-muted small mb-0">Complete daily cash inflow & outflow register with live sales, purchases, recoveries, expenses, and running balance</p>
        </div>
        <div class="d-flex gap-2 no-print">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer"></i> Print Roznamcha
            </button>
            <a href="{{ route('admin.sales.pos') }}" class="btn btn-warning btn-sm fw-semibold text-dark">
                <i class="bi bi-cart-fill"></i> POS Sale
            </a>
            <a href="{{ route('admin.finance.payment-in.create') }}" class="btn btn-success btn-sm">
                <i class="bi bi-plus-lg"></i> + Payment In
            </a>
            <a href="{{ route('admin.finance.payment-out.create') }}" class="btn btn-danger btn-sm">
                <i class="bi bi-dash-lg"></i> + Payment Out
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.reports.cashbook') }}" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Account Channel</label>
                    <select name="account_id" class="form-select form-select-sm">
                        <option value="">All Accounts Combined</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">From Date</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ $from }}">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">To Date</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ $to }}">
                </div>
                <div class="col-md-3 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel"></i> View Register</button>
                    <a href="{{ route('admin.reports.cashbook', ['from' => date('Y-m-d'), 'to' => date('Y-m-d')]) }}" class="btn btn-outline-secondary btn-sm">Today</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Print Header -->
    <div class="d-none d-print-block text-center border-bottom pb-2 mb-3">
        <h3 class="fw-bold mb-0">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
        <p class="text-muted small mb-1">{{ \App\Models\Setting::getValue('shop_tagline', 'Premium Cloth Shop & Fabric Specialist') }}</p>
        <h5 class="fw-bold text-uppercase mt-2">Daily Cashbook Register (Roznamcha)</h5>
        <small class="text-muted">
            Account: {{ $selectedAccount ? $selectedAccount->name : 'All Accounts Combined' }} &bull; 
            Period: {{ \Carbon\Carbon::parse($from)->format('d M, Y') }} to {{ \Carbon\Carbon::parse($to)->format('d M, Y') }} &bull;
            Printed: {{ now()->format('d M, Y h:i A') }}
        </small>
    </div>

    <!-- Breakdown KPI Cards (Sales, Purchases, Expenses, Payment In, Payment Out, Balances) -->
    <div class="row g-2 mb-3">
        <!-- 1. Opening Balance -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2">
                <div class="card-body p-2">
                    <div class="stat-label text-muted small">Opening Balance</div>
                    <div class="stat-number fs-5 text-secondary">
                        Rs. {{ number_format($openingBalance, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">Before {{ \Carbon\Carbon::parse($from)->format('d M') }}</small>
                </div>
            </div>
        </div>

        <!-- 2. Sales Cash In -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2 border-start border-primary border-3">
                <div class="card-body p-2">
                    <div class="stat-label text-primary small"><i class="bi bi-cart-check me-1"></i>Sale (Cash In)</div>
                    <div class="stat-number fs-5 text-primary">
                        + Rs. {{ number_format($totalSalesCash, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">{{ $totalSalesCount }} Invoices paid</small>
                </div>
            </div>
        </div>

        <!-- 3. Payment In (Recovery) -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2 border-start border-success border-3">
                <div class="card-body p-2">
                    <div class="stat-label text-success small"><i class="bi bi-arrow-down-left-circle me-1"></i>Payment In (Wasooli)</div>
                    <div class="stat-number fs-5 text-success">
                        + Rs. {{ number_format($totalPaymentIn, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">{{ $totalPaymentInCount }} Recoveries / Income</small>
                </div>
            </div>
        </div>

        <!-- 4. Closing Balance -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2 bg-light">
                <div class="card-body p-2">
                    <div class="stat-label text-dark small fw-bold">Closing Balance</div>
                    <div class="stat-number fs-5 fw-bold {{ $closingBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                        Rs. {{ number_format($closingBalance, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">Current Net Cash Position</small>
                </div>
            </div>
        </div>

        <!-- 5. Purchases Cash Paid -->
        <div class="col-md-4 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2 border-start border-dark border-3">
                <div class="card-body p-2">
                    <div class="stat-label text-dark small"><i class="bi bi-cart-plus me-1"></i>Purchase (Cash Paid)</div>
                    <div class="stat-number fs-5 text-dark">
                        - Rs. {{ number_format($totalPurchasesCash, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">{{ $totalPurchasesCount }} Purchases paid cash</small>
                </div>
            </div>
        </div>

        <!-- 6. Payment Out (Supplier Adaigi) -->
        <div class="col-md-4 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2 border-start border-danger border-3">
                <div class="card-body p-2">
                    <div class="stat-label text-danger small"><i class="bi bi-arrow-up-right-circle me-1"></i>Payment Out (Adaigi)</div>
                    <div class="stat-number fs-5 text-danger">
                        - Rs. {{ number_format($totalPaymentOut, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">{{ $totalPaymentOutCount }} Supplier payments</small>
                </div>
            </div>
        </div>

        <!-- 7. Expenses (Operating) -->
        <div class="col-md-4 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100 p-2 border-start border-warning border-3">
                <div class="card-body p-2">
                    <div class="stat-label text-warning small"><i class="bi bi-wallet2 me-1"></i>Expense (Ikhrajat)</div>
                    <div class="stat-number fs-5 text-danger">
                        - Rs. {{ number_format($totalExpenses, 2) }}
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">{{ $totalExpensesCount }} Expenses recorded</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Inflow vs Outflow Total Banner -->
    <div class="alert alert-light border shadow-sm py-2 px-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="fw-bold text-muted small text-uppercase">Period Total Summary:</span>
            <span class="badge px-3 py-1.5 fs-6 fw-bold border" style="background-color: #dcfce7 !important; color: #15803d !important; border-color: #86efac !important;">
                <i class="bi bi-arrow-down-left me-1"></i> Total Cash In: +Rs. {{ number_format($totalIn, 2) }}
            </span>
            <span class="badge px-3 py-1.5 fs-6 fw-bold border" style="background-color: #fee2e2 !important; color: #b91c1c !important; border-color: #fca5a5 !important;">
                <i class="bi bi-arrow-up-right me-1"></i> Total Cash Out: -Rs. {{ number_format($totalOut, 2) }}
            </span>
        </div>
        <div>
            @php $netMovement = $totalIn - $totalOut; @endphp
            <span class="small text-muted me-1">Net Movement:</span>
            <span class="fw-bold fs-6 {{ $netMovement >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $netMovement >= 0 ? '+' : '' }}Rs. {{ number_format($netMovement, 2) }}
            </span>
        </div>
    </div>

    <!-- Cashbook Register Journal Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-book-half text-primary me-2"></i>Daily Register Transactions (Roznamcha Journal)</h6>
            <span class="badge bg-light text-muted border">{{ count($cashbookEntries) }} Total Entries</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 cashbook-register-table">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 110px;">Date & Time</th>
                            <th style="width: 140px;">Voucher / Inv #</th>
                            <th style="width: 120px;">Category</th>
                            <th>Description / Party</th>
                            <th style="width: 130px;">Account</th>
                            <th style="width: 100px;">Method</th>
                            <th class="text-end text-success" style="width: 130px;">Cash In (+)</th>
                            <th class="text-end text-danger" style="width: 130px;">Cash Out (-)</th>
                            <th class="text-end" style="width: 140px;">Balance</th>
                            <th class="text-center no-print" style="width: 60px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Opening Balance Row -->
                        <tr class="table-secondary">
                            <td data-label="Date &amp; Time">-</td>
                            <td data-label="Voucher / Inv #"><span class="badge bg-secondary">OPENING</span></td>
                            <td data-label="Category"><span class="badge bg-light text-dark border">Starting</span></td>
                            <td data-label="Description / Party" class="fw-semibold">Starting Cash Balance Prior to {{ \Carbon\Carbon::parse($from)->format('d M, Y') }}</td>
                            <td data-label="Account"><small class="text-muted">{{ $selectedAccount ? $selectedAccount->name : 'All Accounts' }}</small></td>
                            <td data-label="Method">-</td>
                            <td data-label="Cash In (+)" class="text-end text-muted">-</td>
                            <td data-label="Cash Out (-)" class="text-end text-muted">-</td>
                            <td data-label="Balance" class="text-end fw-bold">Rs. {{ number_format($openingBalance, 2) }}</td>
                            <td data-label="Action" class="no-print"></td>
                        </tr>

                        @forelse($cashbookEntries as $entry)
                        <tr>
                            <td data-label="Date &amp; Time">
                                <span class="fw-semibold">{{ \Carbon\Carbon::parse($entry['date'])->format('d M, Y') }}</span>
                                <small class="text-muted d-block">{{ $entry['time'] }}</small>
                            </td>
                            <td data-label="Voucher / Inv #">
                                <a href="{{ $entry['url'] }}" class="fw-bold text-decoration-none">
                                    {{ $entry['voucher'] }}
                                </a>
                            </td>
                            <td data-label="Category">
                                @php
                                    $bColor = $entry['badge_color'] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $bColor }} bg-opacity-10 text-{{ $bColor }} border border-{{ $bColor }} border-opacity-25">
                                    {{ $entry['badge'] ?? $entry['type'] }}
                                </span>
                            </td>
                            <td data-label="Description / Party">
                                <span class="fw-semibold text-dark">{{ $entry['party'] }}</span>
                                @if($entry['ref'])
                                    <small class="text-muted d-block font-monospace">Ref: {{ $entry['ref'] }}</small>
                                @endif
                            </td>
                            <td data-label="Account">{{ $entry['account'] }}</td>
                            <td data-label="Method">
                                <span class="badge bg-light text-dark border">{{ $entry['method'] }}</span>
                            </td>
                            <td data-label="Cash In (+)" class="text-end fw-semibold text-success">
                                @if($entry['credit'] > 0)
                                    + {{ number_format($entry['credit'], 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td data-label="Cash Out (-)" class="text-end fw-semibold text-danger">
                                @if($entry['debit'] > 0)
                                    - {{ number_format($entry['debit'], 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td data-label="Balance" class="text-end fw-bold {{ $entry['balance'] >= 0 ? 'text-primary' : 'text-danger' }}">
                                Rs. {{ number_format($entry['balance'], 2) }}
                            </td>
                            <td data-label="Action" class="text-center no-print">
                                <a href="{{ $entry['url'] }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="View / Print Slip">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr class="cashbook-empty-row">
                            <td colspan="10" class="text-center text-muted py-5">
                                No entries recorded for the selected period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="6" class="text-end">Summary Movement:</td>
                            <td class="text-end text-success">+ Rs. {{ number_format($totalIn, 2) }}</td>
                            <td class="text-end text-danger">- Rs. {{ number_format($totalOut, 2) }}</td>
                            <td class="text-end text-primary fs-6">Rs. {{ number_format($closingBalance, 2) }}</td>
                            <td class="no-print"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
