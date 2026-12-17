@extends('admin.layouts.app')

@section('title', 'Edit Sale #' . $sale->invoice_number)

@push('styles')
<style>
.sale-item-row { background: #f8fafc; padding: 12px; border-radius: 8px; margin-bottom: 12px; border: 1px solid #e2e8f0; }
.sale-item-row:hover { border-color: #cbd5e1; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2.5">
            <h5 class="mb-0 text-white"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Sale (Invoice #{{ $sale->invoice_number }})</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.sales.invoice', $sale->id) }}" class="btn btn-warning btn-sm fw-semibold" data-print-inline="true">
                    <i class="bi bi-printer me-1"></i> Print Invoice
                </a>
                <a href="{{ route('admin.sales.show', $sale->id) }}" class="btn btn-light btn-sm fw-semibold">
                    <i class="bi bi-eye me-1"></i> View
                </a>
                <a href="{{ route('admin.sales.index') }}" class="btn btn-outline-light btn-sm fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.sales.update', $sale->id) }}" method="POST" id="saleForm">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small">Invoice Number</label>
                        <input type="text" class="form-control form-control-sm bg-light fw-bold" value="{{ $sale->invoice_number }}" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small">Customer <span class="text-muted">(Walk-in / Named)</span></label>
                        <select name="customer_id" id="customer_id" class="form-select form-select-sm">
                            <option value="">Walk-in Customer (Naqad Grahak)</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id', $sale->customer_id) == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->phone ?: 'No Phone' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small">Warehouse / Location</label>
                        <select name="warehouse_id" class="form-select form-select-sm">
                            <option value="">Main Counter / Default</option>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}" {{ old('warehouse_id', $sale->warehouse_id) == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small">Sale Date <span class="text-danger">*</span></label>
                        <input type="date" name="sale_date" class="form-control form-control-sm" value="{{ old('sale_date', \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d')) }}" required>
                    </div>
                </div>

                <div class="alert alert-warning py-2 px-3 small d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5 text-warning"></i>
                    <span><strong>Stock Reversal Note:</strong> Is sale ko update karne par pehla becha gaya stock wapis product aur warehouse me jama ho kar dobara naye item count ke hisaab se deduct hoga. Customer ka balance aur ledger bhi automatically sync ho jayega.</span>
                </div>

                <h6 class="mt-3 fw-bold text-dark"><i class="bi bi-cart-check me-1"></i> Sale Items</h6>
                <div id="itemsContainer">
                    @forelse($sale->items as $idx => $sItem)
                        <div class="sale-item-row">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1 fw-bold">Product <span class="text-danger">*</span></label>
                                    <select name="items[{{ $idx }}][product_id]" class="form-select form-select-sm product-select" required>
                                        <option value="">Select Product</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" 
                                                    {{ $sItem->product_id == $p->id ? 'selected' : '' }}
                                                    data-base-unit="{{ $p->unit ?: 'pc' }}"
                                                    data-sub-unit="{{ $p->sub_unit ?: '' }}"
                                                    data-factor="{{ (float)($p->conversion_factor ?: 1) }}"
                                                    data-base-price="{{ (float)$p->selling_price }}"
                                                    data-sub-price="{{ (float)($p->sub_unit_price ?: ($p->selling_price * ($p->conversion_factor ?: 1))) }}"
                                                    data-product-type="{{ $p->product_type ?? 'normal' }}"
                                                    data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'selling_price' => (float) $v->selling_price, 'quantity' => (float) $v->quantity])->values()->toJson() }}"
                                                    data-stock="{{ (float)$p->quantity }}">
                                                {{ $p->name }} ({{ $p->barcode }}) - Stock: {{ fmt_qty($p->quantity) }} {{ $p->unit ?: 'pc' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <select name="items[{{ $idx }}][variant_id]" class="form-select form-select-sm variant-select mt-1" data-selected-variant="{{ $sItem->variant_id }}" style="{{ $sItem->variant_id ? '' : 'display:none;' }}"></select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Unit <span class="text-danger">*</span></label>
                                    <select name="items[{{ $idx }}][unit]" class="form-select form-select-sm unit-select" data-selected="{{ $sItem->unit }}">
                                        <option value="{{ $sItem->unit }}">{{ ucfirst($sItem->unit) }}</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm qty" min="0.01" value="{{ (float)($sItem->unit_quantity ?: $sItem->quantity) }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1 fw-bold">Unit Price (Rs) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][price]" class="form-control form-control-sm price" min="0" value="{{ (float)$sItem->price }}" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small mb-1 fw-bold">Total (Rs)</label>
                                    <input type="hidden" name="items[{{ $idx }}][total]" class="row-total-input" value="{{ (float)$sItem->total }}">
                                    <div class="fw-bold text-dark pt-1 small row-total">{{ number_format($sItem->total, 2) }}</div>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-item mt-3 {{ count($sale->items) > 1 ? '' : 'd-none' }}"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="small text-muted mt-1 stock-preview"></div>
                        </div>
                    @empty
                        <div class="sale-item-row">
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
                                                    data-base-price="{{ (float)$p->selling_price }}"
                                                    data-sub-price="{{ (float)($p->sub_unit_price ?: ($p->selling_price * ($p->conversion_factor ?: 1))) }}"
                                                    data-product-type="{{ $p->product_type ?? 'normal' }}"
                                                    data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'selling_price' => (float) $v->selling_price, 'quantity' => (float) $v->quantity])->values()->toJson() }}"
                                                    data-stock="{{ (float)$p->quantity }}">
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
                                    <label class="form-label small mb-1 fw-bold">Unit Price (Rs) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="items[0][price]" class="form-control form-control-sm price" min="0" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small mb-1 fw-bold">Total (Rs)</label>
                                    <input type="hidden" name="items[0][total]" class="row-total-input" value="0">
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

                <!-- Financial Calculation & Payments -->
                <div class="row mt-4">
                    <div class="col-md-5 offset-md-7">
                        <div class="card bg-light border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal:</span>
                                    <strong class="text-dark">Rs. <span id="subtotalDisplay">{{ number_format($sale->subtotal, 2) }}</span></strong>
                                    <input type="hidden" name="subtotal" id="subtotalInput" value="{{ $sale->subtotal }}">
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-bold mb-1">Discount (Rs)</label>
                                        <input type="number" step="0.01" min="0" name="discount" id="discountInput" class="form-control form-control-sm" value="{{ (float)$sale->discount }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-bold mb-1">Tax (Rs)</label>
                                        <input type="number" step="0.01" min="0" name="tax" id="taxInput" class="form-control form-control-sm" value="{{ (float)$sale->tax }}">
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between mb-3 fs-5">
                                    <strong>Final Total:</strong>
                                    <strong class="text-primary">Rs. <span id="totalDisplay">{{ number_format($sale->total, 2) }}</span></strong>
                                    <input type="hidden" name="total" id="totalInput" value="{{ $sale->total }}">
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-bold mb-1">Paid Amount (Rs)</label>
                                    <input type="number" step="0.01" min="0" name="paid_amount" id="paidInput" class="form-control form-control-sm fw-bold" value="{{ (float)$sale->paid_amount }}">
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-bold mb-1">Payment Method / Account</label>
                                    <select name="account_id" id="account_id" class="form-select form-select-sm">
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}" {{ $sale->account_id == $acc->id ? 'selected' : '' }}>
                                                {{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif (Balance: Rs. {{ number_format($acc->current_balance, 2) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                    <span class="small text-muted">Remaining Due:</span>
                                    <span class="fw-bold fs-6" id="dueDisplay">Rs. {{ number_format($sale->total - $sale->paid_amount, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4 py-2" id="saveBtn"><i class="bi bi-check-circle me-1"></i> Update Sale</button>
                    <a href="{{ route('admin.sales.index') }}" class="btn btn-outline-secondary px-3 py-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var itemIndex = {{ max(count($sale->items), 1) }};
    var itemsContainer = document.getElementById('itemsContainer');
    var discountInput = document.getElementById('discountInput');
    var taxInput = document.getElementById('taxInput');
    var paidInput = document.getElementById('paidInput');

    function calculateTotal() {
        var subtotal = 0;
        var rows = itemsContainer.querySelectorAll('.sale-item-row');
        rows.forEach(function(row) {
            var qty = parseFloat(row.querySelector('.qty').value) || 0;
            var price = parseFloat(row.querySelector('.price').value) || 0;
            var rowTotal = qty * price;
            row.querySelector('.row-total').textContent = window.fmtNum(rowTotal);
            row.querySelector('.row-total-input').value = rowTotal.toFixed(2);
            subtotal += rowTotal;
        });

        document.getElementById('subtotalDisplay').textContent = window.fmtNum(subtotal);
        document.getElementById('subtotalInput').value = subtotal.toFixed(2);

        var discount = parseFloat(discountInput.value) || 0;
        var tax = parseFloat(taxInput.value) || 0;
        var grandTotal = Math.max(0, subtotal - discount + tax);

        document.getElementById('totalDisplay').textContent = window.fmtNum(grandTotal);
        document.getElementById('totalInput').value = grandTotal.toFixed(2);

        var paid = parseFloat(paidInput.value) || 0;
        var due = Math.max(0, grandTotal - paid);
        var dueEl = document.getElementById('dueDisplay');
        dueEl.textContent = 'Rs. ' + window.fmtNum(due);
        if (due > 0) {
            dueEl.className = 'fw-bold fs-6 text-danger';
        } else {
            dueEl.className = 'fw-bold fs-6 text-success';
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
                html += `<option value="${v.id}" data-selling-price="${v.selling_price}" data-variant-stock="${v.quantity}" ${sel}>${v.name} (Stock: ${v.quantity})</option>`;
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
            preview.innerHTML = '<span class="badge bg-warning text-dark"><i class="bi bi-arrow-repeat me-1"></i> ' + qty + ' ' + subUnit + ' = ' + totalBase + ' ' + baseUnit + ' stock se deduct honge</span>';
        } else {
            preview.innerHTML = '<span class="text-muted"><i class="bi bi-box me-1"></i> ' + qty + ' ' + baseUnit + ' deduct honge</span>';
        }
    }

    function bindRowEvents(row) {
        var productSelect = row.querySelector('.product-select');
        var unitSelect = row.querySelector('.unit-select');
        var qtyInput = row.querySelector('.qty');
        var priceInput = row.querySelector('.price');
        var removeBtn = row.querySelector('.remove-item');

        productSelect.addEventListener('change', function() {
            var opt = this.options[this.selectedIndex];
            updateUnitOptions(row);
            if (opt && opt.value) {
                var basePrice = parseFloat(opt.dataset.basePrice) || 0;
                priceInput.value = basePrice;
            }
            updateRowPreview(row);
            calculateTotal();
        });

        var variantSelectEl = row.querySelector('.variant-select');
        if (variantSelectEl) {
            variantSelectEl.addEventListener('change', function() {
                var chosen = this.options[this.selectedIndex];
                if (chosen && chosen.value) {
                    var price = parseFloat(chosen.getAttribute('data-selling-price')) || 0;
                    if (price > 0) priceInput.value = window.fmtNum(price);
                    var stock = chosen.getAttribute('data-variant-stock');
                    row.querySelector('.stock-preview').innerHTML = '<span class="badge bg-info text-dark"><i class="bi bi-box-seam me-1"></i> ' + chosen.textContent + '</span>';
                }
                calculateTotal();
            });
        }

        unitSelect.addEventListener('change', function() {
            var opt = productSelect.options[productSelect.selectedIndex];
            if (opt && opt.value) {
                var basePrice = parseFloat(opt.dataset.basePrice) || 0;
                var subPrice = parseFloat(opt.dataset.subPrice) || 0;
                var subUnit = opt.dataset.subUnit || '';
                if (subUnit && this.value.toLowerCase() === subUnit.toLowerCase()) {
                    priceInput.value = subPrice > 0 ? subPrice : (basePrice * (parseFloat(opt.dataset.factor) || 1));
                } else {
                    priceInput.value = basePrice;
                }
            }
            updateRowPreview(row);
            calculateTotal();
        });

        qtyInput.addEventListener('input', function() {
            updateRowPreview(row);
            calculateTotal();
        });

        priceInput.addEventListener('input', calculateTotal);

        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                var allRows = itemsContainer.querySelectorAll('.sale-item-row');
                if (allRows.length > 1) {
                    row.remove();
                    calculateTotal();
                    toggleRemoveButtons();
                }
            });
        }
    }

    function toggleRemoveButtons() {
        var allRows = itemsContainer.querySelectorAll('.sale-item-row');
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
    var existingRows = itemsContainer.querySelectorAll('.sale-item-row');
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
        var firstRow = itemsContainer.querySelector('.sale-item-row');
        var newRow = firstRow.cloneNode(true);
        var select = newRow.querySelector('.product-select');
        var unitSelect = newRow.querySelector('.unit-select');
        var qtyInput = newRow.querySelector('.qty');
        var priceInput = newRow.querySelector('.price');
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
        priceInput.name = 'items[' + itemIndex + '][price]';
        priceInput.value = '';
        newRow.querySelector('.row-total').textContent = '0.00';
        newRow.querySelector('.row-total-input').value = '0';
        newRow.querySelector('.row-total-input').name = 'items[' + itemIndex + '][total]';
        preview.textContent = '';

        itemsContainer.appendChild(newRow);
        bindRowEvents(newRow);
        itemIndex++;
        toggleRemoveButtons();
        calculateTotal();
    });

    discountInput.addEventListener('input', calculateTotal);
    taxInput.addEventListener('input', calculateTotal);
    paidInput.addEventListener('input', calculateTotal);
})();
</script>
@endpush
