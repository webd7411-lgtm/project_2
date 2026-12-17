<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GRN {{ $goodsReceipt->grn_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 13px; padding: 20px; }
        .head-line { border-bottom: 2px solid #198754; padding-bottom: 8px; margin-bottom: 14px; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
@php $shopName = \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace'); @endphp
<div class="container">
    <div class="d-flex justify-content-between align-items-center head-line">
        <div>
            <h4 class="mb-0 fw-bold">{{ $shopName }}</h4>
            <small class="text-muted">Goods Receiving Note (GRN)</small>
        </div>
        <div class="text-end">
            <div class="fw-bold">{{ $goodsReceipt->grn_number }}</div>
            <small>{{ $goodsReceipt->receipt_date ? $goodsReceipt->receipt_date->format('d M Y') : '' }}</small>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <table class="table table-sm table-borderless mb-0">
                <tr><th>Supplier</th><td>{{ $goodsReceipt->purchase->supplier->name ?? '-' }}</td></tr>
                <tr><th>Purchase #</th><td>{{ $goodsReceipt->purchase->purchase_number ?? '-' }}</td></tr>
                <tr><th>Supplier Invoice</th><td>{{ $goodsReceipt->purchase->supplier_invoice_no ?: '-' }}</td></tr>
            </table>
        </div>
        <div class="col-6">
            <table class="table table-sm table-borderless mb-0">
                <tr><th>Bilty</th><td>{{ $goodsReceipt->bilty->bilty_number ?? '—' }}</td></tr>
                <tr><th>Transport</th><td>{{ $goodsReceipt->bilty->transport_company ?? '—' }}</td></tr>
                <tr><th>Warehouse</th><td>{{ $goodsReceipt->purchase->warehouse->name ?? 'Default' }}</td></tr>
            </table>
        </div>
    </div>

    <table class="table table-bordered table-sm">
        <thead class="table-light">
            <tr>
                <th>#</th><th>Product</th><th>Volume</th><th class="text-end">Ordered</th>
                <th class="text-end">Received</th><th class="text-end">Damaged</th><th class="text-end">Short</th><th>Unit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($goodsReceipt->items as $i => $line)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $line->product->name ?? 'Deleted' }}</td>
                <td>{{ $line->variant->name ?? '-' }}</td>
                <td class="text-end">{{ fmt_qty($line->ordered_quantity) }}</td>
                <td class="text-end">{{ fmt_qty($line->received_quantity) }}</td>
                <td class="text-end">{{ fmt_qty($line->damaged_quantity) }}</td>
                <td class="text-end">{{ fmt_qty($line->short_quantity) }}</td>
                <td>{{ $line->unit }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="table-light fw-bold">
            <tr>
                <td colspan="4" class="text-end">Totals</td>
                <td class="text-end">{{ fmt_qty($goodsReceipt->total_received) }}</td>
                <td class="text-end">{{ fmt_qty($goodsReceipt->total_damaged) }}</td>
                <td class="text-end">{{ fmt_qty($goodsReceipt->total_short) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    @if($goodsReceipt->remarks)
        <p><strong>Remarks:</strong> {{ $goodsReceipt->remarks }}</p>
    @endif

    <div class="row mt-5 pt-4">
        <div class="col-4 text-center border-top pt-2">Received By</div>
        <div class="col-4 text-center border-top pt-2">Checked By</div>
        <div class="col-4 text-center border-top pt-2">Authorized Signature</div>
    </div>

    <div class="text-center mt-3 no-print">
        <button class="btn btn-success btn-sm" onclick="window.print()">Print</button>
    </div>
    <script>if (window.self === window.top && !new URLSearchParams(window.location.search).has('iframe_print')) { window.addEventListener('load', function () { window.print(); }); }</script>
</div>
</body>
</html>
