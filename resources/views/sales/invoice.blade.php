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
            @php 
                $shopLogo = \App\Models\Setting::getValue('shop_logo'); 
                $hasLogo = $shopLogo && file_exists(public_path('storage/' . $shopLogo));
            @endphp
            @if($hasLogo)
                <div style="margin-bottom: 6px;">
                    <img src="{{ asset('storage/' . $shopLogo) }}" alt="Logo" style="max-height: 55px; max-width: 150px; object-fit: contain;">
                </div>
            @endif
            @php $receiptHeader = \App\Models\Setting::getValue('receipt_header'); @endphp
            @if($receiptHeader)
                <p style="font-size: 10px; font-weight: bold; margin-bottom: 2px;">{{ $receiptHeader }}</p>
            @endif
            <h3 style="margin: 0; font-size: 18px; font-weight: bold;">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
            @php $shopTagline = \App\Models\Setting::getValue('shop_tagline'); @endphp
            @if($shopTagline)
                <p style="font-size: 10px; font-style: italic; margin: 2px 0;">{{ $shopTagline }}</p>
            @endif
            <p style="margin: 2px 0;">{{ \App\Models\Setting::getValue('shop_address', '') }}</p>
            <p style="margin: 2px 0;">
                Tel: {{ \App\Models\Setting::getValue('shop_phone', '') }}
                @if(\App\Models\Setting::getValue('shop_phone_alt'))
                    | Mob: {{ \App\Models\Setting::getValue('shop_phone_alt') }}
                @endif
            </p>
            @if(\App\Models\Setting::getValue('shop_ntn'))
                <p style="margin: 2px 0; font-size: 10px;">NTN / Tax ID: {{ \App\Models\Setting::getValue('shop_ntn') }}</p>
            @endif
            <hr>
            @if($sale->is_cancelled)
                <div style="border: 2px dashed #dc3545; color: #dc3545; font-weight: bold; font-size: 13px; padding: 4px; margin: 4px 0; text-align: center; text-transform: uppercase;">
                    *** CANCELLED / VOIDED ***
                    <div style="font-size: 9px; font-weight: normal; color: #555; margin-top: 2px;">Reason: {{ $sale->cancellation_reason }}</div>
                </div>
            @else
                <p><strong>INVOICE</strong></p>
            @endif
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
                    <td>
                        {{ $item->product->name ?? 'N/A' }}
                        @if(!empty($item->unit) && !empty($item->base_quantity) && $item->base_quantity != $item->unit_quantity)
                            <div style="font-size: 10px; color: #555;">({{ $item->base_quantity + 0 }} {{ $item->product->unit ?? 'pc' }})</div>
                        @endif
                    </td>
                    <td class="text-end">{{ number_format($item->price, 2) }}</td>
                    <td class="text-end">{{ ($item->unit_quantity ?? $item->quantity) + 0 }} {{ $item->unit ?? ($item->product->unit ?? 'pc') }}</td>
                    <td class="text-end">{{ number_format($item->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="total-row"><td colspan="3" class="text-end">Subtotal:</td><td class="text-end">{{ number_format($sale->subtotal, 2) }}</td></tr>
                @if($sale->discount > 0)<tr><td colspan="3" class="text-end">Discount:</td><td class="text-end">-{{ number_format($sale->discount, 2) }}</td></tr>@endif
                @if($sale->tax > 0)<tr><td colspan="3" class="text-end">Tax:</td><td class="text-end">{{ number_format($sale->tax, 2) }}</td></tr>@endif
                <tr class="total-row"><td colspan="3" class="text-end">TOTAL:</td><td class="text-end">{{ number_format($sale->total, 2) }}</td></tr>
                <tr><td colspan="3" class="text-end">Paid:</td><td class="text-end">{{ number_format($sale->paid_amount, 2) }}</td></tr>
                <tr><td colspan="3" class="text-end">Due:</td><td class="text-end">{{ number_format($sale->total - $sale->paid_amount, 2) }}</td></tr>
            </tfoot>
        </table>
        <div class="footer">
            <p style="margin: 2px 0; font-weight: bold;">{{ \App\Models\Setting::getValue('receipt_footer', 'Thank you for your business!') }}</p>
            @php $invoicePolicy = \App\Models\Setting::getValue('invoice_policy'); @endphp
            @if($invoicePolicy)
                <div style="font-size: 9px; color: #444; margin-top: 6px; border-top: 1px dotted #ccc; padding-top: 4px; text-align: left;">
                    {!! nl2br(e($invoicePolicy)) !!}
                </div>
            @endif
        </div>
    </div>
    <div class="no-print text-center mt-3">
        <button onclick="window.print()" class="btn btn-primary">Print</button>
        <button onclick="window.close()" class="btn btn-secondary">Close</button>
    </div>
    <script>window.print();</script>
</body>
</html>
