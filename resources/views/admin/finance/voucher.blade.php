<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voucher #{{ $transaction->voucher_number }}</title>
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
            max-width: 720px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            padding: 8px 14px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }
        body.thermal-mode .no-print-bar,
        body.thermal-mode #print-area {
            max-width: 340px;
        }
        body.thermal-mode #print-area {
            padding: 16px 14px;
        }
        .btn-group-mode {
            display: inline-flex;
            gap: 5px;
        }
        .vch-btn {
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
        .vch-btn:hover { background: #f8fafc; }
        .vch-btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #ffffff;
        }
        .vch-btn-primary:hover { background: #4338ca; }
        .vch-btn-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        #print-area {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            padding: 26px 28px;
            border-radius: 12px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.1);
            border: 1px solid #e2e8f0;
        }

        .shop-header {
            text-align: center;
            padding-bottom: 12px;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 12px;
        }
        .shop-logo {
            max-height: 52px;
            max-width: 150px;
            object-fit: contain;
            margin-bottom: 6px;
        }
        .shop-name {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
            text-transform: uppercase;
        }
        .shop-tagline {
            margin: 2px 0;
            font-size: 11px;
            color: #64748b;
            font-style: italic;
        }
        .shop-contact {
            margin: 2px 0;
            font-size: 11px;
            color: #334155;
        }

        .voucher-badge {
            display: inline-block;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            padding: 4px 12px;
            border-radius: 999px;
            margin-top: 8px;
            text-transform: uppercase;
        }
        .badge-in { background: #059669; }
        .badge-out { background: #dc2626; }
        .badge-exp { background: #d97706; }
        .badge-trf { background: #4f46e5; }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 12px;
            font-size: 11.5px;
            padding: 8px 0 10px;
            border-bottom: 1px dashed #cbd5e1;
            margin-bottom: 12px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        .meta-item.right { text-align: right; }
        .meta-label {
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            font-weight: 600;
        }
        .meta-value {
            font-weight: 700;
            color: #0f172a;
        }

        .party-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .party-name {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 2px;
        }
        .party-sub {
            font-size: 11px;
            color: #475569;
        }
        .balance-box {
            text-align: right;
        }
        .balance-amt {
            font-size: 15px;
            font-weight: 800;
            color: #dc2626;
            font-variant-numeric: tabular-nums;
        }

        table.vch-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-variant-numeric: tabular-nums;
        }
        table.vch-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        table.vch-table td {
            padding: 10px;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            vertical-align: middle;
        }
        table.vch-table th.num,
        table.vch-table td.num {
            text-align: right;
            white-space: nowrap;
        }
        .amt-big {
            font-size: 16px;
            font-weight: 800;
        }
        .amt-in { color: #059669; }
        .amt-out { color: #dc2626; }

        .notes-box {
            background: #fffbeb;
            border: 1px dashed #fcd34d;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 11.5px;
            margin-bottom: 16px;
        }

        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 34px;
            padding-top: 8px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #64748b;
            padding-top: 5px;
            font-size: 10.5px;
            font-weight: 600;
            color: #475569;
        }

        .vch-footer {
            text-align: center;
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            font-size: 10px;
            color: #64748b;
        }

        @page {
            margin: 6mm;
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
            .voucher-badge,
            table.vch-table th,
            .party-box {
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

        $typeTitle = match($transaction->type) {
            'payment_in' => 'Payment In Receipt (Wasooli)',
            'payment_out' => 'Payment Out Voucher (Adaigi)',
            'expense' => 'Expense Payment Slip',
            default => 'Fund Transfer Slip',
        };
        $badgeClass = match($transaction->type) {
            'payment_in' => 'badge-in',
            'payment_out' => 'badge-out',
            'expense' => 'badge-exp',
            default => 'badge-trf',
        };
        $backUrl = match($transaction->type) {
            'payment_in' => route('admin.finance.payment-in.index'),
            'payment_out' => route('admin.finance.payment-out.index'),
            default => route('admin.finance.transfers.index'),
        };
    @endphp

    <div class="no-print-bar">
        <div class="btn-group-mode">
            <button type="button" class="vch-btn vch-btn-active" id="btnA4" onclick="setVoucherMode('a4')">A4 Slip</button>
            <button type="button" class="vch-btn" id="btnThermal" onclick="setVoucherMode('thermal')">80mm</button>
        </div>
        <div class="btn-group-mode">
            <button type="button" class="vch-btn vch-btn-primary" onclick="window.print()">Print Voucher</button>
            <a href="{{ $backUrl }}" class="vch-btn">Back</a>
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
            <div><span class="voucher-badge {{ $badgeClass }}">{{ $typeTitle }}</span></div>
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <span class="meta-label">Voucher #</span>
                <span class="meta-value">{{ $transaction->voucher_number }}</span>
            </div>
            <div class="meta-item right">
                <span class="meta-label">Date</span>
                <span class="meta-value">{{ $transaction->payment_date->format('d M, Y') }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Recorded By</span>
                <span class="meta-value">{{ $transaction->user->name ?? 'Admin' }}</span>
            </div>
            <div class="meta-item right">
                <span class="meta-label">Payment Method</span>
                <span class="meta-value">{{ $transaction->payment_method ?: 'Cash' }}</span>
            </div>
        </div>

        <div class="party-box">
            @if($transaction->customer)
                <div>
                    <span class="meta-label">Received From Customer</span>
                    <div class="party-name">{{ $transaction->customer->name }}</div>
                    @if($transaction->customer->phone)
                        <div class="party-sub">Tel: {{ $transaction->customer->phone }}</div>
                    @endif
                    @if($transaction->customer->address)
                        <div class="party-sub">{{ $transaction->customer->address }}</div>
                    @endif
                </div>
                <div class="balance-box">
                    <span class="meta-label">Remaining Balance</span>
                    <div class="balance-amt">Rs. {{ number_format($transaction->customer->balance, 2) }}</div>
                </div>
            @elseif($transaction->supplier)
                <div>
                    <span class="meta-label">Paid To Supplier / Vendor</span>
                    <div class="party-name">{{ $transaction->supplier->name }}</div>
                    @if($transaction->supplier->phone)
                        <div class="party-sub">Tel: {{ $transaction->supplier->phone }}</div>
                    @endif
                    @if($transaction->supplier->address)
                        <div class="party-sub">{{ $transaction->supplier->address }}</div>
                    @endif
                </div>
                <div class="balance-box">
                    <span class="meta-label">Remaining Payable</span>
                    <div class="balance-amt">Rs. {{ number_format($transaction->supplier->balance, 2) }}</div>
                </div>
            @elseif($transaction->type === 'transfer')
                <div>
                    <span class="meta-label">Transfer From</span>
                    <div class="party-name">{{ $transaction->account->name ?? '-' }}</div>
                </div>
                <div class="balance-box">
                    <span class="meta-label">Transfer To</span>
                    <div class="party-name" style="color: #059669;">{{ $transaction->toAccount->name ?? '-' }}</div>
                </div>
            @else
                <div>
                    <span class="meta-label">Category / Expense Head</span>
                    <div class="party-name">{{ ucfirst(str_replace('_', ' ', $transaction->category ?: 'Expense')) }}</div>
                </div>
            @endif
        </div>

        <table class="vch-table">
            <thead>
                <tr>
                    <th>Account Channel</th>
                    <th>Reference / Cheque #</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>{{ $transaction->account->name ?? 'Cash Account' }}</strong></td>
                    <td>{{ $transaction->reference_number ?: '-' }}</td>
                    <td class="num amt-big {{ $transaction->type === 'payment_in' ? 'amt-in' : 'amt-out' }}">
                        Rs. {{ number_format($transaction->amount, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        @if($transaction->notes)
            <div class="notes-box">
                <strong>Remarks / Note:</strong> {{ $transaction->notes }}
            </div>
        @endif

        <div class="sig-grid">
            <div class="sig-line">Receiver / Party Signature</div>
            <div class="sig-line">Authorized Signature &amp; Stamp</div>
        </div>

        <div class="vch-footer">
            Official computer-generated voucher from {{ $shopName }} • Printed: {{ now()->format('d M Y, h:i A') }}
        </div>
    </div>

    <script>
        function setVoucherMode(mode) {
            const btnA = document.getElementById('btnA4');
            const btnT = document.getElementById('btnThermal');
            if (mode === 'thermal') {
                document.body.classList.add('thermal-mode');
                btnT.classList.add('vch-btn-active');
                btnA.classList.remove('vch-btn-active');
            } else {
                document.body.classList.remove('thermal-mode');
                btnA.classList.add('vch-btn-active');
                btnT.classList.remove('vch-btn-active');
            }
        }
    </script>
</body>
</html>
