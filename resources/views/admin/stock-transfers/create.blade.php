@extends('admin.layouts.app')

@section('title', 'New Stock Transfer')

@push('styles')
<style>.transfer-item-row { background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 10px; border: 1px solid #e9ecef; }</style>
@endpush

@section('content')
@php
    $preselectFrom = old('from_warehouse', request('from_warehouse'));
    $preselectProduct = old('product_id.0', request('product_id'));
@endphp
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-arrow-left-right me-2 text-primary"></i>New Stock Transfer</h5>
            <a href="{{ route('admin.stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Transfers
            </a>
        </div>
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <form action="{{ route('admin.stock-transfers.store') }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">From Warehouse <span class="text-danger">*</span></label>
                        <select name="from_warehouse" class="form-select" required>
                            <option value="">Select Source</option>
                            @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" {{ $preselectFrom == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">To Warehouse <span class="text-danger">*</span></label>
                        <select name="to_warehouse" class="form-select" required>
                            <option value="">Select Destination</option>
                            @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" {{ old('to_warehouse') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <h6 class="fw-bold mt-3 mb-2"><i class="bi bi-boxes me-1"></i> Products to Transfer (Ek se zyada product add kar sakte hain)</h6>
                <div id="transferItemsContainer">
                    <div class="transfer-item-row">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold mb-1">Product <span class="text-danger">*</span></label>
                                <select name="product_id[]" class="form-select transfer-product-select" required>
                                    <option value="">Select Product</option>
                                    @foreach($products as $p)
                                    @php
                                        $variantPayload = $p->variants->map(fn($v) => [
                                            'id' => $v->id,
                                            'name' => $v->name,
                                            'qty' => (float) $v->quantity,
                                        ])->values();
                                    @endphp
                                    <option value="{{ $p->id }}" data-unit="{{ $p->unit ?: 'pc' }}" data-variants='@json($variantPayload)' {{ $preselectProduct == $p->id ? 'selected' : '' }}>
                                        {{ $p->name }} ({{ $p->barcode }}) - [Shop: {{ fmt_qty($p->shop_stock) }} | Godam: {{ fmt_qty($p->godown_stock) }}]
                                    </option>
                                    @endforeach
                                </select>
                                <div class="transfer-variant-wrap d-none mt-2">
                                    <label class="form-label small fw-bold mb-1">Variant <span class="text-danger">*</span></label>
                                    <select name="variant_id[]" class="form-select form-select-sm transfer-variant-select">
                                        <option value="">Select Variant</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold mb-1">Quantity <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0.01" name="quantity[]" class="form-control transfer-qty" value="{{ old('quantity.0') }}" placeholder="Quantity to transfer" required>
                                    <span class="input-group-text bg-light transfer-unit-label">pc</span>
                                </div>
                            </div>
                            <div class="col-md-2 text-end">
                                <button type="button" class="btn btn-outline-danger remove-transfer-item d-none" title="Remove product"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-success mt-2" id="addTransferItem">
                    <i class="bi bi-plus-circle me-1"></i> Add Another Product
                </button>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-arrow-left-right me-1"></i> Transfer Stock</button>
                    <a href="{{ route('admin.stock-transfers.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var container = document.getElementById('transferItemsContainer');
    var addBtn = document.getElementById('addTransferItem');

    function updateRowUnit(row) {
        var select = row.querySelector('.transfer-product-select');
        var opt = select.options[select.selectedIndex];
        var unit = (opt && opt.value) ? (opt.getAttribute('data-unit') || 'pc') : 'pc';
        row.querySelector('.transfer-unit-label').textContent = unit;

        var variantWrap = row.querySelector('.transfer-variant-wrap');
        var variantSel = row.querySelector('.transfer-variant-select');
        if (variantWrap && variantSel) {
            var variants = [];
            try {
                variants = opt && opt.value ? JSON.parse(opt.getAttribute('data-variants') || '[]') : [];
            } catch (e) { variants = []; }

            variantSel.innerHTML = '<option value="">Select Variant</option>';
            if (variants.length > 0) {
                variants.forEach(function (v) {
                    var o = document.createElement('option');
                    o.value = v.id;
                    o.textContent = v.name + ' (Stock: ' + v.qty + ')';
                    variantSel.appendChild(o);
                });
                variantWrap.classList.remove('d-none');
                variantSel.required = true;
            } else {
                variantWrap.classList.add('d-none');
                variantSel.required = false;
                variantSel.value = '';
            }
        }
    }

    function updateRemoveButtons() {
        var rowCount = container.querySelectorAll('.transfer-item-row').length;
        container.querySelectorAll('.remove-transfer-item').forEach(function (btn) {
            btn.classList.toggle('d-none', rowCount <= 1);
        });
    }

    function attachEvents(row) {
        row.querySelector('.transfer-product-select').addEventListener('change', function () {
            updateRowUnit(row);
        });
        row.querySelector('.remove-transfer-item').addEventListener('click', function () {
            if (container.querySelectorAll('.transfer-item-row').length > 1) {
                row.remove();
                updateRemoveButtons();
            }
        });
        updateRowUnit(row);
    }

    addBtn.addEventListener('click', function () {
        var row = container.querySelector('.transfer-item-row').cloneNode(true);
        row.querySelector('.transfer-product-select').selectedIndex = 0;
        row.querySelector('.transfer-qty').value = '';
        container.appendChild(row);
        attachEvents(row);
        updateRemoveButtons();
    });

    container.querySelectorAll('.transfer-item-row').forEach(attachEvents);
    updateRemoveButtons();
})();
</script>
@endpush
