<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bilty {{ $bilty->bilty_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 13px; padding: 20px; }
        .head-line { border-bottom: 2px solid #0d6efd; padding-bottom: 8px; margin-bottom: 14px; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
@php $shopName = \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace'); @endphp
<div class="container">
    <div class="d-flex justify-content-between align-items-center head-line">
        <div>
            <h4 class="mb-0 fw-bold">{{ $shopName }}</h4>
            <small class="text-muted">Goods Transport Bilty / Dispatch Note</small>
        </div>
        <div class="text-end">
            <div class="fw-bold">BILTY #{{ $bilty->bilty_number }}</div>
            <small>{{ $bilty->bilty_date ? $bilty->bilty_date->format('d M Y') : '' }}</small>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <table class="table table-sm table-borderless mb-0">
                <tr><th>Transport Company</th><td>{{ $bilty->transport_company ?: '-' }}</td></tr>
                <tr><th>Vehicle Number</th><td>{{ $bilty->vehicle_number ?: '-' }}</td></tr>
                <tr><th>Driver</th><td>{{ $bilty->driver_name ?: '-' }}</td></tr>
            </table>
        </div>
        <div class="col-6">
            <table class="table table-sm table-borderless mb-0">
                <tr><th>Origin</th><td>{{ $bilty->origin_city ?: '-' }}</td></tr>
                <tr><th>Destination</th><td>{{ $bilty->destination_city ?: '-' }}</td></tr>
                <tr><th>Dispatch Date</th><td>{{ $bilty->dispatch_date ? $bilty->dispatch_date->format('d M Y') : '-' }}</td></tr>
                <tr><th>Expected Arrival</th><td>{{ $bilty->expected_arrival_date ? $bilty->expected_arrival_date->format('d M Y') : '-' }}</td></tr>
            </table>
        </div>
    </div>

    <table class="table table-bordered table-sm">
        <thead class="table-light">
            <tr><th>Purchase #</th><th>Supplier</th><th>Invoice</th><th class="text-end">Ordered</th><th class="text-end">Received</th><th class="text-end">Pending</th></tr>
        </thead>
        <tbody>
            @foreach($bilty->purchases as $purchase)
            <tr>
                <td>{{ $purchase->purchase_number }}</td>
                <td>{{ $purchase->supplier->name ?? '-' }}</td>
                <td>{{ $purchase->supplier_invoice_no ?: '-' }}</td>
                <td class="text-end">{{ fmt_qty($purchase->ordered_quantity) }}</td>
                <td class="text-end">{{ fmt_qty($purchase->received_quantity) }}</td>
                <td class="text-end">{{ fmt_qty($purchase->pending_quantity) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="row">
        <div class="col-7">
            <strong>Remarks:</strong> {{ $bilty->remarks ?: '-' }}
        </div>
        <div class="col-5">
            <table class="table table-sm">
                <tr><th>Transport Charges</th><td class="text-end">Rs. {{ number_format($bilty->transport_charges, 2) }}</td></tr>
                <tr><th>Bilty Charges</th><td class="text-end">Rs. {{ number_format($bilty->bilty_charges, 2) }}</td></tr>
                <tr><th>Other Expenses</th><td class="text-end">Rs. {{ number_format($bilty->other_charges, 2) }}</td></tr>
                <tr class="table-light"><th>Total</th><td class="text-end fw-bold">Rs. {{ number_format($bilty->total_charges, 2) }}</td></tr>
            </table>
        </div>
    </div>

    <div class="row mt-5 pt-4">
        <div class="col-6 text-center border-top pt-2">Prepared By</div>
        <div class="col-6 text-center border-top pt-2">Transport / Receiver Signature</div>
    </div>

    <div class="text-center mt-3 no-print">
        <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
    </div>
    <script>if (window.self === window.top && !new URLSearchParams(window.location.search).has('iframe_print')) { window.addEventListener('load', function () { window.print(); }); }</script>
</div>
</body>
</html>
