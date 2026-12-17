@extends('admin.layouts.app')

@section('title', 'Edit Purchase #' . $purchase->purchase_number)

@push('styles')
<style>.item-row { background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 12px; border: 1px solid #e9ecef; }</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Purchase (Kharidari) - {{ $purchase->purchase_number }}</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.purchases.show', $purchase->id) }}" class="btn btn-light btn-sm fw-semibold">
                    <i class="bi bi-eye me-1"></i> View
                </a>
                <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-light btn-sm fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.purchases.update', $purchase->id) }}" method="POST" id="purchaseForm">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Purchase Number</label>
                        <input type="text" name="purchase_number" class="form-control" value="{{ $purchase->purchase_number }}" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Supplier Invoice #</label>
                        <input type="text" name="supplier_invoice_no" class="form-control" value="{{ old('supplier_invoice_no', $purchase->supplier_invoice_no) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select name="supplier_id" id="supplier_id" class="form-select" required>
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id', $purchase->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Warehouse / Godam</label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">Main Shop / Counter</option>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}" {{ old('warehouse_id', $purchase->warehouse_id) == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', \Carbon\Carbon::parse($purchase->purchase_date)->format('Y-m-d')) }}" required>
                    </div>
                </div>

                <div class="alert alert-info py-2 px-3 small d-flex align-items-center">
                    <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                    <span><strong>Note:</strong> Jab aap is purchase ko update karenge to pichla stock aur account balance automatically revert hokar naye mutabiq adjust ho jayega.</span>
                </div>

                <h6 class="mt-3 fw-bold text-dark"><i class="bi bi-boxes me-1"></i> Purchase Items (Pcs / Sets / Gaz)</h6>
                <div id="itemsContainer">
                    @forelse($purchase->items as $idx => $pItem)
                        @php
                            $currProd = $products->firstWhere('id', $pItem->product_id);
                        @endphp
                        <div class="item-row">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 fw-bold">Product <span class="text-danger">*</span></label>
                                    <select name="items[{{ $idx }}][product_id]" class="form-select form-select-sm product-select" required>
                                        <option value="">Select Product</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" 
                                                    {{ $pItem->product_id == $p->id ? 'selected' : '' }}
                                                    data-base-unit="{{ $p->unit ?: 'pc' }}"
                                                    data-sub-unit="{{ $p->sub_unit ?: '' }}"
                                                    data-factor="{{ (float)($p->conversion_factor ?: 1) }}"
                                                    data-base-price="{{ (float)$p->purchase_price }}"
                                                    data-product-type="{{ $p->product_type ?? 'normal' }}"
                                                    data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'purchase_price' => (float) $v->purchase_price, 'quantity' => (float) $v->quantity])->values()->toJson() }}"
                                                    data-sub-cost="{{ (float)($p->sub_unit_purchase_price ?: ($p->purchase_price * ($p->conversion_factor ?: 1))) }}">
                                                {{ $p->name }} ({{ $p->barcode }}) - Stock: {{ fmt_qty($p->quantity) }} {{ $p->unit ?: 'pc' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <select name="items[{{ $idx }}][variant_id]" class="form-select form-select-sm variant-select mt-1" data-selected-variant="{{ $pItem->variant_id }}" style="{{ $currProd && $currProd->isVolume() ? '' : 'display:none;' }}"></select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Unit <span class="text-danger">*</span></label>
                                    <select name="items[{{ $idx }}][unit]" class="form-select form-select-sm unit-select" data-selected="{{ $pItem->unit }}">
                                        <option value="{{ $pItem->unit }}">{{ ucfirst($pItem->unit) }}</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm qty" min="0.01" value="{{ (float)($pItem->unit_quantity ?: $pItem->quantity) }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Cost Price <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][cost_price]" class="form-control form-control-sm cost-price" min="0" value="{{ (float)$pItem->cost_price }}" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small mb-1 fw-bold">Total</label>
                                    <div class="fw-bold text-dark pt-1 small row-total">{{ number_format(((float)($pItem->unit_quantity ?: $pItem->quantity)) * ((float)$pItem->cost_price), 2) }}</div>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-item mt-3 {{ count($purchase->items) > 1 ? '' : 'd-none' }}"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="small text-muted mt-1 stock-preview"></div>
                        </div>
                    @empty
                        <div class="item-row">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 fw-bold">Product <span class="text-danger">*</span></label>
                                    <select name="items[0][product_id]" class="form-select form-select-sm product-select" required>
                                        <option value="">Select Product</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" 
                                                    data-base-unit="{{ $p->unit ?: 'pc' }}"
                                                    data-sub-unit="{{ $p->sub_unit ?: '' }}"
                                                    data-factor="{{ (float)($p->conversion_factor ?: 1) }}"
                                                    data-base-price="{{ (float)$p->purchase_price }}"
                                                    data-product-type="{{ $p->product_type ?? 'normal' }}"
                                                    data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'purchase_price' => (float) $v->purchase_price, 'quantity' => (float) $v->quantity])->values()->toJson() }}"
                                                    data-sub-cost="{{ (float)($p->sub_unit_purchase_price ?: ($p->purchase_price * ($p->conversion_factor ?: 1))) }}">
                                                {{ $p->name }} ({{ $p->barcode }}) - Stock: {{ fmt_qty($p->quantity) }} {{ $p->unit ?: 'pc' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <select name="items[0][variant_id]" class="form-select form-select-sm variant-select mt-1" style="display:none;"></select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Unit <span class="text-danger">*</span></label>
                                    <select name="items[0][unit]" class="form-select form-select-sm unit-select">
                                        <option value="pc">Piece (pc)</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[0][quantity]" class="form-control form-control-sm qty" min="0.01" value="1" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Cost Price <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[0][cost_price]" class="form-control form-control-sm cost-price" min="0" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small mb-1 fw-bold">Total</label>
                                    <div class="fw-bold text-dark pt-1 small row-total">0.00</div>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-item d-none mt-3"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="small text-muted mt-1 stock-preview"></div>
                        </div>
                    @endforelse
                </div>
                <button type="button" class="btn btn-sm btn-success mt-2" id="addItem"><i class="bi bi-plus-circle me-1"></i> Add Another Item</button>

                <div class="row mt-4">
                    <div class="col-md-4 offset-md-8">
                        <div class="card bg-light border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2 fs-5">
                                    <strong>Total Bill:</strong>
                                    <strong class="text-primary">Rs. <span id="totalCost">{{ number_format($purchase->total_cost, 2) }}</span></strong>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Bill Discount (Rs)</label>
                                    <input type="number" step="0.01" min="0" name="discount" id="purchase_discount" class="form-control" value="{{ old('discount', $purchase->discount) }}">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Paid Amount (Rs)</label>
                                    <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="form-control" value="{{ (float)$purchase->paid_amount }}">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Payment Account (Khatay)</label>
                                    <select name="account_id" id="account_id" class="form-select">
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}" {{ $purchase->account_id == $acc->id ? 'selected' : '' }}>
                                                {{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif (Rs. {{ number_format($acc->current_balance, 2) }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" style="font-size: 11px;">Agar paid amount 0 se zyada ho to is account se adaigi hogi</small>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Payment Status</label>
                                    <select name="payment_status" id="payment_status" class="form-select">
                                        <option value="Paid" {{ $purchase->payment_status === 'Paid' ? 'selected' : '' }}>Paid (Poora Ada)</option>
                                        <option value="Partial" {{ $purchase->payment_status === 'Partial' ? 'selected' : '' }}>Partial (Baqaya)</option>
                                        <option value="Due" {{ $purchase->payment_status === 'Due' ? 'selected' : '' }}>Due (Baqaya / Udhaar)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="total_cost" id="totalCostInput" value="{{ $purchase->total_cost }}">
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2" id="saveBtn"><i class="bi bi-check-circle me-1"></i> Update Purchase</button>
                    <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-secondary px-3 py-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var itemIndex = {{ max(count($purchase->items), 1) }};
    var itemsContainer = document.getElementById('itemsContainer');
    var paidAmount = document.getElementById('paid_amount');
    var paymentStatus = document.getElementById('payment_status');

    function calculateTotal() {
        var total = 0;
        var rows = itemsContainer.querySelectorAll('.item-row');
        rows.forEach(function(row) {
            var qty = parseFloat(row.querySelector('.qty').value) || 0;
            var price = parseFloat(row.querySelector('.cost-price').value) || 0;
            var rowTotal = qty * price;
            row.querySelector('.row-total').textContent = window.fmtNum(rowTotal);
            total += rowTotal;
        });

        var discountEl = document.getElementById('purchase_discount');
        var billDiscount = discountEl ? (parseFloat(discountEl.value) || 0) : 0;
        var payable = Math.max(0, total - billDiscount);
        document.getElementById('totalCost').textContent = window.fmtNum(payable);
        document.getElementById('totalCostInput').value = payable.toFixed(2);
        total = payable;

        var paid = parseFloat(paidAmount.value) || 0;
        if (paid >= total && total > 0) {
            paymentStatus.value = 'Paid';
        } else if (paid > 0) {
            paymentStatus.value = 'Partial';
        } else {
            paymentStatus.value = 'Due';
        }
    }

    function updateVariantOptions(row, preselectedVariant) {
        var productSelect = row.querySelector('.product-select');
        var variantSelect = row.querySelector('.variant-select');
        if (!variantSelect) return;

        var opt = productSelect.options[productSelect.selectedIndex];
        var variants = [];
        if (opt && opt.value && opt.dataset.variants) {
            try { variants = JSON.parse(opt.dataset.variants) || []; } catch (e) { variants = []; }
        }

        if (opt && opt.value && opt.dataset.productType === 'volume') {
            var html = '<option value="">Select Volume</option>';
            variants.forEach(function(v) {
                var sel = (preselectedVariant && String(preselectedVariant) === String(v.id)) ? 'selected' : '';
                html += `<option value="${v.id}" data-purchase-price="${v.purchase_price}" ${sel}>${v.name} (Stock: ${v.quantity})</option>`;
            });
            variantSelect.innerHTML = html;
            variantSelect.style.display = '';
        } else {
            variantSelect.innerHTML = '';
            variantSelect.style.display = 'none';
        }
    }

    function updateUnitOptions(row, preselectedUnit) {
        var productSelect = row.querySelector('.product-select');
        var unitSelect = row.querySelector('.unit-select');
        var opt = productSelect.options[productSelect.selectedIndex];

        updateVariantOptions(row);

        unitSelect.innerHTML = '';
        if (!opt || !opt.value) {
            unitSelect.innerHTML = '<option value="pc">Piece (pc)</option>';
            return;
        }

        var baseUnit = opt.dataset.baseUnit || 'pc';
        var subUnit = opt.dataset.subUnit || '';
        var factor = parseFloat(opt.dataset.factor) || 1;
        var isVolume = opt.dataset.productType === 'volume';

        var baseOpt = document.createElement('option');
        baseOpt.value = baseUnit;
        baseOpt.textContent = baseUnit.toUpperCase() + ' (Base)';
        unitSelect.appendChild(baseOpt);

        if (!isVolume && subUnit && subUnit.toLowerCase() !== baseUnit.toLowerCase()) {
            var subOpt = document.createElement('option');
            subOpt.value = subUnit;
            subOpt.textContent = subUnit.toUpperCase() + ' (' + factor + ' ' + baseUnit + ')';
            unitSelect.appendChild(subOpt);
        }

        if (preselectedUnit) {
            for (var i = 0; i < unitSelect.options.length; i++) {
                if (unitSelect.options[i].value.toLowerCase() === preselectedUnit.toLowerCase()) {
                    unitSelect.selectedIndex = i;
                    break;
                }
            }
        }
    }

    function updateRowPreview(row) {
        var productSelect = row.querySelector('.product-select');
        var unitSelect = row.querySelector('.unit-select');
        var qtyInput = row.querySelector('.qty');
        var preview = row.querySelector('.stock-preview');

        var opt = productSelect.options[productSelect.selectedIndex];
        if (!opt || !opt.value) {
            preview.textContent = '';
            return;
        }

        var baseUnit = opt.dataset.baseUnit || 'pc';
        var subUnit = opt.dataset.subUnit || '';
        var factor = parseFloat(opt.dataset.factor) || 1;
        var selectedUnit = unitSelect.value || baseUnit;
        var qty = parseFloat(qtyInput.value) || 0;

        if (subUnit && selectedUnit.toLowerCase() === subUnit.toLowerCase() && factor > 0) {
            var totalBase = qty * factor;
            preview.innerHTML = '<span class="badge bg-info text-white"><i class="bi bi-arrow-repeat me-1"></i> ' + qty + ' ' + subUnit + ' = ' + totalBase + ' ' + baseUnit + ' stock mein add honge</span>';
        } else {
            preview.innerHTML = '<span class="text-muted"><i class="bi bi-box me-1"></i> ' + qty + ' ' + baseUnit + ' add honge</span>';
        }
    }

    function bindRowEvents(row) {
        var productSelect = row.querySelector('.product-select');
        var unitSelect = row.querySelector('.unit-select');
        var qtyInput = row.querySelector('.qty');
        var costInput = row.querySelector('.cost-price');
        var removeBtn = row.querySelector('.remove-item');

        productSelect.addEventListener('change', function() {
            var opt = this.options[this.selectedIndex];
            updateUnitOptions(row);
            if (opt && opt.value) {
                var basePrice = parseFloat(opt.dataset.basePrice) || 0;
                costInput.value = basePrice;
            }
            updateRowPreview(row);
            calculateTotal();
        });

        var variantSelectEl = row.querySelector('.variant-select');
        if (variantSelectEl) {
            variantSelectEl.addEventListener('change', function() {
                var chosen = this.options[this.selectedIndex];
                if (chosen && chosen.value) {
                    var price = parseFloat(chosen.getAttribute('data-purchase-price')) || 0;
                    if (price > 0) costInput.value = window.fmtNum(price);
                }
                calculateTotal();
            });
        }

        unitSelect.addEventListener('change', function() {
            var opt = productSelect.options[productSelect.selectedIndex];
            if (opt && opt.value) {
                var basePrice = parseFloat(opt.dataset.basePrice) || 0;
                var subCost = parseFloat(opt.dataset.subCost) || 0;
                var subUnit = opt.dataset.subUnit || '';
                if (subUnit && this.value.toLowerCase() === subUnit.toLowerCase()) {
                    costInput.value = subCost > 0 ? subCost : (basePrice * (parseFloat(opt.dataset.factor) || 1));
                } else {
                    costInput.value = basePrice;
                }
            }
            updateRowPreview(row);
            calculateTotal();
        });

        qtyInput.addEventListener('input', function() {
            updateRowPreview(row);
            calculateTotal();
        });

        costInput.addEventListener('input', calculateTotal);

        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                var allRows = itemsContainer.querySelectorAll('.item-row');
                if (allRows.length > 1) {
                    row.remove();
                    calculateTotal();
                    toggleRemoveButtons();
                }
            });
        }
    }

    function toggleRemoveButtons() {
        var allRows = itemsContainer.querySelectorAll('.item-row');
        allRows.forEach(function(r) {
            var btn = r.querySelector('.remove-item');
            if (btn) {
                if (allRows.length > 1) {
                    btn.classList.remove('d-none');
                } else {
                    btn.classList.add('d-none');
                }
            }
        });
    }

    // Initialize existing rows
    var existingRows = itemsContainer.querySelectorAll('.item-row');
    existingRows.forEach(function(row) {
        var unitSelect = row.querySelector('.unit-select');
        var variantSelect = row.querySelector('.variant-select');
        var preselected = unitSelect ? (unitSelect.dataset.selected || unitSelect.value) : '';
        var preselectedVariant = variantSelect ? variantSelect.dataset.selectedVariant : null;
        updateUnitOptions(row, preselected);
        if (variantSelect) updateVariantOptions(row, preselectedVariant);
        updateRowPreview(row);
        bindRowEvents(row);
    });
    toggleRemoveButtons();
    calculateTotal();

    // Add new row button
    document.getElementById('addItem').addEventListener('click', function() {
        var firstRow = itemsContainer.querySelector('.item-row');
        var newRow = firstRow.cloneNode(true);
        var select = newRow.querySelector('.product-select');
        var unitSelect = newRow.querySelector('.unit-select');
        var qtyInput = newRow.querySelector('.qty');
        var costInput = newRow.querySelector('.cost-price');
        var preview = newRow.querySelector('.stock-preview');

        select.name = 'items[' + itemIndex + '][product_id]';
        select.selectedIndex = 0;
        var variantSelect = newRow.querySelector('.variant-select');
        if (variantSelect) {
            variantSelect.name = 'items[' + itemIndex + '][variant_id]';
            variantSelect.removeAttribute('data-selected-variant');
            variantSelect.innerHTML = '';
            variantSelect.style.display = 'none';
        }
        unitSelect.name = 'items[' + itemIndex + '][unit]';
        unitSelect.removeAttribute('data-selected');
        unitSelect.innerHTML = '<option value="pc">Piece (pc)</option>';
        qtyInput.name = 'items[' + itemIndex + '][quantity]';
        qtyInput.value = '1';
        costInput.name = 'items[' + itemIndex + '][cost_price]';
        costInput.value = '';
        newRow.querySelector('.row-total').textContent = '0.00';
        preview.textContent = '';

        itemsContainer.appendChild(newRow);
        bindRowEvents(newRow);
        itemIndex++;
        toggleRemoveButtons();
        calculateTotal();
    });

    paidAmount.addEventListener('input', calculateTotal);
    var discountField = document.getElementById('purchase_discount');
    if (discountField) discountField.addEventListener('input', calculateTotal);
    calculateTotal();
})();
</script>
@endpush
