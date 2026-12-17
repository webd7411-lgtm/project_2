@extends('admin.layouts.app')

@section('title', 'Executive Dashboard')

@push('styles')
<style>
    .dash-hero {
        background: linear-gradient(135deg, #0e1a2e 0%, #050a13 100%);
        color: #fff;
        border: 1px solid rgba(212, 175, 55, 0.18);
        border-radius: 0.85rem;
        padding: 1rem 1.35rem;
        margin-bottom: 1rem;
        box-shadow: 0 8px 20px -6px rgba(5, 10, 19, 0.4);
    }
    .dash-hero h3 {
        font-size: 1.25rem;
    }
    .dash-hero p {
        font-size: 0.82rem;
    }
    .stat-card-v2 {
        border-radius: 0.75rem;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        border: 1px solid rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .stat-card-v2:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 18px -6px rgba(0, 0, 0, 0.12) !important;
    }
    .stat-card-v2 .card-body {
        padding: 0.8rem 0.95rem !important;
    }
    .stat-card-kpi-label {
        font-size: 0.68rem;
        letter-spacing: 0.05em;
        line-height: 1.2;
        font-weight: 700;
        text-transform: uppercase;
    }
    .stat-card-pill {
        font-size: 0.65rem;
        padding: 2px 8px;
        border-radius: 999px;
        font-weight: 600;
        line-height: 1.35;
    }
    .stat-card-amount-lg {
        font-size: 1.35rem;
        line-height: 1.15;
        letter-spacing: -0.02em;
        margin-bottom: 0;
    }
    .stat-card-sub {
        font-size: 0.74rem;
        line-height: 1.25;
        color: rgba(255, 255, 255, 0.8);
    }
    .stat-card-footer-dark {
        margin-top: 0.55rem;
        padding-top: 0.45rem;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.74rem;
    }
    .card-icon-bubble {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .stat-card-title {
        font-size: 0.69rem;
        letter-spacing: 0.04em;
        line-height: 1.2;
    }
    .stat-card-amount {
        font-size: 1.28rem;
        line-height: 1.15;
        letter-spacing: -0.02em;
        margin-bottom: 0.15rem;
    }
    .stat-card-sub-muted {
        font-size: 0.71rem;
        line-height: 1.2;
        color: #64748b;
    }
    .stat-card-footer-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.74rem;
        color: #64748b;
        margin-top: 0.5rem;
        padding-top: 0.42rem;
        border-top: 1px solid #f1f5f9;
        width: 100%;
    }
    .stat-card-footer-meta .meta-item {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    .stat-card-footer-meta .badge {
        font-size: 0.68rem;
        padding: 3px 7px;
        border-radius: 6px;
        font-weight: 600;
        white-space: nowrap;
    }
    .bg-gradient-due {
        background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
        color: #fff;
        border-color: transparent;
    }
    .bg-gradient-recovery {
        background: linear-gradient(135deg, #10b981 0%, #047857 100%);
        color: #fff;
        border-color: transparent;
    }
    .bg-gradient-payable {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #fff;
        border-color: transparent;
    }
    .bg-gradient-cashflow {
        background: linear-gradient(135deg, #1b3050 0%, #050a13 100%);
        color: #fff;
        border-color: transparent;
    }
    .quick-action-btn {
        border-radius: 0.55rem;
        padding: 0.42rem 0.85rem;
        font-size: 0.82rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: all 0.2s;
    }
    .quick-action-btn:hover {
        transform: translateY(-2px);
    }
    .table-custom th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        font-weight: 700;
        border-bottom: 2px solid #e2e8f0;
        padding: 0.75rem 1rem;
    }
    .table-custom td {
        padding: 0.75rem 1rem;
        vertical-align: middle;
        font-size: 0.875rem;
    }
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-warning { background-color: #fef3c7; color: #d97706; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4f46e5; }
    .badge-soft-info { background-color: #e0f2fe; color: #0284c7; }

    /* Native App Mobile Optimization (< 768px & < 576px) */
    @media (max-width: 767.98px) {
        .dash-hero {
            padding: 1rem 1.15rem;
            border-radius: 0.85rem;
            margin-bottom: 1.25rem;
        }
        .dash-hero h3 {
            font-size: 1.2rem !important;
        }
        .quick-action-btn {
            padding: 0.4rem 0.75rem;
            font-size: 0.8rem;
            border-radius: 0.5rem;
        }
        .card-icon-bubble {
            width: 34px !important;
            height: 34px !important;
            border-radius: 8px !important;
            font-size: 1rem !important;
        }
        .stat-card-title {
            font-size: 0.67rem !important;
            letter-spacing: 0.01em !important;
        }
        .stat-card-amount {
            font-size: clamp(1rem, 3.8vw, 1.25rem) !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            margin-bottom: 0.2rem !important;
        }
        .stat-card-footer-meta {
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 3px !important;
            padding-top: 0.35rem !important;
            margin-top: 0.35rem !important;
            font-size: 0.7rem !important;
        }
        .stat-card-footer-meta .meta-item {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            max-width: 100% !important;
            display: block !important;
            line-height: 1.2 !important;
        }
        .stat-card-footer-meta .badge {
            font-size: 0.65rem !important;
            padding: 2px 5px !important;
            white-space: nowrap !important;
        }
        .mini-stat-card {
            padding: 0.5rem 0.65rem !important;
        }
        .mini-stat-card small {
            font-size: 0.68rem !important;
        }
        .mini-stat-card .fs-6 {
            font-size: 0.95rem !important;
        }
        .mini-stat-card .badge {
            font-size: 0.65rem !important;
            padding: 2px 5px !important;
        }
    }

    /* ---------------------------------------------------------------
       Phase 4 — trend chips, sparklines, chart range switch
       --------------------------------------------------------------- */
    .acp-trend {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 800;
        line-height: 1.6;
        letter-spacing: -0.01em;
    }
    .acp-trend i { font-size: 0.65rem; }
    .acp-trend.up { background: rgba(15, 157, 110, 0.14); color: #0b6b4d; }
    .acp-trend.down { background: rgba(220, 61, 67, 0.14); color: #a4272c; }
    .acp-trend.flat { background: rgba(100, 116, 139, 0.12); color: #475569; }

    .stat-card-v2.text-white .acp-trend,
    .stat-card-v2 .text-white ~ .acp-trend,
    .bg-gradient-recovery .acp-trend,
    .bg-gradient-cashflow .acp-trend,
    .bg-gradient-due .acp-trend,
    .bg-gradient-payable .acp-trend {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    .acp-spark {
        display: block;
        width: 64px;
        height: 22px;
        flex-shrink: 0;
        color: var(--acp-gold-600, #b8912a);
        opacity: 0.92;
    }
    .acp-spark.on-dark { color: var(--acp-gold-300, #ecd27f); }

    .acp-chart-range {
        display: inline-flex;
        gap: 2px;
        padding: 3px;
        border-radius: 9px;
        background: rgba(100, 116, 139, 0.12);
    }
    .acp-range-btn {
        border: 0;
        background: transparent;
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 7px;
        transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .acp-range-btn:hover { color: #0b1526; background: rgba(212, 175, 55, 0.18); }
    .acp-range-btn.is-active {
        background: var(--acp-gold-500, #d4af37);
        color: #0b1526;
        box-shadow: 0 2px 8px -2px rgba(184, 145, 42, 0.6);
    }

    html[data-theme="dark"] .acp-chart-range { background: rgba(255, 255, 255, 0.07); }
    html[data-theme="dark"] .acp-range-btn { color: #93a2b8; }
    html[data-theme="dark"] .acp-range-btn:hover { color: #ecd27f; background: rgba(212, 175, 55, 0.16); }
    html[data-theme="dark"] .acp-trend.up { background: rgba(15, 157, 110, 0.22); color: #7ee2bc; }
    html[data-theme="dark"] .acp-trend.down { background: rgba(220, 61, 67, 0.22); color: #ffb3b6; }
    html[data-theme="dark"] .acp-trend.flat { background: rgba(255, 255, 255, 0.10); color: #c5d1e2; }
    html[data-theme="dark"] .stat-card-footer-meta {
        border-top-color: rgba(255, 255, 255, 0.08);
        color: #93a2b8;
    }
    html[data-theme="dark"] .mini-stat-card {
        background-color: #0f1b2d !important;
        border-color: #22324a !important;
    }
    html[data-theme="dark"] .stat-card-v2 {
        border-color: rgba(255, 255, 255, 0.06);
    }
    html[data-theme="dark"] .stat-card-sub-muted {
        color: #93a2b8;
    }
    html[data-theme="dark"] .stat-card-v2 .stat-card-amount.text-dark { color: #e9eff9 !important; }

    @media (max-width: 575.98px) {
        .acp-spark { width: 48px; height: 18px; }
        .acp-range-btn { padding: 2px 8px; font-size: 0.66rem; }
    }
</style>
@endpush

@section('content')
@php
    // Builds a compact SVG polyline for the 7-day sparklines (no JS, no requests).
    $sparkPath = function (array $values, float $w = 100, float $h = 26) {
        $values = array_values(array_map('floatval', $values));
        $n = count($values);

        if ($n < 2) {
            return '';
        }

        $max = max($values);
        $min = min($values);
        $range = max($max - $min, 1);

        $points = [];
        foreach ($values as $i => $value) {
            $x = ($i / ($n - 1)) * $w;
            $y = $h - 3 - (($value - $min) / $range) * ($h - 6);
            $points[] = round($x, 2) . ',' . round($y, 2);
        }

        return implode(' ', $points);
    };
@endphp
<div class="container-fluid px-3 px-md-4">

    <!-- Top Banner & Quick Shortcuts -->
    <div class="dash-hero">
        <div class="row align-items-center g-3">
            <div class="col-lg-7">
                <span class="badge bg-primary bg-opacity-25 text-white mb-2 px-3 py-1 border border-primary border-opacity-25">
                    <i class="bi bi-shop me-1"></i> {{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }} Management System
                </span>
                <h3 class="fw-bold mb-1 text-white">Welcome back, {{ Auth::user()->name }}!</h3>
                <p class="text-white-50 mb-0">
                    <i class="bi bi-calendar3 me-1"></i> {{ now()->format('l, d F Y') }} 
                    <span class="mx-2">•</span> 
                    Comprehensive Overview of Sales, Recoveries, Dues & Inventory.
                </p>
            </div>
            <div class="col-lg-5 text-lg-end">
                <div class="d-flex flex-wrap gap-1.5 gap-sm-2 justify-content-start justify-content-lg-end">
                    <a href="{{ route('admin.sales.pos') }}" class="btn btn-primary quick-action-btn shadow-sm">
                        <i class="bi bi-cart-plus-fill"></i> New POS Sale
                    </a>
                    <button type="button" class="btn btn-success quick-action-btn shadow-sm" data-bs-toggle="modal" data-bs-target="#receiveRecoveryModal">
                        <i class="bi bi-cash-coin"></i> Receive Recovery
                    </button>
                    <a href="{{ route('admin.purchases.create') }}" class="btn btn-outline-light quick-action-btn">
                        <i class="bi bi-truck"></i> Add Purchase
                    </a>
                    <button type="button" class="btn btn-outline-light quick-action-btn" data-bs-toggle="modal" data-bs-target="#dashboardExpenseModal">
                        <i class="bi bi-wallet2"></i> Add Expense
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 1: RECOVERIES & DUES OVERVIEW -->
    <!-- ============================================================== -->
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h6 class="fw-bold mb-0 text-dark">
            <i class="bi bi-shield-check text-success me-2"></i>Dues & Recoveries Summary
        </h6>
        <span class="text-muted" style="font-size: 0.75rem;">Live Real-time Ledger Data</span>
    </div>

    <div class="row g-2 g-md-3 mb-2 mb-md-3">
        <!-- 1. Customer Outstanding Dues -->
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card-v2 bg-gradient-due shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-white-50 stat-card-kpi-label">Customer Dues</span>
                            <span class="stat-card-pill bg-black bg-opacity-25 text-white">Receivable</span>
                        </div>
                        <div class="fw-bold text-white stat-card-amount-lg">Rs. {{ number_format($totalCustomerDues, 0) }}</div>
                        <p class="mb-0 stat-card-sub mt-1 text-truncate">
                            <i class="bi bi-people-fill me-1"></i><strong>{{ $customersWithDuesCount }}</strong> customers owe payments
                        </p>
                    </div>
                    <div class="stat-card-footer-dark">
                        <span class="text-white-50 text-truncate">Unpaid: Rs. {{ number_format($unpaidSalesDue, 0) }}</span>
                        <a href="#dueCustomersSection" class="text-white text-decoration-none fw-semibold flex-shrink-0">
                            View List <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Customer Recoveries -->
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card-v2 bg-gradient-recovery shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-white-50 stat-card-kpi-label">Customer Recoveries</span>
                            <span class="stat-card-pill bg-black bg-opacity-25 text-white">Collected</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="fw-bold text-white stat-card-amount-lg text-truncate">Rs. {{ number_format($todayRecoveries, 0) }}</div>
                            <svg class="acp-spark on-dark" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                <polyline points="{{ $sparkPath($sparkRecoveries) }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div class="d-flex align-items-center gap-1 mt-1">
                            <span class="acp-trend {{ abs($recoveryChangePct) < 0.1 ? 'flat' : ($recoveryChangePct > 0 ? 'up' : 'down') }}">
                                <i class="bi bi-arrow-{{ $recoveryChangePct > 0 ? 'up-right' : ($recoveryChangePct < 0 ? 'down-right' : 'right') }}"></i>
                                {{ number_format(abs($recoveryChangePct), 1) }}%
                            </span>
                            <span class="stat-card-sub text-truncate">vs yesterday</span>
                        </div>
                    </div>
                    <div class="stat-card-footer-dark">
                        <span class="text-white-50 text-truncate">Month: Rs. {{ number_format($monthlyRecoveries, 0) }}</span>
                        <button type="button" class="btn btn-sm btn-light py-0 px-2 fw-semibold text-success flex-shrink-0" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#receiveRecoveryModal">
                            + Collect
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Supplier Payables -->
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card-v2 bg-gradient-payable shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-white-50 stat-card-kpi-label">Supplier Payables</span>
                            <span class="stat-card-pill bg-black bg-opacity-25 text-white">Payable</span>
                        </div>
                        <div class="fw-bold text-white stat-card-amount-lg">Rs. {{ number_format($totalSupplierDues, 0) }}</div>
                        <p class="mb-0 stat-card-sub mt-1 text-truncate">
                            <i class="bi bi-truck me-1"></i><strong>{{ $suppliersWithDuesCount }}</strong> suppliers to pay
                        </p>
                    </div>
                    <div class="stat-card-footer-dark">
                        <span class="text-white-50 text-truncate">Unpaid: Rs. {{ number_format($unpaidPurchasesDue, 0) }}</span>
                        <a href="{{ route('admin.suppliers.index') }}" class="text-white text-decoration-none fw-semibold flex-shrink-0">
                            Suppliers <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Today Net Cash Flow -->
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card-v2 bg-gradient-cashflow shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-white-50 stat-card-kpi-label">Today Net Cash</span>
                            <span class="stat-card-pill bg-black bg-opacity-25 text-white">Cashflow</span>
                        </div>
                        <div class="fw-bold text-white stat-card-amount-lg">Rs. {{ number_format($todayTotalCashIn, 0) }}</div>
                        <p class="mb-0 stat-card-sub mt-1 text-truncate">
                            <i class="bi bi-wallet-fill me-1"></i>Sales: Rs. {{ number_format($todaySalesPaid, 0) }} + Recv: Rs. {{ number_format($todayRecoveries, 0) }}
                        </p>
                    </div>
                    <div class="stat-card-footer-dark">
                        <span class="text-white-50 text-truncate">Out: Rs. {{ number_format($todayTotalCashOut, 0) }}</span>
                        <span class="badge bg-white text-primary fw-bold flex-shrink-0" style="font-size: 0.68rem;">
                            Net: Rs. {{ number_format($todayNetCashFlow, 0) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 2: CORE BUSINESS METRICS ROW -->
    <!-- ============================================================== -->
    <div class="row g-2 g-md-3 mb-2 mb-md-3">
        <!-- Today's Sales Card -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-v2 shadow-sm bg-white h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="stat-card-title text-muted fw-bold text-uppercase">Today's Sales</span>
                            <div class="card-icon-bubble bg-soft-primary">
                                <i class="bi bi-cart-check-fill text-primary"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="stat-card-amount fw-bold text-dark text-truncate">Rs. {{ number_format($todaySales, 0) }}</div>
                            <svg class="acp-spark" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                <polyline points="{{ $sparkPath($sparkSales) }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div class="d-flex align-items-center gap-1 mt-1">
                            <span class="acp-trend {{ abs($salesChangePct) < 0.1 ? 'flat' : ($salesChangePct > 0 ? 'up' : 'down') }}">
                                <i class="bi bi-arrow-{{ $salesChangePct > 0 ? 'up-right' : ($salesChangePct < 0 ? 'down-right' : 'right') }}"></i>
                                {{ number_format(abs($salesChangePct), 1) }}%
                            </span>
                            <span class="stat-card-sub-muted text-truncate">vs yesterday</span>
                        </div>
                    </div>
                    <div class="stat-card-footer-meta">
                        <span class="meta-item"><i class="bi bi-receipt"></i> {{ $todaySalesCount }} Bills today</span>
                        <span class="badge badge-soft-info">Yest: Rs. {{ number_format($yesterdaySales, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- This Month Sales Card -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-v2 shadow-sm bg-white h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="stat-card-title text-muted fw-bold text-uppercase">Monthly Sales</span>
                            <div class="card-icon-bubble bg-soft-success">
                                <i class="bi bi-graph-up-arrow text-success"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="stat-card-amount fw-bold text-dark text-truncate">Rs. {{ number_format($monthlySales, 0) }}</div>
                            <svg class="acp-spark" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                <polyline points="{{ $sparkPath($sparkSales) }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div class="stat-card-sub-muted mt-1 text-truncate">7-day sales momentum</div>
                    </div>
                    <div class="stat-card-footer-meta">
                        <span class="meta-item"><i class="bi bi-receipt-cutoff"></i> {{ $monthlySalesCount }} Bills this month</span>
                        <span class="badge badge-soft-success">Week: Rs. {{ number_format($weeklySales, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inventory Stock Valuation Card -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-v2 shadow-sm bg-white h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="stat-card-title text-muted fw-bold text-uppercase">Stock Value</span>
                            <div class="card-icon-bubble bg-soft-warning">
                                <i class="bi bi-boxes text-warning"></i>
                            </div>
                        </div>
                        <div class="stat-card-amount fw-bold text-dark text-truncate">Rs. {{ number_format($inventoryCostValue, 0) }}</div>
                        <div class="stat-card-sub-muted mt-1 text-truncate">Current inventory cost basis</div>
                    </div>
                    <div class="stat-card-footer-meta">
                        <span class="meta-item"><i class="bi bi-box-seam"></i> {{ number_format($totalStockQty) }} Items</span>
                        <span class="badge badge-soft-warning">Retail: Rs. {{ number_format($inventoryRetailValue, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Profit & Loss Card -->
        <div class="col-6 col-lg-3">
            <div class="card stat-card-v2 shadow-sm bg-white h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="stat-card-title text-muted fw-bold text-uppercase">Month Profit</span>
                            <div class="card-icon-bubble {{ $monthlyNetProfit >= 0 ? 'bg-soft-success' : 'bg-soft-danger' }}">
                                <i class="bi {{ $monthlyNetProfit >= 0 ? 'bi-cash-coin text-success' : 'bi-dash-circle text-danger' }}"></i>
                            </div>
                        </div>
                        <div class="stat-card-amount fw-bold text-truncate {{ $monthlyNetProfit >= 0 ? 'text-success' : 'text-danger' }}">
                            Rs. {{ number_format($monthlyNetProfit, 0) }}
                        </div>
                        <div class="stat-card-sub-muted mt-1 text-truncate">Net profit after expenses</div>
                    </div>
                    <div class="stat-card-footer-meta">
                        <span class="meta-item">Gross: Rs. {{ number_format($monthlyGrossProfit, 0) }}</span>
                        <span class="badge badge-soft-danger">Exp: Rs. {{ number_format($monthlyExpenses, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mini stats bar -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="p-2 px-2.5 px-sm-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center mini-stat-card">
                <div>
                    <small class="text-muted d-block">Total Products</small>
                    <span class="fw-bold fs-6">{{ $totalProducts }}</span>
                </div>
                <span class="badge {{ $lowStockProducts > 0 ? 'bg-warning text-dark' : 'bg-light text-muted' }}">
                    {{ $lowStockProducts }} Low Stock
                </span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-2 px-2.5 px-sm-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center mini-stat-card">
                <div>
                    <small class="text-muted d-block">Out of Stock</small>
                    <span class="fw-bold fs-6 text-danger">{{ $outOfStockProducts }}</span>
                </div>
                <a href="{{ route('admin.reports.stock') }}" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.75rem;">Fix</a>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-2 px-2.5 px-sm-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center mini-stat-card">
                <div>
                    <small class="text-muted d-block">Month Purchases</small>
                    <span class="fw-bold fs-6 text-dark">Rs. {{ number_format($monthlyPurchases, 0) }}</span>
                </div>
                <span class="badge bg-light text-dark">{{ $totalSuppliers }} Suppliers</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-2 px-2.5 px-sm-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center mini-stat-card">
                <div>
                    <small class="text-muted d-block">Sales Returns</small>
                    <span class="fw-bold fs-6 text-danger">Rs. {{ number_format($totalSalesReturns, 0) }}</span>
                </div>
                <span class="badge bg-light text-muted">Returns</span>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 3: ANALYTICS CHARTS ROW -->
    <!-- ============================================================== -->
    <div class="row g-3 mb-4">
        <!-- 14-Days Sales vs Purchases vs Recoveries Chart -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2.5 py-sm-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-graph-up-arrow text-warning me-2"></i>Performance Trend
                        </h6>
                        <small class="text-muted"><span id="trendRangeLabel">Last 14 days</span> · Daily Sales, Purchases &amp; Recoveries</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="acp-chart-range" role="group" aria-label="Chart range">
                            <button type="button" class="acp-range-btn" data-range="7">7D</button>
                            <button type="button" class="acp-range-btn is-active" data-range="14">14D</button>
                            <button type="button" class="acp-range-btn" data-range="30">30D</button>
                        </div>
                        <div class="d-flex flex-wrap gap-1.5 gap-sm-2">
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                ● Sales
                            </span>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                ● Recoveries
                            </span>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
                                ● Purchases
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="chart-canvas-wrap" style="height: 290px;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Distribution & Payment Methods -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart-fill text-success me-2"></i>Dues vs Recoveries Breakdown
                    </h6>
                    <small class="text-muted">Financial Health Balance</small>
                </div>
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div style="height: 180px; position: relative;">
                        <canvas id="balanceDoughnutChart"></canvas>
                    </div>
                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                            <span class="text-muted"><i class="bi bi-circle-fill text-danger me-1"></i> Customer Dues</span>
                            <span class="fw-bold text-danger">Rs. {{ number_format($totalCustomerDues, 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                            <span class="text-muted"><i class="bi bi-circle-fill text-success me-1"></i> Month Recoveries</span>
                            <span class="fw-bold text-success">Rs. {{ number_format($monthlyRecoveries, 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                            <span class="text-muted"><i class="bi bi-circle-fill text-warning me-1"></i> Supplier Payables</span>
                            <span class="fw-bold text-warning">Rs. {{ number_format($totalSupplierDues, 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted"><i class="bi bi-circle-fill text-info me-1"></i> Month Expenses</span>
                            <span class="fw-bold text-info">Rs. {{ number_format($monthlyExpenses, 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 4: ACTIONABLE TABLES (DUES & RECOVERIES FOCUS) -->
    <!-- ============================================================== -->
    <div class="row g-3 mb-4" id="dueCustomersSection">
        <!-- TOP CUSTOMERS WITH HIGHEST DUES (MUST RECOVER) -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h6 class="fw-bold mb-0 text-danger">
                            <i class="bi bi-exclamation-circle-fill me-2"></i>Top Customers with Highest Dues
                        </h6>
                        <small class="text-muted">Customers who owe payments to your shop</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#receiveRecoveryModal">
                        <i class="bi bi-plus-lg me-1"></i> Quick Recovery
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Phone</th>
                                    <th class="text-end">Balance Due</th>
                                    <th class="text-center">Sales</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topDueCustomers as $customer)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="card-icon-bubble bg-soft-danger" style="width: 32px; height: 32px; font-size: 0.9rem;">
                                                <i class="bi bi-person-fill text-danger"></i>
                                            </div>
                                            <div>
                                                <span class="fw-bold text-dark">
                                                    {{ $customer->name }}
                                                </span>
                                                @if($customer->address)
                                                    <div class="text-muted" style="font-size: 0.75rem;">{{ Str::limit($customer->address, 25) }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($customer->phone)
                                            <a href="tel:{{ $customer->phone }}" class="text-decoration-none text-muted small">
                                                <i class="bi bi-telephone text-primary me-1"></i>{{ $customer->phone }}
                                            </a>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-danger">
                                        Rs. {{ number_format($customer->balance, 2) }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-soft-primary">{{ $customer->sales_count }}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" 
                                                    class="btn btn-outline-success btn-sm quick-pay-btn" 
                                                    data-id="{{ $customer->id }}"
                                                    data-name="{{ $customer->name }}"
                                                    data-balance="{{ $customer->balance }}"
                                                    title="Record Recovery Payment">
                                                <i class="bi bi-cash-coin me-1"></i> Recover
                                            </button>
                                            <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline-secondary btn-sm" title="Ledger">
                                                <i class="bi bi-journal-text"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-emoji-smile fs-3 text-success d-block mb-1"></i>
                                        Great! No outstanding customer dues currently.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-top text-center py-2">
                    <a href="{{ route('admin.customers.index') }}" class="text-decoration-none small text-primary fw-semibold">
                        View All Customers & Ledgers ({{ $totalCustomers }}) <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- RECENT CUSTOMER RECOVERIES (COLLECTIONS LOG) -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h6 class="fw-bold mb-0 text-success">
                            <i class="bi bi-clock-history me-2"></i>Recent Recoveries
                        </h6>
                        <small class="text-muted">Latest customer debt collections</small>
                    </div>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                        Total: Rs. {{ number_format($totalRecoveries, 0) }}
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentRecoveries as $payment)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            {{ $payment->paymentable->name ?? 'Customer' }}
                                        </div>
                                        @if($payment->notes)
                                            <small class="text-muted" style="font-size: 0.72rem;">{{ Str::limit($payment->notes, 20) }}</small>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-success">
                                        +Rs. {{ number_format($payment->amount, 2) }}
                                    </td>
                                    <td>
                                        <span class="badge badge-soft-info">{{ $payment->payment_method ?? 'Cash' }}</span>
                                    </td>
                                    <td class="text-muted small">
                                        {{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 text-muted d-block mb-1"></i>
                                        No customer recovery payments recorded yet.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-top text-center py-2">
                    <button type="button" class="btn btn-sm btn-link text-decoration-none text-success fw-semibold" data-bs-toggle="modal" data-bs-target="#receiveRecoveryModal">
                        <i class="bi bi-plus-circle me-1"></i> Record New Recovery Payment
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 5: INVENTORY ALERTS & TOP SELLING PRODUCTS -->
    <!-- ============================================================== -->
    <div class="row g-3 mb-4">
        <!-- CRITICAL LOW STOCK & OUT OF STOCK -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h6 class="fw-bold mb-0 text-warning">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Stock Alerts
                        </h6>
                        <small class="text-muted">Items running out of stock or below threshold</small>
                    </div>
                    <span class="badge bg-warning text-dark">{{ $lowStockProducts + $outOfStockProducts }} Items</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th class="text-center">Stock</th>
                                    <th class="text-center">Min Alert</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($alertProducts as $product)
                                <tr>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $product->name }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-soft-primary">{{ $product->category->name ?? 'General' }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($product->quantity <= 0)
                                            <span class="badge bg-danger">Out of Stock (0)</span>
                                        @else
                                            <span class="badge bg-warning text-dark">{{ $product->quantity }} Left</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-muted small">{{ $product->min_stock_alert }}</td>
                                    <td class="text-end small">Rs. {{ number_format($product->selling_price, 2) }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.78rem;">
                                            Restock
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-check-circle fs-3 text-success d-block mb-1"></i>
                                        All inventory stocks are healthy!
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-top text-center py-2">
                    <a href="{{ route('admin.reports.stock') }}" class="text-decoration-none small text-primary fw-semibold">
                        View Complete Inventory Stock Report <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- TOP SELLING PRODUCTS -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-award-fill text-warning me-2"></i>Top Fast-Moving Products
                        </h6>
                        <small class="text-muted">Best sellers based on sales volume</small>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">Top Performance</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th class="text-center">Units Sold</th>
                                    <th class="text-end">Revenue</th>
                                    <th class="text-center">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topSellingProducts as $item)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $item->name }}</td>
                                    <td><span class="badge badge-soft-info">{{ $item->category_name ?? 'General' }}</span></td>
                                    <td class="text-center"><span class="badge badge-soft-success fw-bold">{{ $item->total_sold }} Sold</span></td>
                                    <td class="text-end fw-bold text-dark">Rs. {{ number_format($item->total_revenue, 2) }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $item->stock > 5 ? 'badge-soft-primary' : 'badge-soft-danger' }}">
                                            {{ $item->stock }} left
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No sales item data recorded yet.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-top text-center py-2">
                    <a href="{{ route('admin.reports.sales') }}" class="text-decoration-none small text-primary fw-semibold">
                        View Detailed Sales Analytics <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 6: RECENT OPERATIONS (SALES, PURCHASES, EXPENSES) -->
    <!-- ============================================================== -->
    <div class="row g-3 mb-4">
        <!-- Recent Invoices / Sales -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-receipt-cutoff text-primary me-2"></i>Recent Sales Invoices
                        </h6>
                    </div>
                    <a href="{{ route('admin.sales.index') }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.78rem;">
                        All Sales
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Customer</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center">Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentSales as $sale)
                                <tr>
                                    <td>
                                        <span class="fw-bold text-dark font-monospace">
                                            {{ $sale->invoice_number }}
                                        </span>
                                    </td>
                                    <td>{{ $sale->customer->name ?? 'Walk-in Customer' }}</td>
                                    <td class="text-end fw-bold text-dark">Rs. {{ number_format($sale->total, 2) }}</td>
                                    <td class="text-center">
                                        @if($sale->payment_status == 'Paid')
                                            <span class="badge badge-soft-success">Paid</span>
                                        @elseif($sale->payment_status == 'Partial')
                                            <span class="badge badge-soft-warning">Partial</span>
                                        @else
                                            <span class="badge badge-soft-danger">Due</span>
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d M Y') }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No sales recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Purchases & Expenses Column -->
        <div class="col-lg-6">
            <div class="row g-3">
                <!-- Recent Purchases -->
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="bi bi-truck text-success me-2"></i>Recent Purchases
                            </h6>
                            <a href="{{ route('admin.purchases.index') }}" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.78rem;">
                                All Purchases
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Bill #</th>
                                            <th>Supplier</th>
                                            <th class="text-end">Total Cost</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($recentPurchases as $purchase)
                                        <tr>
                                            <td>
                                                <span class="fw-semibold text-dark font-monospace">
                                                    {{ $purchase->purchase_number }}
                                                </span>
                                            </td>
                                            <td>{{ $purchase->supplier->name ?? 'Supplier' }}</td>
                                            <td class="text-end fw-bold">Rs. {{ number_format($purchase->total_cost, 2) }}</td>
                                            <td class="text-center">
                                                <span class="badge {{ $purchase->payment_status == 'Paid' ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                                    {{ $purchase->payment_status }}
                                                </span>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="4" class="text-center py-3 text-muted">No purchases recorded yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Expenses -->
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="bi bi-wallet2 text-danger me-2"></i>Recent Expenses
                            </h6>
                            <a href="{{ route('admin.expenses.index') }}" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.78rem;">
                                All Expenses
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Category</th>
                                            <th>Description</th>
                                            <th class="text-end">Amount</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($recentExpenses as $expense)
                                        <tr>
                                            <td><span class="badge badge-soft-warning">{{ $expense->category }}</span></td>
                                            <td class="text-muted small">{{ Str::limit($expense->description ?? '-', 25) }}</td>
                                            <td class="text-end fw-bold text-danger">Rs. {{ number_format($expense->amount, 2) }}</td>
                                            <td class="text-muted small">{{ \Carbon\Carbon::parse($expense->expense_date)->format('d M') }}</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="4" class="text-center py-3 text-muted">No expenses recorded.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================== -->
<!-- MODAL: QUICK CUSTOMER RECOVERY PAYMENT -->
<!-- ============================================================== -->
<div class="modal fade" id="receiveRecoveryModal" tabindex="-1" aria-labelledby="receiveRecoveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
            <div class="modal-header bg-success text-white" style="border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                <h5 class="modal-title fw-bold" id="receiveRecoveryModalLabel">
                    <i class="bi bi-cash-coin me-2"></i>Receive Customer Recovery
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="recoveryPaymentForm" action="" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Select Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="recoveryCustomerId" class="form-select form-select-lg" required>
                            <option value="">-- Choose Customer with Due Balance --</option>
                            @foreach($allDueCustomers as $dueCust)
                                <option value="{{ $dueCust->id }}" data-balance="{{ $dueCust->balance }}">
                                    {{ $dueCust->name }} (Due: Rs. {{ number_format($dueCust->balance, 2) }}) {{ $dueCust->phone ? ' - ' . $dueCust->phone : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="p-3 mb-3 bg-light rounded border d-flex justify-content-between align-items-center">
                        <span class="text-muted">Current Outstanding Due:</span>
                        <span class="fs-5 fw-bold text-danger" id="currentDueDisplay">Rs. 0.00</span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Amount Received <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input type="number" step="0.01" name="amount" id="recoveryAmountInput" class="form-control form-control-lg fw-bold text-success" placeholder="0.00" required min="1">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Receiving Account (Khatay)</label>
                            <select name="account_id" class="form-select form-select-lg" required>
                                @foreach(\App\Models\Account::where('is_active', true)->get() as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Recovery Date</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold text-dark">Notes / Reference</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Cleared installment / Partial recovery">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 fw-semibold" id="submitRecoveryBtn" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Save Recovery Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: QUICK ADD EXPENSE -->
<!-- ============================================================== -->
<div class="modal fade" id="dashboardExpenseModal" tabindex="-1" aria-labelledby="dashboardExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                <h5 class="modal-title fw-bold" id="dashboardExpenseModalLabel">
                    <i class="bi bi-wallet2 me-2"></i> Add New Expense (Kharcha)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="dashboardExpenseForm" action="{{ route('admin.expenses.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Expense Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" list="dashboardExpenseCategories" class="form-control" placeholder="Rent, Electricity, Tea..." required autofocus>
                            <datalist id="dashboardExpenseCategories">
                                <option value="Rent">
                                <option value="Electricity Bill">
                                <option value="Staff Salary">
                                <option value="Tea & Refreshment">
                                <option value="Internet Bill">
                                <option value="Transport / Fare">
                                <option value="Shop Maintenance">
                                <option value="Miscellaneous">
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Amount (Rs) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control fw-bold" placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark"><i class="bi bi-bank me-1 text-primary"></i> Payment Account (Khatay) <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select" required>
                                <option value="">-- Select Account --</option>
                                @foreach(\App\Models\Account::where('is_active', true)->get() as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                                @endforeach
                            </select>
                            <div class="form-text mt-1" style="font-size: 11px;">Is account se raqam minus hogi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-semibold text-dark">Description / Tafseel</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Detail regarding this expense..."></textarea>
                    </div>
                    <div id="dashboardExpenseError" class="alert alert-danger py-2 small mt-2 d-none"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold" id="dashboardExpenseSubmit">
                        <i class="bi bi-check2-circle me-1"></i> Save Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // -------------------------------------------------------------
    // 0. QUICK ADD EXPENSE MODAL
    // -------------------------------------------------------------
    const expenseForm = document.getElementById('dashboardExpenseForm');
    if (expenseForm) {
        expenseForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('dashboardExpenseSubmit');
            const errorBox = document.getElementById('dashboardExpenseError');
            if (submitBtn) submitBtn.disabled = true;
            if (errorBox) errorBox.classList.add('d-none');

            try {
                const response = await fetch(expenseForm.action, {
                    method: 'POST',
                    body: new FormData(expenseForm),
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!response.ok && !response.redirected) {
                    let message = 'Expense save nahi ho paya. Dobara try karein.';
                    try {
                        const data = await response.json();
                        if (data.errors) message = Object.values(data.errors)[0][0];
                        else if (data.message) message = data.message;
                    } catch (err) {}
                    if (errorBox) { errorBox.textContent = message; errorBox.classList.remove('d-none'); }
                    return;
                }

                const modalEl = document.getElementById('dashboardExpenseModal');
                const modal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
                if (modal) modal.hide();
                window.location.reload();
            } catch (err) {
                if (errorBox) { errorBox.textContent = 'Network error —dobara try karein.'; errorBox.classList.remove('d-none'); }
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        document.getElementById('dashboardExpenseModal')?.addEventListener('hidden.bs.modal', function () {
            expenseForm.reset();
            const errorBox = document.getElementById('dashboardExpenseError');
            if (errorBox) errorBox.classList.add('d-none');
        });
    }

    // -------------------------------------------------------------
    // 1. CHART: 14-Days Sales vs Purchases vs Recoveries
    // -------------------------------------------------------------
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($chartDates) !!},
                datasets: [
                    {
                        label: 'Sales',
                        data: {!! json_encode($chartSales) !!},
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79, 70, 229, 0.08)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2.5
                    },
                    {
                        label: 'Customer Recoveries',
                        data: {!! json_encode($chartRecoveries) !!},
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderDash: [5, 5],
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2.5
                    },
                    {
                        label: 'Purchases',
                        data: {!! json_encode($chartPurchases) !!},
                        borderColor: '#f59e0b',
                        backgroundColor: 'transparent',
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': Rs. ' + Number(context.raw).toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                if (value >= 1000) {
                                    return 'Rs ' + (value / 1000) + 'k';
                                }
                                return 'Rs ' + value;
                            }
                        }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 2. CHART: Dues vs Recoveries Breakdown Doughnut
    // -------------------------------------------------------------
    const doughnutCtx = document.getElementById('balanceDoughnutChart');
    if (doughnutCtx) {
        new Chart(doughnutCtx, {
            type: 'doughnut',
            data: {
                labels: ['Customer Dues', 'Month Recoveries', 'Supplier Payables', 'Month Expenses'],
                datasets: [{
                    data: [
                        {{ $totalCustomerDues > 0 ? $totalCustomerDues : 1 }},
                        {{ $monthlyRecoveries > 0 ? $monthlyRecoveries : 0 }},
                        {{ $totalSupplierDues > 0 ? $totalSupplierDues : 0 }},
                        {{ $monthlyExpenses > 0 ? $monthlyExpenses : 0 }}
                    ],
                    backgroundColor: [
                        '#ef4444', // Customer Dues (Red)
                        '#10b981', // Month Recoveries (Green)
                        '#f59e0b', // Supplier Payables (Yellow/Orange)
                        '#0ea5e9'  // Expenses (Blue)
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': Rs. ' + Number(context.raw).toLocaleString();
                            }
                        }
                    }
                },
                cutout: '72%'
            }
        });
    }

    // -------------------------------------------------------------
    // 3. QUICK RECOVERY MODAL LOGIC
    // -------------------------------------------------------------
    const modalEl = document.getElementById('receiveRecoveryModal');
    const recoveryForm = document.getElementById('recoveryPaymentForm');
    const customerSelect = document.getElementById('recoveryCustomerId');
    const amountInput = document.getElementById('recoveryAmountInput');
    const dueDisplay = document.getElementById('currentDueDisplay');
    const submitBtn = document.getElementById('submitRecoveryBtn');

    function updateCustomerAction(customerId, balance) {
        if (!customerId) {
            recoveryForm.action = '';
            dueDisplay.textContent = 'Rs. 0.00';
            amountInput.value = '';
            submitBtn.disabled = true;
            return;
        }
        recoveryForm.action = '{{ url("admin/customers") }}/' + customerId + '/payment';
        dueDisplay.textContent = 'Rs. ' + Number(balance).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        amountInput.value = balance > 0 ? balance : '';
        submitBtn.disabled = false;
    }

    if (customerSelect) {
        customerSelect.addEventListener('change', function () {
            const selectedOpt = this.options[this.selectedIndex];
            const balance = selectedOpt ? selectedOpt.getAttribute('data-balance') : 0;
            updateCustomerAction(this.value, balance);
        });
    }

    // Click "Recover" button directly from table row
    document.querySelectorAll('.quick-pay-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            const customerId = this.getAttribute('data-id');
            const customerBalance = this.getAttribute('data-balance');

            if (customerSelect) {
                customerSelect.value = customerId;
                updateCustomerAction(customerId, customerBalance);
            }

            const bootstrapModal = new bootstrap.Modal(modalEl);
            bootstrapModal.show();
        });
    });
});
</script>
@endpush
