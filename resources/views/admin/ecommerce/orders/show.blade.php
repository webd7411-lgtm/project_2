@extends('admin.layouts.app')

@section('title', 'Order ' . $order->order_number)

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <a href="{{ route('admin.ecommerce.orders.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i> All website orders</a>
        <h3 class="fw-bold mb-1 mt-2">{{ $order->order_number }}</h3>
        <div class="text-muted small">Placed {{ $order->created_at->format('d M Y, h:i A') }} · {{ $order->items->count() }} line(s)</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <span class="badge text-bg-{{ $order->status === 'cancelled' || $order->status === 'returned' ? 'danger' : ($order->status === 'delivered' ? 'success' : 'primary') }} align-self-center px-3 py-2">{{ $order->status_label }}</span>
        <span class="badge text-bg-{{ $order->payment_status === 'paid' ? 'success' : 'warning' }} align-self-center px-3 py-2">{{ $order->payment_status_label }}</span>
        <a href="{{ route('admin.ecommerce.orders.invoice', $order) }}" target="_blank" class="btn btn-outline-dark"><i class="bi bi-printer me-1"></i> Invoice</a>
        @if($order->sale_id)
            <a href="{{ route('admin.sales.show', $order->sale_id) }}" class="btn btn-outline-info"><i class="bi bi-receipt me-1"></i> Linked sale</a>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><strong>Items</strong></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Product</th><th>Type</th><th class="text-end">Unit price</th><th class="text-center">Qty</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->product_name }}</div>
                                    <div class="small text-muted">
                                        @if($item->variant_name) Volume: {{ $item->variant_name }} · @endif
                                        @if($item->sku) <code>{{ $item->sku }}</code>@endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge text-bg-light text-dark">{{ ucfirst($item->item_type) }}</span>
                                    @if($item->item_type === 'set')
                                        <div class="small text-muted">{{ (float) $item->base_quantity }} base pieces</div>
                                    @endif
                                </td>
                                <td class="text-end">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $item->unit_price, 0) }}</td>
                                <td class="text-center">{{ (float) $item->unit_quantity }} {{ $item->unit }}</td>
                                <td class="text-end fw-semibold">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $item->total, 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">
                <div class="d-flex justify-content-end">
                    <table class="table table-sm w-auto mb-0">
                        <tr><td class="text-muted pe-4">Subtotal</td><td class="text-end">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->subtotal, 0) }}</td></tr>
                        @if((float) $order->discount > 0)
                            <tr><td class="text-muted pe-4">Discount @if($order->coupon_code)({{ $order->coupon_code }})@endif</td><td class="text-end text-success">−{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->discount, 0) }}</td></tr>
                        @endif
                        <tr><td class="text-muted pe-4">Shipping</td><td class="text-end">{{ (float) $order->shipping > 0 ? \App\Models\Setting::getValue('currency_symbol', 'Rs.') . ' ' . number_format((float) $order->shipping, 0) : 'Free' }}</td></tr>
                        <tr class="fw-bold"><td class="pe-4">Total</td><td class="text-end">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->total, 0) }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><strong>Status & stock</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <form action="{{ route('admin.ecommerce.orders.status', $order) }}" method="POST">
                            @csrf
                            <label class="form-label small fw-semibold">Update status</label>
                            <select name="status" class="form-select mb-2" required>
                                @foreach(\App\Models\EcomOrder::STATUSES as $key => $label)
                                    <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (required for cancel/return)">
                            <button type="submit" class="btn btn-dark btn-sm">Update status</button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <div class="d-grid gap-2">
                            @if(!$order->sale_id && !in_array($order->status, ['cancelled', 'returned']))
                                <form action="{{ route('admin.ecommerce.orders.confirm', $order) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Confirm order & reserve stock</button>
                                </form>
                            @endif
                            @if($order->payment_status !== 'paid' && !in_array($order->status, ['cancelled', 'returned']))
                                <form action="{{ route('admin.ecommerce.orders.paid', $order) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success w-100"><i class="bi bi-cash-coin me-1"></i> Mark payment as received</button>
                                </form>
                            @endif
                            @if(!in_array($order->status, ['cancelled', 'returned', 'delivered']))
                                <form action="{{ route('admin.ecommerce.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Cancel this order and release stock?')">
                                    @csrf
                                    <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Cancellation reason" required>
                                    <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i> Cancel order</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <hr>
                <div class="row small g-3">
                    <div class="col-md-4"><span class="text-muted">Stock reserved:</span> <strong>{{ $order->stock_reserved ? 'Yes' : 'No' }}</strong></div>
                    <div class="col-md-4"><span class="text-muted">Reserved at:</span> {{ $order->reserved_at?->format('d M Y, h:i A') ?? '—' }}</div>
                    <div class="col-md-4"><span class="text-muted">Confirmed at:</span> {{ $order->confirmed_at?->format('d M Y, h:i A') ?? '—' }}</div>
                    @if($order->cancelled_at)
                        <div class="col-md-4"><span class="text-muted">Cancelled:</span> {{ $order->cancelled_at->format('d M Y, h:i A') }}</div>
                        <div class="col-md-8"><span class="text-muted">Reason:</span> {{ $order->cancellation_reason }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><strong>Customer</strong></div>
            <div class="card-body">
                <div class="fw-semibold">{{ $order->customer_name }}</div>
                <div class="small text-muted mb-2">{{ $order->phone }}@if($order->email) · {{ $order->email }}@endif</div>
                <p class="small mb-2">{{ $order->address }}<br>{{ $order->city }}</p>
                @if($order->notes)<p class="small text-muted"><strong>Notes:</strong> {{ $order->notes }}</p>@endif
                @if($order->account)
                    <div class="small"><i class="bi bi-person-badge me-1"></i> Registered account: {{ $order->account->email }}</div>
                @else
                    <div class="small text-muted"><i class="bi bi-person me-1"></i> Guest checkout</div>
                @endif
                @if($order->customer)
                    <a href="{{ route('admin.customers.show', $order->customer_id) }}" class="btn btn-outline-dark btn-sm mt-3 w-100"><i class="bi bi-person-lines-fill me-1"></i> Open CRM customer</a>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><strong>Payment & delivery</strong></div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Method</span><span>{{ $order->payment_method }}</span></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Status</span><span>{{ $order->payment_status_label }}</span></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">City</span><span>{{ $order->city }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Shipping</span><span>{{ (float) $order->shipping > 0 ? number_format((float) $order->shipping, 0) : 'Free' }}</span></div>
            </div>
        </div>

        @if($order->sale)
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><strong>Linked sale</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Invoice</span><span>{{ $order->sale->invoice_number }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Channel</span><span>{{ ucfirst($order->sale->channel ?? 'website') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Payment</span><span>{{ $order->sale->payment_status }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Cancelled</span><span>{{ $order->sale->is_cancelled ? 'Yes' : 'No' }}</span></div>
                    <a href="{{ route('admin.sales.show', $order->sale->id) }}" class="btn btn-outline-dark btn-sm mt-2 w-100">View sale record</a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
