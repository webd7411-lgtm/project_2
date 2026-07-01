<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice - {{ $sale->invoice_number }}</title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 15px; }
        .header h3 { margin: 0; font-size: 18px; }
        .header p { margin: 2px 0; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px; text-align: left; border-bottom: 1px dashed #ccc; }
        th { border-bottom: 2px solid #000; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .total-row td { border-top: 2px solid #000; font-weight: bold; }
        .footer { text-align: center; margin-top: 20px; font-size: 10px; }
        @media print { body { padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div id="print-area">
        <div class="header">
            <h3>{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
            <p>{{ \App\Models\Setting::getValue('shop_address', '') }}</p>
            <p>Tel: {{ \App\Models\Setting::getValue('shop_phone', '') }}</p>
            <hr>
            <p><strong>INVOICE</strong></p>
            <p>#{{ $sale->invoice_number }}</p>
            <p>Date: {{ $sale->sale_date }}</p>
            <p>Customer: {{ $sale->customer->name ?? 'Walk-in' }}</p>
            <hr>
        </div>
        <table>
            <thead><tr><th>Item</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead>
            <tbody>
                @foreach($sale->items as $item)
                <tr>
                    <td>{{ $item->product->name ?? 'N/A' }}</td>
                    <td class="text-end">${{ number_format($item->price, 2) }}</td>
                    <td class="text-end">{{ $item->quantity }}</td>
                    <td class="text-end">${{ number_format($item->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="total-row"><td colspan="3" class="text-end">Subtotal:</td><td class="text-end">${{ number_format($sale->subtotal, 2) }}</td></tr>
                @if($sale->discount > 0)<tr><td colspan="3" class="text-end">Discount:</td><td class="text-end">-${{ number_format($sale->discount, 2) }}</td></tr>@endif
                @if($sale->tax > 0)<tr><td colspan="3" class="text-end">Tax:</td><td class="text-end">${{ number_format($sale->tax, 2) }}</td></tr>@endif
                <tr class="total-row"><td colspan="3" class="text-end">TOTAL:</td><td class="text-end">${{ number_format($sale->total, 2) }}</td></tr>
                <tr><td colspan="3" class="text-end">Paid:</td><td class="text-end">${{ number_format($sale->paid_amount, 2) }}</td></tr>
                <tr><td colspan="3" class="text-end">Due:</td><td class="text-end">${{ number_format($sale->total - $sale->paid_amount, 2) }}</td></tr>
            </tfoot>
        </table>
        <div class="footer">
            <p>{{ \App\Models\Setting::getValue('receipt_footer', 'Thank you for your business!') }}</p>
        </div>
    </div>
    <div class="no-print text-center mt-3">
        <button onclick="window.print()" class="btn btn-primary">Print</button>
        <button onclick="window.close()" class="btn btn-secondary">Close</button>
    </div>
    <script>window.print();</script>
</body>
</html>
