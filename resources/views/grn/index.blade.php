@extends('admin.layouts.app')

@section('title', 'Goods Receiving History')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-box-arrow-in-down me-2 text-success"></i>Goods Receiving History</h4>
            <small class="text-muted">GRN entries (partial receiving included)</small>
        </div>
        <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-cart-plus me-1"></i> Purchases</a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="GRN number, purchase number, supplier invoice...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i> Filter</button>
                    @if(request()->hasAny(['q', 'from', 'to']))
                        <a href="{{ route('admin.grn.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="text-uppercase small fw-bold text-muted">
                        <th class="ps-3">GRN #</th><th>Date</th><th>Purchase</th><th>Supplier</th><th>Bilty</th>
                        <th class="text-end">Received</th><th class="text-end">Damaged</th><th class="text-end">Short</th><th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $receipt)
                    <tr>
                        <td class="ps-3"><a href="{{ route('admin.grn.show', $receipt) }}" class="fw-bold font-monospace">{{ $receipt->grn_number }}</a></td>
                        <td class="small">{{ $receipt->receipt_date ? $receipt->receipt_date->format('d M Y') : '-' }}</td>
                        <td><a href="{{ route('admin.purchases.show', $receipt->purchase) }}" class="font-monospace">{{ $receipt->purchase->purchase_number ?? '-' }}</a></td>
                        <td>{{ $receipt->purchase->supplier->name ?? '-' }}</td>
                        <td class="small">{{ $receipt->bilty->bilty_number ?? '-' }}</td>
                        <td class="text-end text-success fw-semibold">{{ fmt_qty($receipt->total_received) }}</td>
                        <td class="text-end text-warning">{{ fmt_qty($receipt->total_damaged) }}</td>
                        <td class="text-end text-danger">{{ fmt_qty($receipt->total_short) }}</td>
                        <td class="text-end pe-3">
                            <a href="{{ route('admin.grn.show', $receipt) }}" class="btn btn-sm btn-info text-white"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('admin.grn.print', $receipt) }}" data-print-inline="true" class="btn btn-sm btn-outline-secondary" title="Print"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Koi receiving entry nahi mili.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())
            <div class="card-footer bg-white">{{ $receipts->links() }}</div>
        @endif
    </div>
</div>
@endsection
