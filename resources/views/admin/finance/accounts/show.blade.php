@extends('admin.layouts.app')

@section('title', 'Account Ledger - ' . $account->name)

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-receipt text-primary me-2"></i>Account Ledger Statement</h4>
            <p class="text-muted small mb-0">{{ $account->name }} &bull; {{ $account->bank_name ?: 'Cash Account' }} @if($account->account_number) (A/C: {{ $account->account_number }}) @endif</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> All Accounts
            </a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="bi bi-printer"></i> Print Statement
            </button>
        </div>
    </div>

    <!-- Account Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 bg-light">
                <small class="text-muted text-uppercase fw-semibold">Opening Balance</small>
                <h5 class="fw-bold text-dark mt-1 mb-0">Rs. {{ number_format($account->opening_balance, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 bg-light">
                <small class="text-muted text-uppercase fw-semibold">Total Deposits / Inflow (+)</small>
                <h5 class="fw-bold text-success mt-1 mb-0">+ Rs. {{ number_format($totalIn, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 bg-light">
                <small class="text-muted text-uppercase fw-semibold">Total Payments / Outflow (-)</small>
                <h5 class="fw-bold text-danger mt-1 mb-0">- Rs. {{ number_format($totalOut, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 bg-light">
                <small class="text-muted text-uppercase fw-semibold">Current Balance</small>
                <h5 class="fw-bold fs-4 {{ $account->current_balance >= 0 ? 'text-primary' : 'text-danger' }} mt-1 mb-0">
                    Rs. {{ number_format($account->current_balance, 2) }}
                </h5>
            </div>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.finance.accounts.show', $account->id) }}" class="row g-2 align-items-center">
                <div class="col-auto">
                    <span class="small fw-semibold text-muted">Statement Period:</span>
                </div>
                <div class="col-auto">
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}" placeholder="From">
                </div>
                <div class="col-auto">
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}" placeholder="To">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route('admin.finance.accounts.show', $account->id) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Detailed Ledger Table -->
    <div class="card border-0 shadow-sm" id="ledger_print_area">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-list-check me-2"></i>Transactions History & Running Balance</h6>
            <span class="badge bg-light text-muted border">{{ count($transactions) }} Entries</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 110px;">Date</th>
                            <th style="width: 140px;">Voucher #</th>
                            <th>Description / Party</th>
                            <th style="width: 130px;">Method / Ref</th>
                            <th class="text-end text-success" style="width: 140px;">Credit / In (+)</th>
                            <th class="text-end text-danger" style="width: 140px;">Debit / Out (-)</th>
                            <th class="text-end" style="width: 150px;">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Opening balance row -->
                        <tr class="table-secondary">
                            <td>-</td>
                            <td><span class="badge bg-secondary">OPENING</span></td>
                            <td colspan="4" class="fw-semibold">Account Starting / Opening Balance</td>
                            <td class="text-end fw-bold">Rs. {{ number_format($account->opening_balance, 2) }}</td>
                        </tr>

                        @php 
                            $runningBalance = $account->opening_balance; 
                        @endphp

                        @forelse($transactions as $t)
                        @php
                            $isCredit = ($t->type === 'payment_in' || ($t->type === 'transfer' && $t->to_account_id == $account->id));
                            if ($isCredit) {
                                $runningBalance += $t->amount;
                            } else {
                                $runningBalance -= $t->amount;
                            }
                        @endphp
                        <tr>
                            <td>{{ $t->payment_date->format('d M, Y') }}</td>
                            <td>
                                <a href="{{ route('admin.finance.voucher', $t->id) }}" class="fw-bold text-decoration-none">
                                    {{ $t->voucher_number }}
                                </a>
                            </td>
                            <td>
                                @if($t->customer)
                                    <span class="fw-semibold text-dark">{{ $t->customer->name }}</span>
                                    <small class="text-muted d-block">Customer Recovery</small>
                                @elseif($t->supplier)
                                    <span class="fw-semibold text-dark">{{ $t->supplier->name }}</span>
                                    <small class="text-muted d-block">Supplier Payment</small>
                                @elseif($t->type === 'transfer')
                                    @if($t->account_id == $account->id)
                                        <span class="fw-semibold text-danger">Transfer to {{ $t->toAccount->name ?? 'Account' }}</span>
                                    @else
                                        <span class="fw-semibold text-success">Transfer from {{ $t->account->name ?? 'Account' }}</span>
                                    @endif
                                @else
                                    <span class="fw-semibold">{{ ucfirst(str_replace('_', ' ', $t->category)) }}</span>
                                @endif
                                @if($t->notes)
                                    <small class="text-muted d-block">{{ $t->notes }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $t->payment_method }}</span>
                                @if($t->reference_number)
                                    <small class="text-muted d-block font-monospace">Ref: {{ $t->reference_number }}</small>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-success">
                                @if($isCredit)
                                    + {{ number_format($t->amount, 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-danger">
                                @if(!$isCredit)
                                    - {{ number_format($t->amount, 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end fw-bold {{ $runningBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                                Rs. {{ number_format($runningBalance, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No transactions recorded for this account yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="4" class="text-end">Final Period Balance:</td>
                            <td class="text-end text-success">+ Rs. {{ number_format($totalIn, 2) }}</td>
                            <td class="text-end text-danger">- Rs. {{ number_format($totalOut, 2) }}</td>
                            <td class="text-end text-primary fs-6">Rs. {{ number_format($account->current_balance, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
