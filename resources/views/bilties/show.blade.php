@extends('admin.layouts.app')

@section('title', 'Bilty ' . $bilty->bilty_number)

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-truck me-2 text-primary"></i>Bilty {{ $bilty->bilty_number }}</h4>
            <span class="badge bg-{{ $bilty->status_color }} mt-1">{{ $bilty->status_label }}</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.bilties.print', $bilty) }}" data-print-inline="true" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i> Print</a>
            @if(auth()->user()->hasPermission('purchases.edit'))
            <a href="{{ route('admin.bilties.edit', $bilty) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endif
            <a href="{{ route('admin.bilties.index') }}" class="btn btn-light btn-sm border">Back</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light fw-bold">Transport Details</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><th class="text-muted">Transport Company</th><td>{{ $bilty->transport_company ?: '-' }}</td></tr>
                        <tr><th class="text-muted">Bilty Number</th><td class="font-monospace">{{ $bilty->bilty_number }}</td></tr>
                        <tr><th class="text-muted">Bilty Date</th><td>{{ $bilty->bilty_date ? $bilty->bilty_date->format('d M Y') : '-' }}</td></tr>
                        <tr><th class="text-muted">Dispatch Date</th><td>{{ $bilty->dispatch_date ? $bilty->dispatch_date->format('d M Y') : '-' }}</td></tr>
                        <tr><th class="text-muted">Route</th><td>{{ $bilty->origin_city ?: '—' }} → {{ $bilty->destination_city ?: '—' }}</td></tr>
                        <tr><th class="text-muted">Expected Arrival</th><td>{{ $bilty->expected_arrival_date ? $bilty->expected_arrival_date->format('d M Y') : '-' }}</td></tr>
                        <tr><th class="text-muted">Driver</th><td>{{ $bilty->driver_name ?: '-' }}</td></tr>
                        <tr><th class="text-muted">Vehicle</th><td>{{ $bilty->vehicle_number ?: '-' }}</td></tr>
                        <tr><th class="text-muted">Transport Charges</th><td>Rs. {{ number_format($bilty->transport_charges, 2) }}</td></tr>
                        <tr><th class="text-muted">Bilty Charges</th><td>Rs. {{ number_format($bilty->bilty_charges, 2) }}</td></tr>
                        <tr><th class="text-muted">Other Expenses</th><td>Rs. {{ number_format($bilty->other_charges, 2) }}</td></tr>
                        <tr class="table-light"><th>Total Transport Cost</th><td class="fw-bold">Rs. {{ number_format($bilty->total_charges, 2) }}</td></tr>
                        @if($bilty->attachment_path)
                        <tr><th class="text-muted">Document</th><td><a href="{{ asset('storage/' . $bilty->attachment_path) }}" target="_blank"><i class="bi bi-paperclip"></i> View attachment</a></td></tr>
                        @endif
                        <tr><th class="text-muted">Remarks</th><td>{{ $bilty->remarks ?: '-' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light fw-bold">Linked Purchases ({{ $bilty->purchases->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-muted">
                                <th class="ps-3">Purchase</th><th>Supplier</th><th class="text-end">Ordered</th><th class="text-end">Received</th><th class="text-end pe-3">Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bilty->purchases as $purchase)
                            <tr>
                                <td class="ps-3"><a href="{{ route('admin.purchases.show', $purchase) }}" class="font-monospace fw-semibold">{{ $purchase->purchase_number }}</a></td>
                                <td>{{ $purchase->supplier->name ?? '-' }}</td>
                                <td class="text-end">{{ fmt_qty($purchase->ordered_quantity) }}</td>
                                <td class="text-end text-success">{{ fmt_qty($purchase->received_quantity) }}</td>
                                <td class="text-end pe-3 text-danger fw-semibold">{{ fmt_qty($purchase->pending_quantity) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-3">
                <div class="card-header bg-light fw-bold">Receiving Entries</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr class="small text-uppercase text-muted"><th class="ps-3">GRN</th><th>Date</th><th class="text-end">Received</th><th class="text-end">Damaged</th><th class="text-end pe-3">Short</th></tr></thead>
                        <tbody>
                            @forelse($bilty->receipts as $receipt)
                            <tr>
                                <td class="ps-3"><a href="{{ route('admin.grn.show', $receipt) }}" class="font-monospace">{{ $receipt->grn_number }}</a></td>
                                <td>{{ $receipt->receipt_date ? $receipt->receipt_date->format('d M Y') : '-' }}</td>
                                <td class="text-end text-success">{{ fmt_qty($receipt->total_received) }}</td>
                                <td class="text-end text-warning">{{ fmt_qty($receipt->total_damaged) }}</td>
                                <td class="text-end pe-3 text-danger">{{ fmt_qty($receipt->total_short) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Abhi koi receiving nahi hui.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
