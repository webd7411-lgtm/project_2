<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $sale->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
            font-size: 12px;
            line-height: 1.45;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 20px 12px;
        }
        .no-print-bar {
            max-width: 360px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            padding: 8px 12px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }
        .no-print-bar .btn-group-mode {
            display: inline-flex;
            gap: 4px;
        }
        .inv-btn {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            padding: 6px 12px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .inv-btn:hover { background: #f8fafc; }
        .inv-btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #ffffff;
        }
        .inv-btn-primary:hover { background: #4338ca; }
        .inv-btn-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        #print-area {
            max-width: 340px;
            margin: 0 auto;
            background: #ffffff;
            padding: 16px 14px;
            border-radius: 10px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.1);
            border: 1px solid #e2e8f0;
        }
        body.a4-mode .no-print-bar,
        body.a4-mode #print-area {
            max-width: 760px;
        }
        body.a4-mode #print-area {
            padding: 28px 32px;
        }

        .shop-header {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 10px;
        }
        .shop-logo {
            max-height: 52px;
            max-width: 150px;
            object-fit: contain;
            margin-bottom: 6px;
        }
        .receipt-bismillah {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin: 0 0 3px;
        }
        .shop-name {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
            text-transform: uppercase;
        }
        .shop-tagline {
            margin: 2px 0;
            font-size: 10.5px;
            color: #64748b;
            font-style: italic;
        }
        .shop-contact {
            margin: 2px 0;
            font-size: 10.5px;
            color: #334155;
        }

        .invoice-title-pill {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            padding: 3px 10px;
            border-radius: 999px;
            margin: 6px 0;
            text-transform: uppercase;
        }
        .void-banner {
            border: 2px dashed #dc2626;
            color: #dc2626;
            font-weight: 800;
            font-size: 12px;
            padding: 5px;
            margin: 6px 0;
            text-align: center;
            text-transform: uppercase;
            border-radius: 6px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 10px;
            font-size: 11px;
            padding: 8px 0;
            border-bottom: 1px dashed #cbd5e1;
            margin-bottom: 8px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        .meta-item.right {
            text-align: right;
        }
        .meta-label {
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
        }
        .meta-value {
            font-weight: 700;
            color: #0f172a;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            font-variant-numeric: tabular-nums;
        }
        table.items-table thead th {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0f172a;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            padding: 6px 3px;
            text-align: left;
            white-space: nowrap;
        }
        table.items-table thead th.num,
        table.items-table tbody td.num {
            text-align: right;
            white-space: nowrap;
        }
        table.items-table tbody td {
            padding: 6px 3px;
            border-bottom: 1px dashed #e2e8f0;
            vertical-align: top;
            font-size: 11.5px;
        }
        .item-name {
            font-weight: 600;
            color: #0f172a;
        }
        .item-sub {
            font-size: 10px;
            color: #64748b;
            margin-top: 1px;
        }

        .totals-box {
            margin-top: 8px;
            border-top: 1.5px solid #0f172a;
            padding-top: 6px;
            font-variant-numeric: tabular-nums;
        }
        .total-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 2.5px 2px;
            font-size: 11.5px;
        }
        .total-line.grand {
            margin-top: 4px;
            padding: 6px 6px;
            background: #f1f5f9;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            font-size: 13.5px;
            font-weight: 800;
        }
        .total-line.due {
            font-weight: 700;
            color: #0f172a;
        }

        .inv-footer {
            text-align: center;
            margin-top: 12px;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
            font-size: 10.5px;
            color: #334155;
        }
        .inv-policy {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dotted #cbd5e1;
            text-align: left;
            line-height: 1.35;
        }
        .print-stamp {
            margin-top: 6px;
            font-size: 9px;
            color: #94a3b8;
        }

        @page {
            margin: 4mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                color: #000000 !important;
            }
            .no-print-bar {
                display: none !important;
            }
            #print-area {
                max-width: 100% !important;
                width: 100% !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .total-line.grand {
                background: #f3f4f6 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .invoice-title-pill {
                background: #000000 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    @php
        $shopLogo = \App\Models\Setting::getValue('shop_logo');
        $hasLogo = $shopLogo && file_exists(public_path('storage/' . $shopLogo));
        $shopName = \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace');
        $shopTagline = \App\Models\Setting::getValue('shop_tagline');
        $shopAddress = \App\Models\Setting::getValue('shop_address', '');
        $shopPhone = \App\Models\Setting::getValue('shop_phone', '');
        $shopPhoneAlt = \App\Models\Setting::getValue('shop_phone_alt');
        $shopNtn = \App\Models\Setting::getValue('shop_ntn');
        $receiptFooter = \App\Models\Setting::getValue('receipt_footer', 'Thank you for your business!');
        $invoicePolicy = \App\Models\Setting::getValue('invoice_policy');
        $dueAmount = max(0, (float) $sale->total - (float) $sale->paid_amount);
        $saleTime = $sale->created_at ? $sale->created_at->format('h:i A') : '';
        $saleDate = $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('d M Y') : '-';
    @endphp

    <div class="no-print-bar">
        <div class="btn-group-mode">
            <button type="button" class="inv-btn inv-btn-active" id="btnThermal" onclick="setInvoiceMode('thermal')">80mm</button>
            <button type="button" class="inv-btn" id="btnA4" onclick="setInvoiceMode('a4')">A4</button>
        </div>
        <div class="btn-group-mode">
            <button type="button" class="inv-btn inv-btn-primary" onclick="window.print()">Print</button>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.sales.index') }}" class="inv-btn">Back</a>
        </div>
    </div>

    <div id="print-area">
        <div class="shop-header">
            @if($hasLogo)
                <img src="{{ asset('storage/' . $shopLogo) }}" alt="Logo" class="shop-logo"><br>
            @endif
            <h1 class="shop-name">{{ $shopName }}</h1>
            @if($shopTagline)
                <p class="shop-tagline">{{ $shopTagline }}</p>
            @endif
            @if($shopAddress)
                <p class="shop-contact">{{ $shopAddress }}</p>
            @endif
            @if($shopPhone || $shopPhoneAlt)
                <p class="shop-contact">
                    @if($shopPhone) Tel: {{ $shopPhone }} @endif
                    @if($shopPhone && $shopPhoneAlt) | @endif
                    @if($shopPhoneAlt) Mob: {{ $shopPhoneAlt }} @endif
                </p>
            @endif
            @if($shopNtn)
                <p class="shop-contact">NTN / Tax ID: {{ $shopNtn }}</p>
            @endif

            @if($sale->is_cancelled)
                <div class="void-banner">
                    *** CANCELLED / VOIDED ***
                    <div style="font-size: 9.5px; font-weight: 500; color: #475569; margin-top: 2px;">
                        Reason: {{ $sale->cancellation_reason ?: 'N/A' }}
                    </div>
                </div>
            @else
                <div><span class="invoice-title-pill">Sales Invoice</span></div>
            @endif
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <span class="meta-label">Invoice #</span>
                <span class="meta-value">{{ $sale->invoice_number }}</span>
            </div>
            <div class="meta-item right">
                <span class="meta-label">Date & Time</span>
                <span class="meta-value">{{ $saleDate }}{{ $saleTime ? ' • ' . $saleTime : '' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Customer</span>
                <span class="meta-value">{{ $sale->customer->name ?? 'Walk-in Customer' }}</span>
            </div>
            <div class="meta-item right">
                <span class="meta-label">Payment</span>
                <span class="meta-value">{{ $sale->payment_method ?? 'Cash' }} ({{ $sale->payment_status }})</span>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="num">Rate</th>
                    <th class="num">Qty</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                <tr>
                    <td>
                        <div class="item-name">{{ $item->product->name ?? 'N/A' }}</div>
                        @if($item->variant)
                            <div class="item-sub">{{ $item->variant->name }}</div>
                        @endif
                        @if(!empty($item->unit) && !empty($item->base_quantity) && $item->base_quantity != $item->unit_quantity)
                            <div class="item-sub">({{ fmt_qty($item->base_quantity) }} {{ $item->product->unit ?? 'pc' }})</div>
                        @endif
                    </td>
                    <td class="num">{{ number_format($item->price, 2) }}</td>
                    <td class="num">{{ fmt_qty($item->unit_quantity ?? $item->quantity) }}&nbsp;{{ $item->unit ?? ($item->product->unit ?? 'pc') }}</td>
                    <td class="num"><strong>{{ number_format($item->total, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-box">
            <div class="total-line">
                <span>Subtotal ({{ $sale->items->count() }} items)</span>
                <span>Rs. {{ number_format($sale->subtotal, 2) }}</span>
            </div>
            @if($sale->discount > 0)
            <div class="total-line">
                <span>Discount</span>
                <span>- Rs. {{ number_format($sale->discount, 2) }}</span>
            </div>
            @endif
            @if($sale->tax > 0)
            <div class="total-line">
                <span>Tax</span>
                <span>Rs. {{ number_format($sale->tax, 2) }}</span>
            </div>
            @endif
            <div class="total-line grand">
                <span>NET TOTAL</span>
                <span>Rs. {{ number_format($sale->total, 2) }}</span>
            </div>
            <div class="total-line">
                <span>Paid Amount</span>
                <span>Rs. {{ number_format($sale->paid_amount, 2) }}</span>
            </div>
            <div class="total-line due">
                <span>Balance Due</span>
                <span>Rs. {{ number_format($dueAmount, 2) }}</span>
            </div>
        </div>

        <div class="inv-footer">
            <p style="margin: 0; font-weight: 700;">{{ $receiptFooter }}</p>
            @if($invoicePolicy)
                <div class="inv-policy">{!! nl2br(e($invoicePolicy)) !!}</div>
            @endif
            <div class="print-stamp">Printed: {{ now()->format('d M Y, h:i A') }}</div>
        </div>
    </div>

    <script>
        function setInvoiceMode(mode) {
            const btnT = document.getElementById('btnThermal');
            const btnA = document.getElementById('btnA4');
            if (mode === 'a4') {
                document.body.classList.add('a4-mode');
                btnA.classList.add('inv-btn-active');
                btnT.classList.remove('inv-btn-active');
            } else {
                document.body.classList.remove('a4-mode');
                btnT.classList.add('inv-btn-active');
                btnA.classList.remove('inv-btn-active');
            }
        }
        // Only auto-print when opened directly (not inside hidden parent iframe, which calls print() itself)
        if (window.self === window.top && !new URLSearchParams(window.location.search).has('iframe_print')) {
            window.addEventListener('load', function () {
                window.print();
            });
        }
    </script>
</body>
</html>
