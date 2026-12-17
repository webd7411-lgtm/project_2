@extends('admin.layouts.app')

@section('title', 'Purchase Transit & Bilty Reports')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-truck me-2 text-primary"></i>Purchase Transit & Bilty Reports</h4>
            <small class="text-muted">In-transit stock, pending receiving, bilty register, transport expenses</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.bilties.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-truck me-1"></i> Bilty Register</a>
            <a href="{{ route('admin.grn.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i> GRN History</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">From (Purchase Date)</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Supplier</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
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
                    <label class="form-label small fw-bold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['awaiting_dispatch' => 'Awaiting Dispatch', 'in_transit' => 'In Transit', 'partially_received' => 'Partially Received', 'received' => 'Fully Received'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i></button>
                    @if(request()->hasAny(['from', 'to', 'supplier_id', 'transport_company', 'status']))
                        <a href="{{ route('admin.reports.purchase-transit') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2"><div class="text-muted small">In Transit</div><div class="fs-5 fw-bold text-primary">{{ $summary['in_transit'] }}</div></div></div></div>
        <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2"><div class="text-muted small">Awaiting Dispatch</div><div class="fs-5 fw-bold text-secondary">{{ $summary['awaiting'] }}</div></div></div></div>
        <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2"><div class="text-muted small">Partially Received</div><div class="fs-5 fw-bold text-warning">{{ $summary['partial'] }}</div></div></div></div>
        <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2"><div class="text-muted small">Fully Received</div><div class="fs-5 fw-bold text-success">{{ $summary['received'] }}</div></div></div></div>
        <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2"><div class="text-muted small">Pending Qty</div><div class="fs-5 fw-bold text-danger">{{ number_format($summary['pending_qty'], 2) }}</div></div></div></div>
        <div class="col-6 col-md-3 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-2"><div class="text-muted small">Transport Cost</div><div class="fs-5 fw-bold">Rs. {{ number_format($summary['transport_total'], 0) }}</div></div></div></div>
    </div>

    <ul class="nav nav-tabs mb-0" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview" type="button">Purchases / In-Transit</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-bilty" type="button">Bilty Register</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-transport" type="button">Transport Companies</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-supplier" type="button">Supplier Pending</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-history" type="button">Receiving History</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-damaged" type="button">Damaged / Short</button></li>
    </ul>

    <div class="tab-content card border-0 shadow-sm border-top-0">
        <div class="card-body">

            <div class="tab-pane fade show active" id="tab-overview">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-muted">
                                <th>Purchase</th><th>Supplier</th><th>Date</th><th class="text-end">Ordered</th>
                                <th class="text-end">Dispatched</th><th class="text-end">Received</th><th class="text-end">In Transit</th>
                                <th class="text-end">Damaged</th><th class="text-end">Short</th><th class="text-center">Status</th><th class="text-end">Bilty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                @php $p = $row['purchase']; $t = $row['totals']; @endphp
                                <tr>
                                    <td><a href="{{ route('admin.purchases.show', $p) }}" class="font-monospace fw-semibold">{{ $p->purchase_number }}</a></td>
                                    <td>{{ $p->supplier->name ?? '-' }}</td>
                                    <td class="small">{{ \Carbon\Carbon::parse($p->purchase_date)->format('d M Y') }}</td>
                                    <td class="text-end">{{ fmt_qty($t['ordered']) }}</td>
                                    <td class="text-end">{{ fmt_qty($t['dispatched']) }}</td>
                                    <td class="text-end text-success">{{ fmt_qty($t['received']) }}</td>
                                    <td class="text-end text-primary fw-semibold">{{ fmt_qty($t['in_transit']) }}</td>
                                    <td class="text-end text-warning">{{ fmt_qty($t['damaged']) }}</td>
                                    <td class="text-end text-danger">{{ fmt_qty($t['short']) }}</td>
                                    <td class="text-center"><span class="badge bg-{{ $p->status_color }}">{{ $p->status_label }}</span></td>
                                    <td class="text-end small">{{ $p->bilties->pluck('bilty_number')->implode(', ') ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center py-4 text-muted">Koi purchase nahi mili.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-bilty">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr class="small text-uppercase text-muted"><th>Bilty</th><th>Transport</th><th>Route</th><th>Dispatch</th><th>Purchases</th><th class="text-end">Total Charges</th></tr></thead>
                        <tbody>
                            @forelse($bilties as $bilty)
                            <tr>
                                <td><a href="{{ route('admin.bilties.show', $bilty) }}" class="font-monospace fw-semibold">{{ $bilty->bilty_number }}</a></td>
                                <td>{{ $bilty->transport_company ?: '-' }}<div class="small text-muted">{{ $bilty->vehicle_number }}</div></td>
                                <td class="small">{{ $bilty->origin_city ?: '—' }} → {{ $bilty->destination_city ?: '—' }}</td>
                                <td class="small">{{ $bilty->dispatch_date ? $bilty->dispatch_date->format('d M Y') : '-' }}</td>
                                <td class="small">{{ $bilty->purchases->pluck('purchase_number')->implode(', ') }}</td>
                                <td class="text-end fw-semibold">Rs. {{ number_format($bilty->total_charges, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Koi bilty nahi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-transport">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr class="small text-uppercase text-muted"><th>Transport Company</th><th class="text-end">Bilties</th><th class="text-end">Transport</th><th class="text-end">Bilty Charges</th><th class="text-end">Other</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            @forelse($transportByCompany as $company => $data)
                            <tr>
                                <td class="fw-semibold">{{ $company }}</td>
                                <td class="text-end">{{ $data['bilty_count'] }}</td>
                                <td class="text-end">Rs. {{ number_format($data['transport'], 2) }}</td>
                                <td class="text-end">Rs. {{ number_format($data['bilty'], 2) }}</td>
                                <td class="text-end">Rs. {{ number_format($data['other'], 2) }}</td>
                                <td class="text-end fw-bold">Rs. {{ number_format($data['total'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Koi transport data nahi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-supplier">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr class="small text-uppercase text-muted"><th>Supplier</th><th class="text-end">Open Purchases</th><th class="text-end">Pending Qty</th><th class="text-end">In-Transit Qty</th></tr></thead>
                        <tbody>
                            @forelse($pendingBySupplier as $supplier => $data)
                            <tr>
                                <td class="fw-semibold">{{ $supplier }}</td>
                                <td class="text-end">{{ $data['purchases'] }}</td>
                                <td class="text-end text-danger">{{ fmt_qty($data['pending']) }}</td>
                                <td class="text-end text-primary">{{ fmt_qty($data['in_transit']) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">Kisi supplier ka pending goods nahi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-history">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr class="small text-uppercase text-muted"><th>GRN</th><th>Date</th><th>Purchase</th><th>Supplier</th><th>Bilty</th><th class="text-end">Received</th><th class="text-end">Damaged</th><th class="text-end">Short</th></tr></thead>
                        <tbody>
                            @forelse($receipts as $receipt)
                            <tr>
                                <td><a href="{{ route('admin.grn.show', $receipt) }}" class="font-monospace">{{ $receipt->grn_number }}</a></td>
                                <td class="small">{{ $receipt->receipt_date ? $receipt->receipt_date->format('d M Y') : '-' }}</td>
                                <td class="small">{{ $receipt->purchase->purchase_number ?? '-' }}</td>
                                <td class="small">{{ $receipt->purchase->supplier->name ?? '-' }}</td>
                                <td class="small">{{ $receipt->bilty->bilty_number ?? '—' }}</td>
                                <td class="text-end text-success">{{ fmt_qty($receipt->total_received) }}</td>
                                <td class="text-end text-warning">{{ fmt_qty($receipt->total_damaged) }}</td>
                                <td class="text-end text-danger">{{ fmt_qty($receipt->total_short) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">Koi receiving history nahi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-damaged">
                <div class="row">
                    <div class="col-lg-6">
                        <h6 class="fw-bold">Damaged Goods</h6>
                        <table class="table table-sm table-hover">
                            <thead class="table-light"><tr class="small text-muted"><th>Date</th><th>Product</th><th>Volume</th><th class="text-end">Damaged</th></tr></thead>
                            <tbody>
                                @forelse($damagedLines as $line)
                                <tr>
                                    <td class="small">{{ $line->receipt->receipt_date ? $line->receipt->receipt_date->format('d M Y') : '-' }}</td>
                                    <td class="small">{{ $line->product->name ?? '-' }}</td>
                                    <td class="small">{{ $line->variant->name ?? '—' }}</td>
                                    <td class="text-end text-warning fw-semibold">{{ fmt_qty($line->damaged_quantity) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Koi damaged goods nahi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="fw-bold">Short Goods</h6>
                        <table class="table table-sm table-hover">
                            <thead class="table-light"><tr class="small text-muted"><th>Date</th><th>Product</th><th>Volume</th><th class="text-end">Short</th></tr></thead>
                            <tbody>
                                @forelse($shortLines as $line)
                                <tr>
                                    <td class="small">{{ $line->receipt->receipt_date ? $line->receipt->receipt_date->format('d M Y') : '-' }}</td>
                                    <td class="small">{{ $line->product->name ?? '-' }}</td>
                                    <td class="small">{{ $line->variant->name ?? '—' }}</td>
                                    <td class="text-end text-danger fw-semibold">{{ fmt_qty($line->short_quantity) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Koi short goods nahi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
