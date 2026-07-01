@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h4 class="fw-bold">Dashboard</h4>
            <p class="text-muted">Welcome back, {{ Auth::user()->name }}!</p>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label mb-1">Total Products</p>
                            <h3 class="stat-number mb-0">{{ $totalProducts }}</h3>
                        </div>
                        <div class="stat-icon bg-soft-primary"><i class="bi bi-box-seam-fill text-primary"></i></div>
                    </div>
                    <small class="text-muted">{{ $lowStockProducts }} low stock items</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label mb-1">Today's Sales</p>
                            <h3 class="stat-number mb-0">${{ number_format($todaySales, 2) }}</h3>
                        </div>
                        <div class="stat-icon bg-soft-success"><i class="bi bi-cash-stack text-success"></i></div>
                    </div>
                    <small class="text-muted">This month: ${{ number_format($monthlySales, 2) }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label mb-1">Customers</p>
                            <h3 class="stat-number mb-0">{{ $totalCustomers }}</h3>
                        </div>
                        <div class="stat-icon bg-soft-warning"><i class="bi bi-people-fill text-warning"></i></div>
                    </div>
                    <small class="text-muted">{{ $totalSuppliers }} Suppliers</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label mb-1">Total Revenue</p>
                            <h3 class="stat-number mb-0">${{ number_format($totalRevenue, 2) }}</h3>
                        </div>
                        <div class="stat-icon bg-soft-danger"><i class="bi bi-graph-up-arrow text-danger"></i></div>
                    </div>
                    <small class="text-muted">Expenses: ${{ number_format($totalExpenses, 2) }}</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Low Stock Alerts -->
        @if($lowStockItems->count() > 0)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-danger text-white">
                    <h6 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Low Stock Alerts ({{ $lowStockProducts }})</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr><th>Product</th><th>Stock</th><th>Min Alert</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                @foreach($lowStockItems as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td><span class="badge bg-danger">{{ $product->quantity }}</span></td>
                                    <td>{{ $product->min_stock_alert }}</td>
                                    <td><a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Restock</a></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Sales -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-receipt me-2"></i>Recent Sales</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                                @forelse($recentSales as $sale)
                                <tr>
                                    <td><a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                                    <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                                    <td>${{ number_format($sale->total, 2) }}</td>
                                    <td>{{ $sale->sale_date }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No sales yet</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Purchases -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-cart-plus me-2"></i>Recent Purchases</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr><th>Purchase #</th><th>Supplier</th><th>Total</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                                @forelse($recentPurchases as $purchase)
                                <tr>
                                    <td><a href="{{ route('admin.purchases.show', $purchase) }}">{{ $purchase->purchase_number }}</a></td>
                                    <td>{{ $purchase->supplier->name ?? 'N/A' }}</td>
                                    <td>${{ number_format($purchase->total_cost, 2) }}</td>
                                    <td>{{ $purchase->purchase_date }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No purchases yet</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
