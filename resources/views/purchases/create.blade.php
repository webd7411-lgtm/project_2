@extends('admin.layouts.app')

@section('title', 'New Purchase')

@push('styles')
<style>.item-row { background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 12px; border: 1px solid #e9ecef; }</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-cart-plus me-2"></i>New Purchase (Kharidari)</h5>
            <a href="{{ route('admin.purchases.index') }}" class="btn btn-light btn-sm fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Back to Purchases
            </a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.purchases.store') }}" method="POST" id="purchaseForm">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Purchase Number</label>
                        <input type="text" name="purchase_number" class="form-control" value="{{ $purchaseNumber }}" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Supplier Invoice #</label>
                        <input type="text" name="supplier_invoice_no" class="form-control" value="{{ old('supplier_invoice_no') }}" placeholder="Vendor ka bill number">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Supplier <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <select name="supplier_id" id="supplier_id" class="form-select" required>
                                <option value="">Select Supplier</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickSupplierModal" title="Add New Supplier / Vendor">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Warehouse / Godam</label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">Main Shop / Counter</option>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}" {{ old('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                    </div>
                </div>

                <h6 class="mt-3 fw-bold text-dark"><i class="bi bi-boxes me-1"></i> Purchase Items (Pcs / Sets / Gaz)</h6>
                <div id="itemsContainer">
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
                </div>
                <button type="button" class="btn btn-sm btn-success mt-2" id="addItem"><i class="bi bi-plus-circle me-1"></i> Add Another Item</button>

                <div class="row mt-4">
                    <div class="col-md-4 offset-md-8">
                        <div class="card bg-light border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2 fs-5">
                                    <strong>Total Bill:</strong>
                                    <strong class="text-primary">Rs. <span id="totalCost">0.00</span></strong>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Bill Discount (Rs)</label>
                                    <input type="number" step="0.01" min="0" name="discount" id="purchase_discount" class="form-control" value="{{ old('discount', 0) }}">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Paid Amount (Rs)</label>
                                    <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="form-control" value="0">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Payment Account (Khatay)</label>
                                    <select name="account_id" id="account_id" class="form-select">
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" style="font-size: 11px;">Agar paid amount 0 se zyada ho to is account se adaigi hogi</small>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Payment Status</label>
                                    <select name="payment_status" id="payment_status" class="form-select">
                                        <option value="Paid">Paid (Poora Ada)</option>
                                        <option value="Partial">Partial (Baqaya)</option>
                                        <option value="Due" selected>Due (Baqaya / Udhaar)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="total_cost" id="totalCostInput">
                <button type="submit" class="btn btn-primary px-4 py-2 mt-3" id="saveBtn"><i class="bi bi-save me-1"></i> Save Purchase</button>
                <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-secondary mt-3 ms-2">Cancel</a>
            </form>
        </div>
    </div>
</div>

<!-- Quick Supplier Modal -->
<div class="modal fade" id="quickSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h6 class="modal-title mb-0"><i class="bi bi-truck text-primary me-2"></i> Add New Supplier / Vendor</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="quickSupplierForm" onsubmit="saveQuickSupplier(event)">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Vendor / Company Name <span class="text-danger">*</span></label>
                        <input type="text" id="quick_supplier_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Phone / Mobile</label>
                            <input type="text" id="quick_supplier_phone" class="form-control form-control-sm" placeholder="03xx-xxxxxxx">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Opening Payable (Rs)</label>
                            <input type="number" step="0.01" min="0" id="quick_supplier_balance" class="form-control form-control-sm" value="0.00">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Address / Location</label>
                        <textarea id="quick_supplier_address" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold" id="quickSupplierSaveBtn">
                        <i class="bi bi-check2-circle me-1"></i> Save Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var itemIndex = 1;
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
            total += rowTotal;
            row.querySelector('.row-total').textContent = window.fmtNum(rowTotal);

            // Update stock preview text
            var prodSelect = row.querySelector('.product-select');
            var selectedOpt = prodSelect.options[prodSelect.selectedIndex];
            var unitSelect = row.querySelector('.unit-select');
            var preview = row.querySelector('.stock-preview');

            if (selectedOpt && selectedOpt.value) {
                var baseUnit = selectedOpt.getAttribute('data-base-unit') || 'pc';
                var subUnit = selectedOpt.getAttribute('data-sub-unit') || '';
                var factor = parseFloat(selectedOpt.getAttribute('data-factor')) || 1;
                var chosenUnit = unitSelect.value;

                var isSub = subUnit && chosenUnit.toLowerCase() === subUnit.toLowerCase();
                var addedBase = isSub ? (qty * factor) : qty;

                preview.innerHTML = `<span class="badge bg-info text-dark"><i class="bi bi-plus-lg"></i> Stock addition: <strong>${addedBase} ${baseUnit}</strong></span>` + 
                    (isSub ? ` <small class="text-muted">(${qty} ${subUnit} × ${factor} ${baseUnit})</small>` : '');
            } else {
                preview.innerHTML = '';
            }
        });

        var discountEl = document.getElementById('purchase_discount');
        var billDiscount = discountEl ? (parseFloat(discountEl.value) || 0) : 0;
        var payable = Math.max(0, total - billDiscount);
        document.getElementById('totalCost').textContent = window.fmtNum(payable);
        document.getElementById('totalCostInput').value = payable.toFixed(2);
        total = payable;

        var paid = parseFloat(paidAmount.value) || 0;
        if (paid <= 0) paymentStatus.value = 'Due';
        else if (paid >= total && total > 0) paymentStatus.value = 'Paid';
        else paymentStatus.value = 'Partial';
    }

    function updateRemoveButtons() {
        var rows = itemsContainer.querySelectorAll('.item-row');
        var btns = itemsContainer.querySelectorAll('.remove-item');
        btns.forEach(function(btn) {
            btn.classList.toggle('d-none', rows.length <= 1);
        });
    }

    function updateVariantOptions(row) {
        var prodSelect = row.querySelector('.product-select');
        var variantSelect = row.querySelector('.variant-select');
        if (!variantSelect) return;

        var opt = prodSelect.options[prodSelect.selectedIndex];
        var variants = [];

        if (opt && opt.value && opt.getAttribute('data-variants')) {
            try { variants = JSON.parse(opt.getAttribute('data-variants')) || []; } catch (e) { variants = []; }
        }

        if (opt && opt.value && opt.getAttribute('data-product-type') === 'volume') {
            var html = '<option value="">Select Volume</option>';
            variants.forEach(function(v) {
                html += `<option value="${v.id}" data-purchase-price="${v.purchase_price}">${v.name} (Stock: ${v.quantity})</option>`;
            });
            variantSelect.innerHTML = html;
            variantSelect.style.display = '';
        } else {
            variantSelect.innerHTML = '';
            variantSelect.style.display = 'none';
        }
    }

    function updateRowUnits(row) {
        var prodSelect = row.querySelector('.product-select');
        var unitSelect = row.querySelector('.unit-select');
        var costInput = row.querySelector('.cost-price');
        var opt = prodSelect.options[prodSelect.selectedIndex];

        updateVariantOptions(row);

        if (!opt || !opt.value) {
            unitSelect.innerHTML = '<option value="pc">Piece (pc)</option>';
            return;
        }

        var baseUnit = opt.getAttribute('data-base-unit') || 'pc';
        var subUnit = opt.getAttribute('data-sub-unit') || '';
        var basePrice = parseFloat(opt.getAttribute('data-base-price')) || 0;
        var subCost = parseFloat(opt.getAttribute('data-sub-cost')) || 0;
        var factor = parseFloat(opt.getAttribute('data-factor')) || 1;
        var isVolume = opt.getAttribute('data-product-type') === 'volume';

        var html = `<option value="${baseUnit}">${baseUnit} (Single)</option>`;
        if (!isVolume && subUnit && factor > 1) {
            html += `<option value="${subUnit}">${subUnit} (Pack of ${factor} ${baseUnit})</option>`;
        }
        unitSelect.innerHTML = html;

        // Set default price
        costInput.value = window.fmtNum(basePrice);
    }

    document.getElementById('addItem').addEventListener('click', function() {
        var div = document.createElement('div');
        div.className = 'item-row';
        div.innerHTML = `
            <div class="row g-2 align-items-center">
                <div class="col-md-4">
                    <label class="form-label small mb-1 fw-bold">Product <span class="text-danger">*</span></label>
                    <select name="items[${itemIndex}][product_id]" class="form-select form-select-sm product-select" required>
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
                    <select name="items[${itemIndex}][variant_id]" class="form-select form-select-sm variant-select mt-1" style="display:none;"></select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Unit <span class="text-danger">*</span></label>
                    <select name="items[${itemIndex}][unit]" class="form-select form-select-sm unit-select">
                        <option value="pc">Piece (pc)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Quantity <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="items[${itemIndex}][quantity]" class="form-control form-control-sm qty" min="0.01" value="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Cost Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="items[${itemIndex}][cost_price]" class="form-control form-control-sm cost-price" min="0" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-1 fw-bold">Total</label>
                    <div class="fw-bold text-dark pt-1 small row-total">0.00</div>
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-item mt-3"><i class="bi bi-trash"></i></button>
                </div>
            </div>
            <div class="small text-muted mt-1 stock-preview"></div>
        `;
        itemsContainer.appendChild(div);
        itemIndex++;
        updateRemoveButtons();
        attachEvents(div);
    });

    function attachEvents(row) {
        row.querySelector('.remove-item').addEventListener('click', function() {
            if (itemsContainer.querySelectorAll('.item-row').length > 1) {
                row.remove();
                updateRemoveButtons();
                calculateTotal();
            }
        });

        row.querySelector('.product-select').addEventListener('change', function() {
            updateRowUnits(row);
            calculateTotal();
        });

        var variantSelectEl = row.querySelector('.variant-select');
        if (variantSelectEl) {
            variantSelectEl.addEventListener('change', function() {
                var chosen = this.options[this.selectedIndex];
                if (chosen && chosen.value) {
                    var price = parseFloat(chosen.getAttribute('data-purchase-price')) || 0;
                    if (price > 0) row.querySelector('.cost-price').value = window.fmtNum(price);
                }
                calculateTotal();
            });
        }

        row.querySelector('.unit-select').addEventListener('change', function() {
            var prodSelect = row.querySelector('.product-select');
            var opt = prodSelect.options[prodSelect.selectedIndex];
            if (opt && opt.value) {
                var subUnit = opt.getAttribute('data-sub-unit') || '';
                var basePrice = parseFloat(opt.getAttribute('data-base-price')) || 0;
                var subCost = parseFloat(opt.getAttribute('data-sub-cost')) || 0;

                if (subUnit && this.value.toLowerCase() === subUnit.toLowerCase()) {
                    row.querySelector('.cost-price').value = window.fmtNum(subCost);
                } else {
                    row.querySelector('.cost-price').value = window.fmtNum(basePrice);
                }
            }
            calculateTotal();
        });

        row.querySelector('.qty').addEventListener('input', calculateTotal);
        row.querySelector('.cost-price').addEventListener('input', calculateTotal);
    }

    document.querySelectorAll('.item-row').forEach(attachEvents);
    paidAmount.addEventListener('input', calculateTotal);
    var discountField = document.getElementById('purchase_discount');
    if (discountField) discountField.addEventListener('input', calculateTotal);
    updateRemoveButtons();
    calculateTotal();
})();

window.saveQuickSupplier = function(e) {
    e.preventDefault();
    var btn = document.getElementById('quickSupplierSaveBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    fetch('{{ route('admin.suppliers.store') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            name: document.getElementById('quick_supplier_name').value,
            phone: document.getElementById('quick_supplier_phone').value,
            balance: document.getElementById('quick_supplier_balance').value || 0,
            address: document.getElementById('quick_supplier_address').value
        })
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Save Vendor';
        if (res.success && res.supplier) {
            var sel = document.getElementById('supplier_id');
            var opt = new Option(res.supplier.name, res.supplier.id, true, true);
            sel.add(opt);
            var modal = bootstrap.Modal.getInstance(document.getElementById('quickSupplierModal'));
            if (modal) modal.hide();
            document.getElementById('quickSupplierForm').reset();
            alert('Vendor successfully added and selected!');
        } else {
            alert('Error: ' + (res.message || 'Could not save vendor'));
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Save Vendor';
        alert('Server error while saving vendor.');
    });
};
</script>
@endpush
