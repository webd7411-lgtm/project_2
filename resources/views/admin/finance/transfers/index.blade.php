@extends('admin.layouts.app')

@section('title', 'Fund Transfers')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-arrow-left-right text-info me-2"></i>Fund Transfers</h4>
            <p class="text-muted small mb-0">Track internal fund transfers between cash counters and bank accounts</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.finance.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Finance Dashboard
            </a>
            <a href="{{ route('admin.finance.transfers.create') }}" class="btn btn-info text-white btn-sm">
                <i class="bi bi-plus-lg"></i> + New Transfer
            </a>
        </div>
    </div>

    <!-- Transfers Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Voucher #</th>
                            <th>Date</th>
                            <th>From Account (Debit)</th>
                            <th>To Account (Credit)</th>
                            <th class="text-end">Amount</th>
                            <th>Remarks</th>
                            <th>Transferred By</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $t)
                        <tr>
                            <td>
                                <a href="{{ route('admin.finance.voucher', $t->id) }}" class="fw-bold text-info text-decoration-none">
                                    {{ $t->voucher_number }}
                                </a>
                            </td>
                            <td>{{ $t->payment_date->format('d M, Y') }}</td>
                            <td>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                    {{ $t->account->name ?? 'Deleted Account' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                    {{ $t->toAccount->name ?? 'Deleted Account' }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-primary fs-6">
                                Rs. {{ number_format($t->amount, 2) }}
                            </td>
                            <td>
                                <small class="text-muted">{{ $t->notes ?: '-' }}</small>
                            </td>
                            <td>
                                <small class="text-muted">{{ $t->user->name ?? 'Admin' }}</small>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.finance.voucher', $t->id) }}" class="btn btn-outline-primary" title="Print Transfer Slip">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <form action="{{ route('admin.finance.transaction.destroy', $t->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel and reverse this fund transfer?');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Reverse Transfer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                No fund transfers recorded yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($transfers->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $transfers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
