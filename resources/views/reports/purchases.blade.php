@extends('admin.layouts.app')

@section('title', 'Purchase Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-cart-check-fill text-primary me-2"></i>Purchases Report</h4>
            <p class="text-muted small mb-0">Detailed analysis of vendor purchases, payments, outstanding payables and inventory intake</p>
        </div>
        <div class="d-flex gap-2 no-print">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-left"></i> Dashboard
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer"></i> Print Report
            </button>
            <a href="{{ route('admin.purchases.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> + New Purchase
            </a>
        </div>
    </div>

    <!-- 4 Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-primary me-3">
                        <i class="bi bi-cart-plus-fill"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Purchases</div>
                        <div class="stat-number fs-4 text-primary">Rs. {{ number_format($totalPurchases, 2) }}</div>
                        <small class="text-muted">{{ count($purchases) }} Total Invoices</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-success me-3">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Paid</div>
                        <div class="stat-number fs-4 text-success">Rs. {{ number_format($totalPaid, 2) }}</div>
                        <small class="text-muted">Cleared to suppliers</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-danger me-3">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <div>
                        <div class="stat-label">Outstanding Due</div>
                        <div class="stat-number fs-4 text-danger">Rs. {{ number_format($totalDue, 2) }}</div>
                        <small class="text-muted">Payable balance</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-soft-warning me-3">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div>
                        <div class="stat-label">Units Purchased</div>
                        <div class="stat-number fs-4 text-dark">{{ number_format($totalItemsCount, 2) }}</div>
                        <small class="text-muted">Total inventory units</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-3 no-print">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.reports.purchases') }}" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Supplier</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->name }} (Balance: Rs. {{ number_format((float) ($s->balance ?? 0), 0) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>
                                {{ $w->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">Payment Status</label>
                    <select name="payment_status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="Paid" {{ request('payment_status') == 'Paid' ? 'selected' : '' }}>Paid</option>
                        <option value="Partial" {{ request('payment_status') == 'Partial' ? 'selected' : '' }}>Partial</option>
                        <option value="Due" {{ request('payment_status') == 'Due' ? 'selected' : '' }}>Due (Unpaid)</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">From Date</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label small text-muted mb-1">To Date</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                </div>

                <div class="col-md-1 col-sm-12 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100" title="Apply Filter"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('admin.reports.purchases') }}" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Purchases Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-table me-2 text-primary"></i>Purchases Records</h6>
            <span class="badge bg-light text-dark border">{{ count($purchases) }} Invoices</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Purchase #</th>
                            <th>Date</th>
                            <th>Supplier</th>
                            <th>Warehouse</th>
                            <th>Items / Qty</th>
                            <th class="text-end">Total Cost</th>
                            <th class="text-end text-success">Paid</th>
                            <th class="text-end text-danger">Due</th>
                            <th class="text-center">Status</th>
                            <th class="text-center no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                        @php
                            $pTotal = (float) ($p->total_cost ?? 0);
                            $pPaid = (float) ($p->paid_amount ?? 0);
                            $pDue = max(0, $pTotal - $pPaid);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <span class="fw-bold text-dark font-monospace">{{ $p->purchase_number ?? ('#' . $p->id) }}</span>
                            </td>
                            <td>{{ $p->purchase_date ? \Carbon\Carbon::parse($p->purchase_date)->format('d M, Y') : '-' }}</td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $p->supplier->name ?? 'Deleted Supplier' }}</span>
                                @if($p->supplier && $p->supplier->phone)
                                    <small class="text-muted d-block">{{ $p->supplier->phone }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $p->warehouse->name ?? 'Default' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-dark border">{{ $p->items ? $p->items->count() : 0 }} items ({{ $p->items ? $p->items->sum('quantity') : 0 }} units)</span>
                            </td>
                            <td class="text-end fw-bold">
                                Rs. {{ number_format($pTotal, 2) }}
                            </td>
                            <td class="text-end fw-semibold text-success">
                                Rs. {{ number_format($pPaid, 2) }}
                            </td>
                            <td class="text-end fw-semibold text-danger">
                                Rs. {{ number_format($pDue, 2) }}
                            </td>
                            <td class="text-center">
                                @if($p->payment_status === 'Paid' || $pDue <= 0)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Paid</span>
                                @elseif($p->payment_status === 'Partial' || $pPaid > 0)
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">Partial</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">Due</span>
                                @endif
                            </td>
                            <td class="text-center no-print">
                                <a href="{{ route('admin.purchases.show', $p->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2" title="View Purchase Invoice">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-5">
                                No purchases found for the selected criteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="6" class="text-end">Grand Total:</td>
                            <td class="text-end text-primary">Rs. {{ number_format($totalPurchases, 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($totalPaid, 2) }}</td>
                            <td class="text-end text-danger">Rs. {{ number_format($totalDue, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
