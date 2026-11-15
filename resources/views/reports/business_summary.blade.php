@extends('admin.layouts.app')

@section('title', 'Business Executive Summary Report')

@section('content')
<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-briefcase-fill text-primary me-2"></i>Complete Business Executive Summary</h4>
            <p class="text-muted small mb-0">High-level financial overview covering Revenue, Purchases, Margins, Expenses, Profit/Loss, and Balance Sheet Assets</p>
        </div>
        <div class="d-flex gap-2 no-print">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer"></i> Print Summary
            </button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.reports.business-summary') }}" class="row g-2 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">From Date</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">To Date</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel"></i> Apply Filter</button>
                    <a href="{{ route('admin.reports.business-summary') }}" class="btn btn-outline-secondary btn-sm" title="Clear Filter">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Printable Header (Visible on print) -->
    <div class="d-none d-print-block text-center border-bottom pb-3 mb-4">
        <h2 class="fw-bold mb-1">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h2>
        <p class="text-muted small mb-1">{{ \App\Models\Setting::getValue('shop_tagline', 'Premium Cloth Shop & Fabric Specialist') }}</p>
        <h5 class="fw-bold text-uppercase mt-2">Comprehensive Business Performance Summary</h5>
        <small class="text-muted">
            Report Period: {{ $from ? \Carbon\Carbon::parse($from)->format('d M, Y') : 'Start' }} to {{ $to ? \Carbon\Carbon::parse($to)->format('d M, Y') : 'Today' }}
            &bull; Generated on: {{ now()->format('d M, Y h:i A') }}
        </small>
    </div>

    <!-- 4 High Level Executive KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- Net Profit -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="stat-label">Net Business Profit</div>
                    <div class="stat-number fs-3 {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                        Rs. {{ number_format($netProfit, 2) }}
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                        <span>Net Margin:</span>
                        <strong class="{{ $netProfitMargin >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($netProfitMargin, 1) }}%</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Net Sales -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="stat-label">Total Net Sales</div>
                    <div class="stat-number fs-3 text-primary">
                        Rs. {{ number_format($totalNetSales, 2) }}
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                        <span>Invoices: <strong>{{ $salesCount }}</strong></span>
                        <span class="text-success">Paid: Rs. {{ number_format($totalSalesPaid, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Purchases -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="stat-label">Total Purchases</div>
                    <div class="stat-number fs-3 text-dark">
                        Rs. {{ number_format($totalPurchasesCost, 2) }}
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                        <span>Purchases: <strong>{{ $purchasesCount }}</strong></span>
                        <span class="text-danger">Due: Rs. {{ number_format($totalPurchasesDue, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Expenses -->
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="stat-label">Operating Expenses</div>
                    <div class="stat-number fs-3 text-danger">
                        Rs. {{ number_format($totalExpenses, 2) }}
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                        <span>Total Categories:</span>
                        <strong>{{ count($expensesByCategory) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed 2-Column Performance Breakdown -->
    <div class="row g-4 mb-4">
        <!-- Left Column: Trading & Profitability Statement -->
        <div class="col-lg-6">
            <!-- P&L Trading Statement -->
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-graph-up text-primary me-2"></i>Trading & Profitability Statement</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Gross Sales Revenue</td>
                                <td class="text-end fw-bold">Rs. {{ number_format($totalGrossSales, 2) }}</td>
                            </tr>
                            <tr class="text-muted">
                                <td><span class="ms-3">&minus; Discounts Given</span></td>
                                <td class="text-end text-danger">&minus; Rs. {{ number_format($totalDiscount, 2) }}</td>
                            </tr>
                            <tr class="text-muted">
                                <td><span class="ms-3">&plus; Sales Tax / VAT</span></td>
                                <td class="text-end text-success">&plus; Rs. {{ number_format($totalTax, 2) }}</td>
                            </tr>
                            <tr class="table-light">
                                <td class="fw-bold">Net Sales Revenue</td>
                                <td class="text-end fw-bold text-primary">Rs. {{ number_format($totalNetSales, 2) }}</td>
                            </tr>
                            <tr class="text-muted">
                                <td><span class="ms-3">&minus; Sales Returns & Refunds</span></td>
                                <td class="text-end text-danger">&minus; Rs. {{ number_format($totalSalesRefund, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">&minus; Cost of Goods Sold (COGS)</td>
                                <td class="text-end text-danger fw-bold">&minus; Rs. {{ number_format($totalCOGS, 2) }}</td>
                            </tr>
                            <tr class="table-success bg-opacity-25">
                                <td class="fw-bold text-success fs-6">Gross Profit</td>
                                <td class="text-end fw-bold text-success fs-6">Rs. {{ number_format($grossProfit, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small">Gross Profit Margin</td>
                                <td class="text-end fw-semibold text-muted">{{ number_format($grossProfitMargin, 2) }}%</td>
                            </tr>
                            <tr class="text-muted">
                                <td><span class="ms-3">&minus; Operating Expenses</span></td>
                                <td class="text-end text-danger">&minus; Rs. {{ number_format($totalExpenses, 2) }}</td>
                            </tr>
                            <tr class="table-primary bg-opacity-25 border-top border-2">
                                <td class="fw-bold fs-5 text-primary">Net Business Profit / (Loss)</td>
                                <td class="text-end fw-bold fs-5 {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rs. {{ number_format($netProfit, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Balance Sheet & Liquidity Position -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-cash-stack text-success me-2"></i>Current Financial Position & Assets (Live)</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <tbody>
                            <!-- Liquid cash & Bank -->
                            <tr class="table-light">
                                <th colspan="2" class="fw-bold text-uppercase small text-muted">Liquid Funds Across Accounts</th>
                            </tr>
                            @foreach($accounts as $acc)
                            <tr>
                                <td>
                                    <span class="fw-semibold">{{ $acc->name }}</span>
                                    <small class="text-muted">({{ $acc->bank_name ?: 'Cash' }})</small>
                                </td>
                                <td class="text-end fw-semibold {{ $acc->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rs. {{ number_format($acc->current_balance, 2) }}
                                </td>
                            </tr>
                            @endforeach
                            <tr class="table-light fw-bold">
                                <td>Total Liquid Cash & Bank</td>
                                <td class="text-end text-primary">Rs. {{ number_format($totalLiquidCash, 2) }}</td>
                            </tr>

                            <!-- Receivables & Payables -->
                            <tr class="table-light">
                                <th colspan="2" class="fw-bold text-uppercase small text-muted">Debtors & Creditors (Udhaar)</th>
                            </tr>
                            <tr>
                                <td>
                                    <span class="fw-semibold">Total Customer Receivables</span>
                                    <small class="text-muted d-block">Customers se lena hai (Owed to Shop)</small>
                                </td>
                                <td class="text-end fw-bold text-success">Rs. {{ number_format($totalReceivables, 2) }}</td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="fw-semibold">Total Supplier Payables</span>
                                    <small class="text-muted d-block">Suppliers ko dena hai (Shop owes vendors)</small>
                                </td>
                                <td class="text-end fw-bold text-danger">Rs. {{ number_format($totalPayables, 2) }}</td>
                            </tr>

                            <!-- Inventory Assets -->
                            <tr class="table-light">
                                <th colspan="2" class="fw-bold text-uppercase small text-muted">Inventory Stock Assets ({{ number_format($totalStockUnits, 0) }} units)</th>
                            </tr>
                            <tr>
                                <td>Stock Valuation at Purchase Cost</td>
                                <td class="text-end fw-bold text-dark">Rs. {{ number_format($totalInventoryCostValue, 2) }}</td>
                            </tr>
                            <tr>
                                <td>Stock Valuation at Retail Price</td>
                                <td class="text-end fw-bold text-primary">Rs. {{ number_format($totalInventoryRetailValue, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Expenses by Category Table -->
    @if(count($expensesByCategory) > 0)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-wallet2 text-danger me-2"></i>Expenses Breakdown by Category in Selected Period</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th class="text-end">Total Amount</th>
                            <th class="text-end">Share of Total Expenses</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expensesByCategory as $cat => $amt)
                        <tr>
                            <td><span class="fw-semibold text-dark">{{ $cat }}</span></td>
                            <td class="text-end fw-bold text-danger">Rs. {{ number_format($amt, 2) }}</td>
                            <td class="text-end text-muted">
                                {{ $totalExpenses > 0 ? number_format(($amt / $totalExpenses) * 100, 1) : 0 }}%
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>Total Operating Expenses:</td>
                            <td class="text-end text-danger">Rs. {{ number_format($totalExpenses, 2) }}</td>
                            <td class="text-end">100.0%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
