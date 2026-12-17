@extends('admin.layouts.app')

@section('title', 'GRN ' . $goodsReceipt->grn_number)

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-box-arrow-in-down me-2 text-success"></i>GRN {{ $goodsReceipt->grn_number }}</h4>
            <small class="text-muted">Purchase {{ $goodsReceipt->purchase->purchase_number ?? '' }} • {{ $goodsReceipt->receipt_date ? $goodsReceipt->receipt_date->format('d M Y') : '' }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.grn.print', $goodsReceipt) }}" data-print-inline="true" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i> Print GRN</a>
            <a href="{{ route('admin.purchases.show', $goodsReceipt->purchase) }}" class="btn btn-primary btn-sm">Purchase</a>
            <a href="{{ route('admin.grn.index') }}" class="btn btn-light border btn-sm">Back</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><strong>Supplier:</strong> {{ $goodsReceipt->purchase->supplier->name ?? '-' }}</div>
                <div class="col-md-4"><strong>Warehouse:</strong> {{ $goodsReceipt->purchase->warehouse->name ?? 'Default' }}</div>
                <div class="col-md-4"><strong>Bilty:</strong> {{ $goodsReceipt->bilty->bilty_number ?? '—' }}</div>
            </div>
            @if($goodsReceipt->remarks)
                <div class="mt-2 small text-muted">Remarks: {{ $goodsReceipt->remarks }}</div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th class="ps-3">Product</th><th class="text-center">Ordered</th><th class="text-center">Previously Received</th>
                        <th class="text-center">Received</th><th class="text-center">Damaged</th><th class="text-center">Short</th><th class="pe-3">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($goodsReceipt->items as $line)
                    <tr>
                        <td class="ps-3">
                            <div class="fw-semibold">{{ $line->product->name ?? 'Deleted' }}</div>
                            @if($line->variant)<span class="badge bg-primary bg-opacity-10 text-primary border">{{ $line->variant->name }}</span>@endif
                        </td>
                        <td class="text-center">{{ fmt_qty($line->ordered_quantity) }} <small class="text-muted">{{ $line->unit }}</small></td>
                        <td class="text-center text-muted">{{ fmt_qty($line->previously_received_quantity) }}</td>
                        <td class="text-center fw-bold text-success">{{ fmt_qty($line->received_quantity) }}</td>
                        <td class="text-center text-warning">{{ fmt_qty($line->damaged_quantity) }}</td>
                        <td class="text-center text-danger">{{ fmt_qty($line->short_quantity) }}</td>
                        <td class="pe-3 small">{{ $line->remarks ?: '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td class="ps-3" colspan="3" class="text-end">Totals</td>
                        <td class="text-center">{{ fmt_qty($goodsReceipt->total_received) }}</td>
                        <td class="text-center">{{ fmt_qty($goodsReceipt->total_damaged) }}</td>
                        <td class="text-center">{{ fmt_qty($goodsReceipt->total_short) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
