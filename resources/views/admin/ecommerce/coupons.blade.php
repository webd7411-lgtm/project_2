@extends('admin.layouts.app')

@section('title', 'Coupons & Promotions')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><strong><i class="bi bi-ticket-perforated me-1"></i> Create coupon</strong></div>
            <div class="card-body">
                <form action="{{ route('admin.ecommerce.coupons.store') }}" method="POST">
                    @csrf
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Code</label>
                            <input type="text" name="code" class="form-control form-control-sm text-uppercase" required placeholder="WELCOME10">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Type</label>
                            <select name="type" class="form-select form-select-sm">
                                <option value="percent">Percent %</option>
                                <option value="fixed">Fixed amount</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Name</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Seasonal welcome offer">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Value</label>
                            <input type="number" step="0.01" min="0" name="value" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Min order</label>
                            <input type="number" step="0.01" min="0" name="min_order" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Max discount</label>
                            <input type="number" step="0.01" min="0" name="max_discount" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Usage limit</label>
                            <input type="number" min="1" name="usage_limit" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Starts</label>
                            <input type="datetime-local" name="starts_at" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ends</label>
                            <input type="datetime-local" name="ends_at" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="newCouponActive" value="1" checked>
                                <label class="form-check-label small" for="newCouponActive">Active</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-dark btn-sm w-100">Create coupon</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <strong>Coupons</strong>
                <span class="text-muted small">{{ $coupons->total() }} total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Code</th><th>Discount</th><th>Rules</th><th>Used</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($coupons as $coupon)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $coupon->code }}</div>
                                    <div class="small text-muted">{{ $coupon->name }}</div>
                                </td>
                                <td>
                                    @if($coupon->type === 'percent')
                                        <span class="badge text-bg-primary">{{ (float) $coupon->value }}%</span>
                                    @else
                                        <span class="badge text-bg-info text-dark">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $coupon->value, 0) }}</span>
                                    @endif
                                    @if($coupon->max_discount)<div class="small text-muted">max {{ number_format((float) $coupon->max_discount, 0) }}</div>@endif
                                </td>
                                <td class="small text-muted">
                                    Min {{ number_format((float) $coupon->min_order, 0) }}<br>
                                    @if($coupon->starts_at || $coupon->ends_at)
                                        {{ $coupon->starts_at?->format('d M') ?? '—' }} → {{ $coupon->ends_at?->format('d M') ?? '—' }}
                                    @else
                                        Always valid
                                    @endif
                                </td>
                                <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / ' . $coupon->usage_limit : '' }}</td>
                                <td><span class="badge text-bg-{{ $coupon->is_active ? 'success' : 'secondary' }}">{{ $coupon->is_active ? 'Active' : 'Disabled' }}</span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#coupon-{{ $coupon->id }}"><i class="bi bi-pencil"></i></button>
                                        <form action="{{ route('admin.ecommerce.coupons.toggle', $coupon) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle"><i class="bi bi-power"></i></button>
                                        </form>
                                        <form action="{{ route('admin.ecommerce.coupons.destroy', $coupon) }}" method="POST" onsubmit="return confirm('Delete this coupon?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr class="collapse" id="coupon-{{ $coupon->id }}">
                                <td colspan="6" class="bg-light">
                                    <form action="{{ route('admin.ecommerce.coupons.update', $coupon) }}" method="POST" class="p-3">
                                        @csrf @method('PUT')
                                        <div class="row g-2">
                                            <div class="col-md-3"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control form-control-sm text-uppercase" value="{{ $coupon->code }}" required></div>
                                            <div class="col-md-3"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" value="{{ $coupon->name }}"></div>
                                            <div class="col-md-2"><label class="form-label small fw-semibold">Type</label><select name="type" class="form-select form-select-sm"><option value="percent" @selected($coupon->type === 'percent')>Percent</option><option value="fixed" @selected($coupon->type === 'fixed')>Fixed</option></select></div>
                                            <div class="col-md-2"><label class="form-label small fw-semibold">Value</label><input type="number" step="0.01" min="0" name="value" class="form-control form-control-sm" value="{{ (float) $coupon->value }}" required></div>
                                            <div class="col-md-2"><label class="form-label small fw-semibold">Min order</label><input type="number" step="0.01" min="0" name="min_order" class="form-control form-control-sm" value="{{ (float) $coupon->min_order }}"></div>
                                            <div class="col-md-2"><label class="form-label small fw-semibold">Max discount</label><input type="number" step="0.01" min="0" name="max_discount" class="form-control form-control-sm" value="{{ $coupon->max_discount !== null ? (float) $coupon->max_discount : '' }}"></div>
                                            <div class="col-md-2"><label class="form-label small fw-semibold">Usage limit</label><input type="number" min="1" name="usage_limit" class="form-control form-control-sm" value="{{ $coupon->usage_limit }}"></div>
                                            <div class="col-md-3"><label class="form-label small fw-semibold">Starts</label><input type="datetime-local" name="starts_at" class="form-control form-control-sm" value="{{ $coupon->starts_at?->format('Y-m-d\TH:i') }}"></div>
                                            <div class="col-md-3"><label class="form-label small fw-semibold">Ends</label><input type="datetime-local" name="ends_at" class="form-control form-control-sm" value="{{ $coupon->ends_at?->format('Y-m-d\TH:i') }}"></div>
                                            <div class="col-md-1 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" id="coupon-active-{{ $coupon->id }}" value="1" @checked($coupon->is_active)><label class="form-check-label small" for="coupon-active-{{ $coupon->id }}">Active</label></div></div>
                                            <div class="col-md-1 d-flex align-items-end"><button type="submit" class="btn btn-dark btn-sm w-100">Save</button></div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">No coupons yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($coupons->hasPages())
                <div class="card-footer bg-white">{{ $coupons->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
