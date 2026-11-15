@extends('admin.layouts.app')

@section('title', 'Finance & Accounts Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Header with Quick Action Buttons -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-wallet2 text-primary me-2"></i>Finance & Accounts Management</h4>
            <p class="text-muted small mb-0">Overview of Cash Flow, Bank Balances, Customer Recoveries & Supplier Payments</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.finance.payment-in.create') }}" class="btn btn-success d-inline-flex align-items-center gap-1">
                <i class="bi bi-arrow-down-left-circle-fill"></i> + Payment In (Wasooli)
            </a>
            <a href="{{ route('admin.finance.payment-out.create') }}" class="btn btn-danger d-inline-flex align-items-center gap-1">
                <i class="bi bi-arrow-up-right-circle-fill"></i> + Payment Out (Adaigi)
            </a>
            <a href="{{ route('admin.finance.transfers.create') }}" class="btn btn-info text-white d-inline-flex align-items-center gap-1">
                <i class="bi bi-arrow-left-right"></i> Fund Transfer
            </a>
            <a href="{{ route('admin.finance.accounts.create') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-bank"></i> + Add Account
            </a>
            <a href="{{ route('admin.finance.statement') }}" class="btn btn-outline-dark d-inline-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-spreadsheet"></i> Account Statement
            </a>
        </div>
    </div>

    <!-- 4 Key Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Liquid Cash/Bank -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-primary me-3">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Liquid Funds</div>
                        <div class="stat-number fs-4 text-primary">Rs. {{ number_format($totalAccountBalance, 2) }}</div>
                        <small class="text-muted">{{ $accounts->count() }} Active Accounts</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Receivables (Customers Owe Us) -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-success me-3">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Receivables</div>
                        <div class="stat-number fs-4 text-success">Rs. {{ number_format($totalReceivables, 2) }}</div>
                        <small class="text-muted">Customers se lena hai</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payables (We Owe Suppliers) -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-danger me-3">
                        <i class="bi bi-truck"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Payables</div>
                        <div class="stat-number fs-4 text-danger">Rs. {{ number_format($totalPayables, 2) }}</div>
                        <small class="text-muted">Suppliers ko dena hai</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today Cash Flow -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-warning me-3">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                    <div>
                        <div class="stat-label">Today's Cash Flow</div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-success fw-bold small"><i class="bi bi-arrow-down-short"></i>+{{ number_format($todayIn, 0) }}</span>
                            <span class="text-danger fw-bold small"><i class="bi bi-arrow-up-short"></i>-{{ number_format($todayOut, 0) }}</span>
                        </div>
                        <small class="text-muted">Month: In Rs. {{ number_format($monthIn, 0) }} | Out Rs. {{ number_format($monthOut, 0) }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Accounts Grid -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-bank2 text-primary me-2"></i>Accounts & Payment Channels</h6>
                    <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-sm btn-outline-secondary">Manage All Accounts</a>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        @forelse($accounts as $acc)
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <div class="p-3 rounded border border-light-subtle bg-light bg-opacity-50 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h6 class="fw-bold mb-1 text-dark">{{ $acc->name }}</h6>
                                        <span class="badge {{ $acc->current_balance >= 0 ? 'bg-success' : 'bg-danger' }}">
                                            {{ $acc->bank_name ?: 'Cash' }}
                                        </span>
                                    </div>
                                    @if($acc->account_number)
                                        <small class="text-muted d-block">A/C: {{ $acc->account_number }}</small>
                                    @endif
                                </div>
                                <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                                    <span class="fs-5 fw-bold {{ $acc->current_balance >= 0 ? 'text-primary' : 'text-danger' }}">
                                        Rs. {{ number_format($acc->current_balance, 2) }}
                                    </span>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('admin.finance.statement', ['account_id' => $acc->id]) }}" class="btn btn-sm btn-light border py-0 px-2" title="Account Statement">
                                            <i class="bi bi-file-earmark-spreadsheet text-info"></i>
                                        </a>
                                        <a href="{{ route('admin.finance.accounts.show', $acc->id) }}" class="btn btn-sm btn-light border py-0 px-2" title="View Ledger">
                                            <i class="bi bi-receipt"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12 text-center text-muted py-4">
                            No accounts found. Please add an account.
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history text-primary me-2"></i>Recent Financial Vouchers & Transactions</h6>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.finance.payment-in.index') }}" class="btn btn-sm btn-outline-success">All Payment In</a>
                <a href="{{ route('admin.finance.payment-out.index') }}" class="btn btn-sm btn-outline-danger">All Payment Out</a>
                <a href="{{ route('admin.finance.transfers.index') }}" class="btn btn-sm btn-outline-info">All Transfers</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Voucher #</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Party / Description</th>
                            <th>Account</th>
                            <th>Payment Method</th>
                            <th class="text-end">Amount (Rs.)</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $tx)
                        <tr>
                            <td>
                                <a href="{{ route('admin.finance.voucher', $tx->id) }}" class="fw-bold text-decoration-none">
                                    {{ $tx->voucher_number }}
                                </a>
                            </td>
                            <td>{{ $tx->payment_date->format('d M, Y') }}</td>
                            <td>
                                @if($tx->type === 'payment_in')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                        <i class="bi bi-arrow-down-left me-1"></i> Payment In
                                    </span>
                                @elseif($tx->type === 'payment_out')
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                        <i class="bi bi-arrow-up-right me-1"></i> Payment Out
                                    </span>
                                @else
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
                                        <i class="bi bi-arrow-left-right me-1"></i> Transfer
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($tx->customer)
                                    <span class="fw-semibold">{{ $tx->customer->name }}</span>
                                    <small class="text-muted d-block">Customer Recovery</small>
                                @elseif($tx->supplier)
                                    <span class="fw-semibold">{{ $tx->supplier->name }}</span>
                                    <small class="text-muted d-block">Supplier Payment</small>
                                @elseif($tx->type === 'transfer')
                                    <span class="fw-semibold">{{ $tx->account->name ?? 'From' }} &rarr; {{ $tx->toAccount->name ?? 'To' }}</span>
                                    <small class="text-muted d-block">Fund Transfer</small>
                                @else
                                    <span class="fw-semibold">{{ ucfirst(str_replace('_', ' ', $tx->category)) }}</span>
                                    @if($tx->notes)<small class="text-muted d-block">{{ Str::limit($tx->notes, 30) }}</small>@endif
                                @endif
                            </td>
                            <td>{{ $tx->account->name ?? '-' }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $tx->payment_method }}</span>
                                @if($tx->reference_number)
                                    <small class="text-muted d-block font-monospace">Ref: {{ $tx->reference_number }}</small>
                                @endif
                            </td>
                            <td class="text-end fw-bold {{ $tx->type === 'payment_in' ? 'text-success' : ($tx->type === 'payment_out' ? 'text-danger' : 'text-primary') }}">
                                {{ $tx->type === 'payment_in' ? '+' : ($tx->type === 'payment_out' ? '-' : '') }}
                                Rs. {{ number_format($tx->amount, 2) }}
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.finance.voucher', $tx->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2" title="Print Voucher">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No financial transactions recorded yet. Click <strong>+ Payment In</strong> or <strong>+ Payment Out</strong> above to record your first transaction.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
