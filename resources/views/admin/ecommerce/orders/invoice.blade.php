@php
    $symbol = \App\Models\Setting::getValue('currency_symbol', 'Rs.');
    $shopName = \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace');
    $shopPhone = \App\Models\Setting::getValue('shop_phone', '');
    $shopEmail = \App\Models\Setting::getValue('shop_email', '');
    $shopAddress = \App\Models\Setting::getValue('shop_address', '');
    $logo = \App\Models\Setting::getValue('shop_logo');
    $logoUrl = $logo && file_exists(public_path('storage/' . $logo)) ? asset('storage/' . $logo) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #1f2937; margin: 0; padding: 30px; background: #f3f4f6; font-size: 13px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 42px; box-shadow: 0 10px 40px rgba(0,0,0,.08); }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; border-bottom: 2px solid #111827; padding-bottom: 22px; }
        .brand h1 { margin: 0; font-size: 26px; letter-spacing: .04em; }
        .brand p { margin: 4px 0 0; color: #6b7280; font-size: 12px; line-height: 1.5; }
        .brand img { max-height: 54px; margin-bottom: 8px; }
        .doc { text-align: right; }
        .doc h2 { margin: 0; font-size: 22px; letter-spacing: .14em; text-transform: uppercase; }
        .doc p { margin: 3px 0; color: #6b7280; font-size: 12px; }
        .meta { display: flex; justify-content: space-between; gap: 24px; margin: 26px 0; }
        .meta h4 { font-size: 10px; letter-spacing: .14em; text-transform: uppercase; color: #9ca3af; margin: 0 0 6px; }
        .meta p { margin: 0; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: #111827; color: #fff; font-size: 10px; letter-spacing: .1em; text-transform: uppercase; padding: 10px 12px; text-align: left; }
        thead th.num { text-align: right; }
        tbody td { padding: 11px 12px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        tbody td.num { text-align: right; white-space: nowrap; }
        .totals { margin-left: auto; width: 300px; margin-top: 18px; }
        .totals div { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #f1f5f9; }
        .totals .grand { border-top: 2px solid #111827; border-bottom: none; font-size: 16px; font-weight: 700; padding-top: 12px; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 30px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; background: #e5e7eb; }
        .badge.paid { background: #d1fae5; color: #065f46; }
        .badge.due { background: #fef3c7; color: #92400e; }
        .footer { margin-top: 40px; border-top: 1px solid #e5e7eb; padding-top: 16px; color: #6b7280; font-size: 11px; display: flex; justify-content: space-between; gap: 20px; }
        .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 8px; }
        .toolbar button, .toolbar a { border: 1px solid #111827; background: #111827; color: #fff; padding: 8px 16px; border-radius: 4px; font-size: 12px; cursor: pointer; text-decoration: none; }
        .toolbar a.secondary { background: #fff; color: #111827; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="secondary"><i class="bi bi-arrow-left"></i> Back to order</a>
        <button type="button" onclick="window.print()"><i class="bi bi-printer"></i> Print invoice</button>
    </div>

    <div class="sheet">
        <div class="head">
            <div class="brand">
                @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $shopName }}">@endif
                <h1>{{ $shopName }}</h1>
                <p>
                    @if($shopAddress){{ $shopAddress }}<br>@endif
                    @if($shopPhone){{ $shopPhone }}@endif
                    @if($shopEmail) · {{ $shopEmail }}@endif
                </p>
            </div>
            <div class="doc">
                <h2>Invoice</h2>
                <p><strong>{{ $order->order_number }}</strong></p>
                <p>{{ $order->created_at->format('d M Y, h:i A') }}</p>
                <p>
                    <span class="badge {{ $order->payment_status === 'paid' ? 'paid' : 'due' }}">{{ $order->payment_status_label }}</span>
                </p>
            </div>
        </div>

        <div class="meta">
            <div>
                <h4>Deliver to</h4>
                <p>
                    <strong>{{ $order->customer_name }}</strong><br>
                    {{ $order->phone }}<br>
                    @if($order->email){{ $order->email }}<br>@endif
                    {{ $order->address }}<br>
                    {{ $order->city }}
                </p>
            </div>
            <div>
                <h4>Order details</h4>
                <p>
                    Status: <strong>{{ $order->status_label }}</strong><br>
                    Payment: {{ $order->payment_method }}<br>
                    @if($order->coupon_code)Coupon: {{ $order->coupon_code }}<br>@endif
                    Channel: Website
                </p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Type</th>
                    <th class="num">Unit price</th>
                    <th class="num">Qty</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            <div style="color:#6b7280;font-size:11px;">
                                @if($item->variant_name){{ $item->variant_name }} · @endif
                                @if($item->sku)SKU {{ $item->sku }}@endif
                            </div>
                        </td>
                        <td>{{ ucfirst($item->item_type) }}</td>
                        <td class="num">{{ $symbol }} {{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="num">{{ (float) $item->unit_quantity }} {{ $item->unit }}</td>
                        <td class="num">{{ $symbol }} {{ number_format((float) $item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span>{{ $symbol }} {{ number_format((float) $order->subtotal, 2) }}</span></div>
            @if((float) $order->discount > 0)
                <div><span>Discount</span><span>−{{ $symbol }} {{ number_format((float) $order->discount, 2) }}</span></div>
            @endif
            <div><span>Shipping</span><span>{{ (float) $order->shipping > 0 ? $symbol . ' ' . number_format((float) $order->shipping, 2) : 'Free' }}</span></div>
            <div class="grand"><span>Total</span><span>{{ $symbol }} {{ number_format((float) $order->total, 2) }}</span></div>
        </div>

        @if($order->notes)
            <p style="margin-top:24px;color:#6b7280;font-size:12px;"><strong>Order notes:</strong> {{ $order->notes }}</p>
        @endif

        <div class="footer">
            <span>Thank you for shopping with {{ $shopName }}.</span>
            <span>Website order · {{ $order->order_number }}</span>
        </div>
    </div>
</body>
</html>
