@extends('admin.layouts.app')

@section('title', 'Sales Return')

@section('content')
<div class="container-fluid">
    @include('returns.partials.nav', ['side' => 'sales'])
    <div class="row">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Process Return</h5>
                    <a href="{{ route('admin.sales.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back to Sales
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.returns.sales.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Sale Invoice</label>
                            <select name="sale_id" class="form-select" required>
                                <option value="">Select Sale</option>
                                @foreach($sales as $sale)
                                <option value="{{ $sale->id }}">{{ $sale->invoice_number }} - {{ $sale->customer->name ?? 'Walk-in' }} ({{ number_format($sale->total, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Product</label>
                            <select name="product_id" id="returnProductSelect" class="form-select" required>
                                <option value="">Select Product</option>
                                @foreach(\App\Models\Product::with('activeVariants')->orderBy('name')->get() as $p)
                                <option value="{{ $p->id }}"
                                        data-product-type="{{ $p->product_type ?? 'normal' }}"
                                        data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'quantity' => (float) $v->quantity])->values()->toJson() }}">{{ $p->name }} ({{ $p->barcode }})</option>
                                @endforeach
                            </select>
                            <select name="variant_id" id="returnVariantSelect" class="form-select mt-2" style="display:none;"></select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" class="form-control" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Refund Amount</label>
                            <input type="number" step="0.01" name="refund_amount" class="form-control" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Refund Settlement</label>
                            <select name="settlement" class="form-select">
                                <option value="auto">Auto (Pehle Udhaar adjust, baqi Cash)</option>
                                <option value="cash">Cash Refund (Account se ada karein)</option>
                                <option value="due">Udhaar / Ledger Adjust (Customer balance kam karein)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Refund Account (Khatay)</label>
                            <select name="account_id" class="form-select">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Customer ko refund dene ke liye account</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason</label>
                            <textarea name="reason" class="form-control" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning">Process Return</button>
                    </form>
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        var p = document.getElementById('returnProductSelect');
                        var v = document.getElementById('returnVariantSelect');
                        if (!p || !v) return;
                        p.addEventListener('change', function() {
                            var opt = this.options[this.selectedIndex];
                            var variants = [];
                            if (opt && opt.value && opt.dataset.variants) {
                                try { variants = JSON.parse(opt.dataset.variants) || []; } catch (e) { variants = []; }
                            }
                            if (opt && opt.value && opt.dataset.productType === 'volume') {
                                v.innerHTML = '<option value="">Select Volume</option>' + variants.map(function(x) {
                                    return '<option value="' + x.id + '">' + x.name + ' (Stock: ' + x.quantity + ')</option>';
                                }).join('');
                                v.style.display = '';
                            } else {
                                v.innerHTML = '';
                                v.style.display = 'none';
                            }
                        });
                    });
                    </script>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Return History</h5></div>
                <div class="card-body">
                    <table class="table table-hover datatable">
                        <thead><tr><th>Date</th><th>Return #</th><th>Type</th><th>Product</th><th>Qty</th><th>Amount</th><th>Reason</th></tr></thead>
                        <tbody>
                            @foreach($returns as $r)
                            <tr>
                                <td>{{ $r->return_date }}</td>
                                <td>{{ $r->return_number ?: ($r->exchange_number ?: '-') }}</td>
                                <td><span class="badge bg-secondary bg-opacity-10 text-secondary border">{{ $r->kind_label }}</span></td>
                                <td>{{ $r->product->name ?? 'Deleted' }}@if($r->variant) <small class="badge bg-primary bg-opacity-10 text-primary border">{{ $r->variant->name }}</small>@endif</td>
                                <td>{{ $r->quantity }}</td>
                                <td>{{ number_format($r->refund_amount, 2) }}</td>
                                <td>{{ $r->reason ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>$(document).ready(function() { $('.datatable').DataTable(); });</script>
@endpush
