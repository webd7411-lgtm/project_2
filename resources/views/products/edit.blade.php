@extends('admin.layouts.app')

@section('title', 'Edit Product')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Product: {{ $product->name }}</h5>
            <a href="{{ route('admin.products.index') }}" class="btn btn-dark btn-sm fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Back to Products
            </a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $product->name) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Barcode</label>
                        <input type="text" name="barcode" class="form-control @error('barcode') is-invalid @enderror" value="{{ old('barcode', $product->barcode) }}">
                        @error('barcode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Image</label>
                        <input type="file" name="image" class="form-control @error('image') is-invalid @enderror" accept="image/*">
                        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @if($product->image_path)
                            <div class="mt-2">
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="img-thumbnail" style="max-height: 70px;">
                            </div>
                        @endif
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Product Type <span class="text-danger">*</span></label>
                        <select name="product_type" id="productTypeSelect" class="form-select">
                            <option value="normal" {{ old('product_type', $product->product_type ?? 'normal') == 'normal' ? 'selected' : '' }}>Normal Product</option>
                            <option value="set" {{ old('product_type', $product->product_type) == 'set' ? 'selected' : '' }}>Set / Bundle Product (sets + loose pieces)</option>
                            <option value="volume" {{ old('product_type', $product->product_type) == 'volume' ? 'selected' : '' }}>Volume-Based Product (Volume 24, 25...)</option>
                        </select>
                        <small class="text-muted">Set = 1 set me kai pieces. Volume = har volume ka apna stock.</small>
                    </div>
                    <div class="col-md-4 mb-3" id="setSizeWrap" style="display:none;">
                        <label class="form-label fw-bold">Pieces per Set <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">1 Set =</span>
                            <input type="number" step="1" min="1" name="pieces_per_set" id="piecesPerSet" class="form-control" value="{{ old('pieces_per_set', $product->conversion_factor ?: 8) }}">
                            <span class="input-group-text">pieces</span>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Brand</label>
                        <select name="brand_id" class="form-select @error('brand_id') is-invalid @enderror">
                            <option value="">Select Brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                        @error('brand_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Fabric</label>
                        <input type="text" name="fabric" class="form-control @error('fabric') is-invalid @enderror" value="{{ old('fabric', $product->fabric) }}" placeholder="Cotton, Silk, etc.">
                        @error('fabric') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Size</label>
                        <input type="text" name="size" class="form-control @error('size') is-invalid @enderror" value="{{ old('size', $product->size) }}">
                        @error('size') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Color</label>
                        <input type="text" name="color" class="form-control @error('color') is-invalid @enderror" value="{{ old('color', $product->color) }}">
                        @error('color') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Base Unit (Sabse Choti Ikai) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <select name="unit" id="unitSelect" class="form-select @error('unit') is-invalid @enderror">
                                <option value="pc" {{ old('unit', $product->unit ?? 'pc') == 'pc' ? 'selected' : '' }}>Piece (pc / suit)</option>
                                <option value="gaz" {{ old('unit', $product->unit) == 'gaz' ? 'selected' : '' }}>Gaz (Guz / Yard)</option>
                                <option value="meter" {{ old('unit', $product->unit) == 'meter' ? 'selected' : '' }}>Meter (m)</option>
                                <option value="kg" {{ old('unit', $product->unit) == 'kg' ? 'selected' : '' }}>Kilogram (kg)</option>
                                <option value="pkt" {{ old('unit', $product->unit) == 'pkt' ? 'selected' : '' }}>Packet (pkt)</option>
                                <option value="box" {{ old('unit', $product->unit) == 'box' ? 'selected' : '' }}>Box / Dabba</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Single Base Unit Purchase Price <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rs</span>
                            <input type="number" step="0.01" min="0" name="purchase_price" id="purchase_price" class="form-control @error('purchase_price') is-invalid @enderror" value="{{ old('purchase_price', $product->purchase_price) }}" required>
                            <span class="input-group-text" id="lblBaseUnitPurchase">/ pc</span>
                        </div>
                        @error('purchase_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Single Base Unit Selling Price <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rs</span>
                            <input type="number" step="0.01" min="0" name="selling_price" id="selling_price" class="form-control @error('selling_price') is-invalid @enderror" value="{{ old('selling_price', $product->selling_price) }}" required>
                            <span class="input-group-text" id="lblBaseUnitSell">/ pc</span>
                        </div>
                        @error('selling_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Discount</label>
                        <input type="number" step="0.01" min="0" name="discount" class="form-control @error('discount') is-invalid @enderror" value="{{ old('discount', $product->discount) }}">
                        @error('discount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Current Stock (Base Unit) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity', $product->quantity) }}" required>
                            <span class="input-group-text" id="lblBaseUnitStock">pc</span>
                        </div>
                        @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Min Stock Alert</label>
                        <input type="number" step="0.01" min="0" name="min_stock_alert" class="form-control @error('min_stock_alert') is-invalid @enderror" value="{{ old('min_stock_alert', $product->min_stock_alert) }}">
                        @error('min_stock_alert') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="1">{{ old('description', $product->description) }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Volume-Based Product Section -->
                <div class="card border-primary mb-3" id="volumeSection" style="display:none;">
                    <div class="card-header bg-primary text-white py-2">
                        <i class="bi bi-collection me-1"></i> Volumes (har volume ka alag SKU, price aur stock)
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">Har volume ki apni purchase/selling price aur apna stock. Editing opening qty aapka stock correct kar dega (ledger me record hoga).</p>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-2">
                                <thead>
                                    <tr>
                                        <th style="min-width:150px">Volume Name</th>
                                        <th style="min-width:120px">SKU / Barcode</th>
                                        <th style="min-width:110px">Purchase</th>
                                        <th style="min-width:110px">Selling</th>
                                        <th style="min-width:90px">Stock Qty</th>
                                        <th style="min-width:80px">Min Alert</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="volumeRows"></tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addVolumeRow"><i class="bi bi-plus-circle me-1"></i> Add Volume</button>
                    </div>
                </div>

                <!-- Unit Packaging / Multi-Unit Section (Moved to Bottom / Aakhir me) -->
                <div class="card bg-light border-primary mb-3" id="multiUnitCard">
                    <div class="card-body">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="hasSubUnitToggle" {{ old('sub_unit', $product->sub_unit) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold text-primary" for="hasSubUnitToggle">
                                <i class="bi bi-layers me-1"></i> Multi-Unit / Packaging Enable karein (e.g. Set, Carton, Thaan, Dozen)
                            </label>
                        </div>
                        <p class="small text-muted mb-3">Agar aap ye item Thaan, Set, Roll ya Carton me khareedte ya bechte hain (aur sath loose pc/gaz bhi bechte hain), to ye on karein.</p>

                        <div id="subUnitFields" style="{{ old('sub_unit', $product->sub_unit) ? '' : 'display: none;' }}">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Packaging / Sub-Unit Name</label>
                                    <input type="text" name="sub_unit" id="sub_unit" class="form-control" value="{{ old('sub_unit', $product->sub_unit) }}" placeholder="e.g. Thaan, Roll, Set, Carton, Box">
                                    <div class="mt-1 d-flex flex-wrap gap-1">
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px" onclick="setSubUnit('Thaan', 40)">Thaan (40 gaz)</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px" onclick="setSubUnit('Roll', 50)">Roll (50 m)</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px" onclick="setSubUnit('Set', 10)">Set (10 pcs)</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px" onclick="setSubUnit('Carton', 24)">Carton (24 pcs)</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px" onclick="setSubUnit('Bundle', 12)">Bundle</button>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Conversion Factor</label>
                                    <div class="input-group">
                                        <span class="input-group-text">1 <span id="lblSubUnit">Set</span> =</span>
                                        <input type="number" step="0.01" min="0.01" name="conversion_factor" id="conversion_factor" class="form-control" value="{{ old('conversion_factor', $product->conversion_factor ?: 10) }}">
                                        <span class="input-group-text" id="lblBaseUnit">pc</span>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Full Pack Selling Price</label>
                                    <input type="number" step="0.01" min="0" name="sub_unit_price" id="sub_unit_price" class="form-control" value="{{ old('sub_unit_price', $product->sub_unit_price) }}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Full Pack Purchase Cost</label>
                                    <input type="number" step="0.01" min="0" name="sub_unit_purchase_price" id="sub_unit_purchase_price" class="form-control" value="{{ old('sub_unit_purchase_price', $product->sub_unit_purchase_price) }}">
                                </div>
                                <div class="col-md-8 mb-3 d-flex align-items-center">
                                    <div class="alert alert-info py-2 px-3 mb-0 w-100 small" id="unitPreview">
                                        <i class="bi bi-info-circle me-1"></i> Example: POS par aap pura Set/Thaan bhi bech sakenge aur Single Pc/Gaz bhi.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-warning px-4"><i class="bi bi-save me-1"></i> Update Product</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $variantData = $product->variants->map(function ($v) {
        return [
            'id' => $v->id,
            'name' => $v->name,
            'sku' => $v->sku,
            'barcode' => $v->barcode,
            'purchase_price' => (float) $v->purchase_price,
            'selling_price' => (float) $v->selling_price,
            'quantity' => (float) $v->quantity,
            'min_stock_alert' => (float) $v->min_stock_alert,
        ];
    })->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('hasSubUnitToggle');
    const fields = document.getElementById('subUnitFields');
    const unitSelect = document.getElementById('unitSelect');
    const subUnitInput = document.getElementById('sub_unit');
    const factorInput = document.getElementById('conversion_factor');
    const sellPrice = document.getElementById('selling_price');
    const subPrice = document.getElementById('sub_unit_price');
    const lblBaseUnit = document.getElementById('lblBaseUnit');
    const lblBaseUnitPurchase = document.getElementById('lblBaseUnitPurchase');
    const lblBaseUnitSell = document.getElementById('lblBaseUnitSell');
    const lblBaseUnitStock = document.getElementById('lblBaseUnitStock');
    const lblSubUnit = document.getElementById('lblSubUnit');
    const preview = document.getElementById('unitPreview');

    function updateLabels() {
        const base = unitSelect.value || 'pc';
        lblBaseUnit.textContent = base;
        lblBaseUnitPurchase.textContent = '/ ' + base;
        lblBaseUnitSell.textContent = '/ ' + base;
        lblBaseUnitStock.textContent = base;

        const sub = subUnitInput.value.trim() || 'Pack';
        lblSubUnit.textContent = sub;

        const factor = parseFloat(factorInput.value) || 1;
        const singleP = parseFloat(sellPrice.value) || 0;
        const setP = parseFloat(subPrice.value) || (singleP * factor);

        preview.innerHTML = `<i class="bi bi-info-circle me-1"></i> <strong>Hisab:</strong> 1 ${sub} = ${window.fmtQty(factor)} ${base}. Agar pura ${sub} becha to <strong>Rs. ${window.fmtNum(setP)}</strong> lagega aur stock se <strong>${window.fmtQty(factor)} ${base}</strong> kam honge.`;
    }

    window.setSubUnit = function(name, factor) {
        subUnitInput.value = name;
        factorInput.value = factor;
        updateLabels();
    };

    toggle.addEventListener('change', function() {
        fields.style.display = this.checked ? 'block' : 'none';
        if (!this.checked) {
            subUnitInput.value = '';
            subPrice.value = '';
        } else if (!subUnitInput.value) {
            subUnitInput.value = 'Set';
        }
        updateLabels();
    });

    unitSelect.addEventListener('change', updateLabels);
    subUnitInput.addEventListener('input', updateLabels);
    factorInput.addEventListener('input', updateLabels);
    sellPrice.addEventListener('input', updateLabels);
    subPrice.addEventListener('input', updateLabels);

    updateLabels();

    // ===== Product type: normal / set / volume =====
    var typeSelect = document.getElementById('productTypeSelect');
    var setWrap = document.getElementById('setSizeWrap');
    var volumeSection = document.getElementById('volumeSection');
    var multiUnitCard = document.getElementById('multiUnitCard');
    var volumeRows = document.getElementById('volumeRows');
    var qtyInput = document.querySelector('input[name="quantity"]');
    var qtyWrap = qtyInput ? qtyInput.closest('.col-md-4') : null;
    var volumeIndex = 0;
    var existingVariants = @json($variantData);

    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    function addVolumeRow(data) {
        data = data || {};
        var idx = volumeIndex++;
        var tr = document.createElement('tr');
        tr.className = 'volume-row';
        tr.innerHTML =
            '<td><input type="hidden" name="variants[' + idx + '][id]" value="' + esc(data.id) + '">' +
            '<input type="text" name="variants[' + idx + '][name]" class="form-control form-control-sm" placeholder="Volume 24" value="' + esc(data.name) + '" required></td>' +
            '<td><input type="text" name="variants[' + idx + '][sku]" class="form-control form-control-sm" value="' + esc(data.sku) + '"></td>' +
            '<td><input type="number" step="0.01" min="0" name="variants[' + idx + '][purchase_price]" class="form-control form-control-sm" value="' + esc(data.purchase_price) + '"></td>' +
            '<td><input type="number" step="0.01" min="0" name="variants[' + idx + '][selling_price]" class="form-control form-control-sm" value="' + esc(data.selling_price) + '"></td>' +
            '<td><input type="number" step="0.01" min="0" name="variants[' + idx + '][quantity]" class="form-control form-control-sm" value="' + esc(data.quantity != null ? data.quantity : 0) + '"></td>' +
            '<td><input type="number" step="0.01" min="0" name="variants[' + idx + '][min_stock_alert]" class="form-control form-control-sm" value="' + esc(data.min_stock_alert != null ? data.min_stock_alert : 0) + '"></td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-volume"><i class="bi bi-trash"></i></button></td>';
        volumeRows.appendChild(tr);
        tr.querySelector('.remove-volume').addEventListener('click', function () { tr.remove(); });
    }

    function applyProductType() {
        var type = typeSelect.value;
        setWrap.style.display = type === 'set' ? '' : 'none';
        volumeSection.style.display = type === 'volume' ? '' : 'none';
        multiUnitCard.style.display = type === 'normal' ? '' : 'none';

        if (qtyWrap && qtyInput) {
            qtyWrap.style.display = type === 'volume' ? 'none' : '';
            qtyInput.disabled = type === 'volume';
        }

        if (type === 'set') {
            if (!subUnitInput.value) subUnitInput.value = 'Set';
            var pps = document.getElementById('piecesPerSet');
            if (pps) { factorInput.value = pps.value; updateLabels(); }
        }

        if (type === 'volume' && !volumeRows.querySelector('.volume-row')) {
            if (existingVariants.length) {
                existingVariants.forEach(function (v) { addVolumeRow(v); });
            } else {
                addVolumeRow();
                addVolumeRow();
            }
        }
    }

    document.getElementById('addVolumeRow')?.addEventListener('click', function () { addVolumeRow(); });
    document.getElementById('piecesPerSet')?.addEventListener('input', function () { factorInput.value = this.value; updateLabels(); });
    typeSelect.addEventListener('change', applyProductType);
    applyProductType();
});
</script>
@endpush
