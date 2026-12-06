@extends('admin.layouts.app')

@section('title', 'Bilty / Dispatch Register')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-truck me-2 text-primary"></i>Bilty / Dispatch Register</h4>
            <small class="text-muted">Transport documents aur in-transit shipments</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.reports.purchase-transit') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-graph-up-arrow me-1"></i> Transit Report</a>
            @if(auth()->user()->hasPermission('purchases.create'))
            <a href="{{ route('admin.bilties.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> New Bilty</a>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Bilty no, purchase no, vehicle...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Transport Company</label>
                    <select name="transport_company" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($transportCompanies as $company)
                            <option value="{{ $company }}" {{ request('transport_company') == $company ? 'selected' : '' }}>{{ $company }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Supplier</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['in_transit' => 'In Transit', 'arrived' => 'Arrived', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i></button>
                    @if(request()->hasAny(['q', 'transport_company', 'supplier_id', 'status', 'from', 'to']))
                        <a href="{{ route('admin.bilties.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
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
                        <th class="ps-3">Bilty #</th>
                        <th>Transport</th>
                        <th>Route</th>
                        <th>Dispatch</th>
                        <th>Purchases</th>
                        <th class="text-end">Charges</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bilties as $bilty)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('admin.bilties.show', $bilty) }}" class="fw-bold font-monospace text-decoration-none">{{ $bilty->bilty_number }}</a>
                            <div class="small text-muted">{{ $bilty->bilty_date ? $bilty->bilty_date->format('d M Y') : '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $bilty->transport_company ?: '-' }}</div>
                            <small class="text-muted">{{ $bilty->vehicle_number ?: '' }} {{ $bilty->driver_name ? '• ' . $bilty->driver_name : '' }}</small>
                        </td>
                        <td class="small">
                            {{ $bilty->origin_city ?: '—' }} <i class="bi bi-arrow-right text-muted"></i> {{ $bilty->destination_city ?: '—' }}
                        </td>
                        <td class="small">
                            {{ $bilty->dispatch_date ? $bilty->dispatch_date->format('d M Y') : '-' }}
                            @if($bilty->expected_arrival_date)
                                <div class="text-muted">ETA: {{ $bilty->expected_arrival_date->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="small">
                            @foreach($bilty->purchases as $purchase)
                                <a href="{{ route('admin.purchases.show', $purchase) }}" class="badge bg-light text-dark border text-decoration-none">{{ $purchase->purchase_number }}</a>
                            @endforeach
                            <div class="text-muted">{{ $bilty->purchases->pluck('supplier.name')->filter()->unique()->implode(', ') }}</div>
                        </td>
                        <td class="text-end fw-semibold">Rs. {{ number_format($bilty->total_charges, 2) }}</td>
                        <td class="text-center"><span class="badge bg-{{ $bilty->status_color }}">{{ $bilty->status_label }}</span></td>
                        <td class="text-end pe-3">
                            <a href="{{ route('admin.bilties.show', $bilty) }}" class="btn btn-sm btn-info text-white" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('admin.bilties.print', $bilty) }}" data-print-inline="true" class="btn btn-sm btn-outline-secondary" title="Print"><i class="bi bi-printer"></i></a>
                            @if(auth()->user()->hasPermission('purchases.edit'))
                            <a href="{{ route('admin.bilties.edit', $bilty) }}" class="btn btn-sm btn-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-truck fs-1 d-block mb-2"></i>Koi bilty nahi mili.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bilties->hasPages())
            <div class="card-footer bg-white">{{ $bilties->links() }}</div>
        @endif
    </div>
</div>
@endsection
