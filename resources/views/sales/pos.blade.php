@extends('admin.layouts.app')

@section('title', 'POS Sales')

@push('styles')
<style>
/* POS Root Layout */
.pos-container { 
    display: flex; 
    gap: 16px; 
    align-items: flex-start; 
    width: 100%; 
    max-width: 100%; 
}
.pos-products { 
    flex: 1; 
    min-width: 0; 
    max-width: 100%; 
    padding-right: 4px; 
}
.pos-cart { 
    width: 440px !important; 
    position: sticky; 
    top: 12px; 
    align-self: flex-start; 
    z-index: 10; 
    padding: 0 !important; 
    background: transparent !important; 
    box-shadow: none !important; 
}

/* Fix Horizontal Scroll on Product Grid */
#productGrid.row {
    display: flex !important;
    flex-wrap: wrap !important;
    margin-left: -6px !important;
    margin-right: -6px !important;
    width: auto !important;
}
#productGrid .product-item {
    padding-left: 6px !important;
    padding-right: 6px !important;
    margin-bottom: 12px !important;
}

/* Category Filter Bar */
.category-filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    margin-bottom: 14px;
}
.cat-filter-btn {
    border-radius: 20px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    padding: 4px 12px !important;
    transition: all 0.15s ease;
}

/* Product Card Styling */
.pos-product-card { 
    cursor: pointer; 
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); 
    border-radius: 10px; 
    border: 1px solid #e2e8f0; 
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.pos-product-card:hover { 
    border-color: #0d6efd; 
    transform: translateY(-2px); 
    box-shadow: 0 6px 16px rgba(13,110,253,0.12); 
}

#searchProduct { 
    width: 100%; 
    padding: 10px 14px; 
    border: 1.5px solid #dee2e6; 
    border-radius: 8px; 
    font-size: 14px; 
    margin-bottom: 10px; 
}
#searchProduct:focus { 
    border-color: #0d6efd; 
    outline: none; 
    box-shadow: 0 0 0 2px rgba(13,110,253,0.15); 
}

/* Cart Styles */
.pos-cart .card { 
    border-radius: 12px; 
    border: 1px solid #e2e8f0; 
    box-shadow: 0 4px 15px rgba(0,0,0,0.06); 
    background: #ffffff; 
    overflow: hidden; 
}

/* Product Modal: No backdrop blur so products behind stay visible */
#productQtyModal .modal-backdrop,
.modal-backdrop {
    background: transparent !important;
    opacity: 0 !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
}
.pos-cart .card-header { padding: 10px 14px; font-size: 14px; }
.cart-scroll-area { 
    max-height: 270px; 
    min-height: 90px; 
    overflow-y: auto; 
    scrollbar-width: thin; 
}
.cart-scroll-area::-webkit-scrollbar { width: 5px; }
.cart-scroll-area::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }

.cart-item { 
    display: block !important; 
    padding: 8px 10px !important; 
    border-bottom: 1px solid #f1f5f9; 
    transition: background-color 0.15s; 
}
.cart-item:last-child { border-bottom: none; }
.cart-item:hover { background-color: #f8fafc; }
.cart-line-edit { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 5px; }
.cart-line-edit .cart-field { display: flex; align-items: center; gap: 4px; margin: 0; font-size: 10px; color: #64748b; font-weight: 600; }
.cart-line-edit .form-control { width: 64px; height: 27px; padding: 2px 6px; font-size: 12px; }
.cart-line-edit .cart-field-rate .form-control { width: 84px; }
.cart-line-hint { font-size: 10px; color: #64748b; margin-left: auto; }
</style>
@endpush

@section('content')
<div class="container-fluid pos-container">
    <!-- Products Column -->
    <div class="pos-products">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0 fw-bold"><i class="bi bi-cart3 me-2 text-primary"></i>Point of Sale (POS)</h5>
            <span class="badge bg-primary px-3 py-1.5"><i class="bi bi-check-circle me-1"></i> Quick Counter</span>
        </div>

        <!-- Search Bar -->
        <input type="text" id="searchProduct" placeholder="Search product by name, barcode, fabric, or brand..." autocomplete="off">

        <!-- Category Filter Pills (Request #2) -->
        <div class="category-filter-bar">
            <button type="button" class="btn btn-sm btn-dark cat-filter-btn active" data-category="all" onclick="filterByCategory('all', this)">
                <i class="bi bi-grid-fill me-1"></i> All Products <span class="badge bg-secondary ms-1">{{ $products->count() }}</span>
            </button>
            @foreach($categories as $cat)
                @if($cat->products_count > 0)
                <button type="button" class="btn btn-sm btn-outline-secondary cat-filter-btn" data-category="{{ $cat->id }}" onclick="filterByCategory('{{ $cat->id }}', this)">
                    {{ $cat->name }} <span class="badge bg-light text-dark border ms-1">{{ $cat->products_count }}</span>
                </button>
                @endif
            @endforeach
        </div>

        <!-- Product Grid (Request #1: No horizontal scroll) -->
        <div class="row" id="productGrid">
            @forelse($products as $product)
            @php
                $baseUnit = $product->unit ?: 'pc';
                $subUnit = $product->sub_unit ?: '';
                $factor = (float)($product->conversion_factor ?: 1);
                $basePrice = (float)$product->selling_price;
                $subPrice = (float)($product->sub_unit_price ?: ($basePrice * $factor));
                $stock = (float)$product->shop_stock;
                $godownStock = (float)$product->godown_stock;
                $variantData = $product->activeVariants->map(function ($v) {
                    return [
                        'id' => $v->id,
                        'name' => $v->name,
                        'sku' => $v->sku,
                        'selling_price' => (float) $v->selling_price,
                        'quantity' => (float) $v->quantity,
                    ];
                })->values();
                // Volume products: card par base price nahi, volumes ki asal selling price dikhao.
                $volumePrices = $product->isVolume()
                    ? $product->activeVariants->map(function ($v) { return (float) $v->selling_price; })->filter(function ($price) { return $price > 0; })->values()
                    : collect();
                $cardPrice = $volumePrices->isNotEmpty() ? (float) $volumePrices->min() : $basePrice;
                $cardPriceMax = $volumePrices->isNotEmpty() ? (float) $volumePrices->max() : $basePrice;
            @endphp
            <div class="col-6 col-sm-6 col-md-4 col-xl-3 product-item" 
                 data-id="{{ $product->id }}"
                 data-category-id="{{ $product->category_id }}"
                 data-name="{{ strtolower($product->name) }}" 
                 data-barcode="{{ strtolower($product->barcode) }}"
                 data-fabric="{{ strtolower($product->fabric ?? '') }}">
                <div class="card pos-product-card h-100" 
                     onclick='openProductModal({
                         id: {{ $product->id }},
                         name: @json($product->name),
                         barcode: @json($product->barcode),
                         category_id: {{ $product->category_id ?? 0 }},
                         category_name: @json($product->category->name ?? ''),
                         brand_name: @json($product->brand->name ?? ''),
                         fabric: @json($product->fabric ?? ''),
                         size: @json($product->size ?? ''),
                         color: @json($product->color ?? ''),
                         base_unit: @json($baseUnit),
                         sub_unit: @json($subUnit),
                         conversion_factor: {{ $factor }},
                         base_price: {{ $basePrice }},
                         sub_price: {{ $subPrice }},
                         discount: {{ (float)$product->discount }},
                         stock: {{ $stock }},
                         godown_stock: {{ $godownStock }},
                         product_type: @json($product->product_type ?? 'normal'),
                         variants: @json($variantData),
                         stock_summary: @json($product->stock_summary)
                     })'>
                    <div class="card-body text-center p-2.5 d-flex flex-column justify-content-between">
                        <div>
                            <small class="text-dark fw-bold d-block text-truncate mb-1" title="{{ $product->name }}">{{ $product->name }}</small>
                            <div class="my-1">
                                <span class="text-primary fw-bold fs-6">Rs. {{ number_format($cardPrice, 2) }}@if($cardPriceMax > $cardPrice)<span class="text-muted fw-normal" style="font-size: 11px;"> &ndash; {{ number_format($cardPriceMax, 2) }}</span>@endif</span>
                                <small class="text-muted">/ {{ $baseUnit }}</small>
                            </div>
                            @if(!empty($subUnit) && $factor > 1)
                            <div class="small text-success fw-semibold mb-1" style="font-size: 11px;">
                                <i class="bi bi-box-seam"></i> {{ $subUnit }}: Rs. {{ number_format($subPrice, 2) }} <span class="text-muted">({{ fmt_qty($factor) }} {{ $baseUnit }})</span>
                            </div>
                            @endif
                            @if($product->isVolume())
                            <div class="small text-primary fw-semibold mb-1" style="font-size: 11px;">
                                <i class="bi bi-collection"></i> {{ $product->activeVariants->count() }} Volumes
                            </div>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top px-1">
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <span class="badge {{ $stock <= $product->min_stock_alert ? 'bg-danger' : 'bg-success' }}" style="font-size: 11px;" title="Dukan / Shop Counter Stock">
                                    Shop: {{ rtrim(rtrim(number_format($stock, 2), '0'), '.') }} {{ $baseUnit }}
                                </span>
                                @if($godownStock > 0)
                                <span class="badge bg-secondary" style="font-size: 10px;" title="Warehouse 1 (Godam) Stock">
                                    Godam: {{ rtrim(rtrim(number_format($godownStock, 2), '0'), '.') }}
                                </span>
                                @endif
                            </div>
                            <small class="text-muted text-truncate" style="max-width: 75px;" title="{{ $product->barcode }}">{{ $product->barcode }}</small>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-box-seam fs-1 d-block mb-2"></i>
                No products available.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Sale Cart Column -->
    <div class="pos-cart" id="posCartSection">
        <div class="card shadow-sm border-0">
            <!-- Header -->
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold small d-flex align-items-center gap-1">
                    <i class="bi bi-cart3 text-warning"></i> Sale Cart
                </span>
                <span class="badge bg-primary px-2 py-0.5" id="cartItemCount" style="font-size: 11px;">0 Items</span>
            </div>

            <div class="card-body p-3">
                <!-- Customer Selection -->
                <div class="mb-2">
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted py-1 px-2.5"><i class="bi bi-person"></i></span>
                        <select id="customer_id" class="form-select form-select-sm py-1.5" style="font-size: 13px;">
                            <option value="">Walk-in Customer</option>
                            @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone ?: 'No Phone' }})</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-primary btn-sm px-2.5" data-bs-toggle="modal" data-bs-target="#posCreateCustomerModal" title="Add Customer">
                            <i class="bi bi-person-plus-fill"></i>
                        </button>
                    </div>
                </div>

                <input type="hidden" id="warehouse_id" value="{{ $defaultWarehouse?->id ?? $warehouses->first()?->id ?? 1 }}">

                <!-- Cart Items Scrollable Area -->
                <div id="cartItems" class="cart-scroll-area border rounded bg-white mb-2.5"></div>

                <!-- Totals Summary -->
                <div class="bg-light rounded p-2.5 mb-2.5 border">
                    <div class="d-flex justify-content-between text-muted mb-1" style="font-size: 12px;">
                        <span>Subtotal:</span>
                        <span>Rs. <strong class="text-dark" id="subtotal">0.00</strong></span>
                    </div>
                    <div class="d-flex justify-content-between text-muted mb-1" style="font-size: 12px;">
                        <span>Discount:</span>
                        <span>- Rs. <strong class="text-danger" id="discountTotal">0.00</strong></span>
                    </div>
                    <div class="d-flex justify-content-between text-muted mb-1.5" style="font-size: 12px;">
                        <span>Tax:</span>
                        <span>Rs. <strong class="text-dark" id="tax">0.00</strong></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center bg-white px-2.5 py-1.5 rounded border">
                        <span class="fw-bold text-dark" style="font-size: 14px;">Payable Total:</span>
                        <span class="fw-bold text-success" style="font-size: 16px;">Rs. <span id="grandTotal">0.00</span></span>
                    </div>
                </div>

                <!-- Payment Details (Request #4: Only software accounts, Payment status removed) -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label text-muted mb-1" style="font-size: 11px;">Payment Method (Account)</label>
                        <select id="payment_method" class="form-select form-select-sm py-1 px-2 fw-semibold" style="font-size: 12px; height: 32px;">
                            @forelse($accounts as $acc)
                                <option value="{{ $acc->name }}" data-id="{{ $acc->id }}">{{ $acc->name }} @if($acc->bank_name && $acc->bank_name !== $acc->name)({{ $acc->bank_name }})@endif</option>
                            @empty
                                <option value="Cash in Hand (Counter)" data-id="">Cash in Hand (Counter)</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label text-muted mb-1" style="font-size: 11px;">Paid Amount (Rs)</label>
                        <input type="number" id="paid_amount" class="form-control form-control-sm py-1 px-2 fw-bold text-end" value="0" step="0.01" style="font-size: 13px; height: 32px;">
                    </div>
                </div>

                <!-- Complete & Print Action -->
                <button class="btn btn-success w-100 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-1.5" onclick="completeSale()" style="font-size: 14px; height: 38px;">
                    <i class="bi bi-check2-circle fs-6"></i> Complete & Print Bill
                </button>
                <div class="d-flex gap-2 mt-2">
                    <button class="btn btn-outline-warning py-1 flex-fill" onclick="holdSale()" style="font-size: 12px; height: 30px;">
                        <i class="bi bi-pause"></i> Hold
                    </button>
                    <button class="btn btn-outline-primary py-1 flex-fill" onclick="openHeldSales()" style="font-size: 12px; height: 30px;">
                        <i class="bi bi-inboxes"></i> Held <span class="badge bg-primary rounded-pill" id="heldCount">0</span>
                    </button>
                    <button class="btn btn-outline-danger py-1 flex-fill" onclick="clearCart()" style="font-size: 12px; height: 30px;">
                        <i class="bi bi-trash"></i> Clear
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- Product Configuration Modal (Qty, Price & Unit) -->
<!-- ============================================================== -->
<div class="modal fade" id="productQtyModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" data-bs-keyboard="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2.5 px-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-box-seam fs-5"></i>
                    <div>
                        <h6 class="modal-title mb-0 fw-bold" id="modalProdName">Product Name</h6>
                        <div class="d-flex align-items-center gap-2">
                            <small class="text-white-50" id="modalProdBarcode">ACP-00000</small>
                            <small class="badge bg-white bg-opacity-25 text-white" id="modalProdMeta" style="font-size: 10px; display: none;"></small>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <!-- Stock Info Banner -->
                <div class="d-flex justify-content-between align-items-center p-2 mb-3 rounded bg-light border">
                    <span class="small text-muted"><i class="bi bi-info-circle me-1"></i> Available Stock:</span>
                    <span class="badge bg-success fw-bold" id="modalStockBadge">0 pc</span>
                </div>

                <!-- Volume Selection (volume-based products) -->
                <div class="mb-3" id="modalVolumeSection" style="display: none;">
                    <label class="form-label small fw-bold mb-1 text-dark"><i class="bi bi-collection me-1 text-primary"></i> Select Volume</label>
                    <div class="d-flex flex-wrap gap-2" id="modalVolumeOptions"></div>
                    <small class="text-muted d-block mt-1" id="modalVolumeHelper"></small>
                </div>

                <!-- Unit Selection (if product has pack/sub-unit like Thaan, Set, Roll) -->
                <div class="mb-3" id="modalUnitSection">
                    <label class="form-label small fw-bold mb-1 text-dark"><i class="bi bi-layers me-1 text-primary"></i> Select Unit / Packaging</label>
                    <div class="d-flex gap-2" id="modalUnitOptions">
                        <!-- Populated dynamically via JS -->
                    </div>
                    <small class="text-muted d-block mt-1" id="modalUnitHelper"></small>
                </div>

                <!-- Quantity & Rate Row -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold mb-1">Quantity <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-2.5" onclick="adjustModalQty(-1)">-</button>
                            <input type="number" id="modalQtyInput" class="form-control text-center fw-bold fs-6" value="1" min="0.01" step="1" oninput="calculateModalTotal()">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-2.5" onclick="adjustModalQty(1)">+</button>
                            <span class="input-group-text small bg-light fw-bold" id="modalQtyUnitLabel">pc</span>
                        </div>
                        <!-- Quick Add Buttons -->
                        <div class="d-flex gap-1 mt-1.5" id="modalQuickAddButtons">
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(1)">1</button>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(2)">2</button>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(5)">5</button>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(10)">10</button>
                        </div>
                    </div>

                    <div class="col-6">
                        <label class="form-label small fw-bold mb-1">Rate / Price (Rs) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text small bg-light">Rs</span>
                            <input type="number" step="0.01" min="0" id="modalPriceInput" class="form-control text-end fw-bold fs-6" value="0.00" oninput="calculateModalTotal()">
                        </div>
                        <small class="text-muted d-block mt-1">Per <span id="modalRateUnitLabel">unit</span> rate</small>
                    </div>
                </div>

                <!-- Discount (optional) & Total Row -->
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold mb-1">Item Discount (Rs)</label>
                        <input type="number" step="0.01" min="0" id="modalDiscountInput" class="form-control form-control-sm text-end" value="0.00" oninput="calculateModalTotal()">
                    </div>
                    <div class="col-6 d-flex flex-column justify-content-end">
                        <div class="p-2 bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded d-flex justify-content-between align-items-center flex-wrap gap-1 acp-auto-grow-box" style="min-height: 38px; height: auto;">
                            <span class="fw-bold text-dark small" style="font-size: 11px;">Total:</span>
                            <span class="fw-bold text-primary text-break" style="font-size: 13.5px; line-height: 1.2;">Rs. <span id="modalTotalPreview">0.00</span></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4 fw-bold" id="modalAddToCartBtn" onclick="commitModalToCart()">
                    <i class="bi bi-cart-plus me-1"></i> Add to Cart (Enter)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Customer Creation Modal -->
<div class="modal fade" id="posCreateCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-person-plus text-primary me-2"></i> Add New Customer</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="posQuickCustomerForm" onsubmit="savePosQuickCustomer(event)">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" id="pos_cust_name" class="form-control form-control-sm" placeholder="Enter customer name" required autofocus>
                    </div>
                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Phone Number</label>
                            <input type="text" id="pos_cust_phone" class="form-control form-control-sm" placeholder="03XXXXXXXXX">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Opening Balance (Rs)</label>
                            <input type="number" step="0.01" id="pos_cust_balance" class="form-control form-control-sm" value="0.00">
                        </div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-bold mb-1">Address / Note</label>
                        <textarea id="pos_cust_address" class="form-control form-control-sm" rows="2" placeholder="Customer address..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold" id="btnSaveCustomer">
                        <i class="bi bi-check-lg me-1"></i> Save & Select
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="heldSalesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-inboxes text-warning me-2"></i> Held Sales</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2" style="max-height: 60vh; overflow-y: auto;">
                <div id="heldSalesList" class="text-center text-muted py-4">Loading...</div>
            </div>
        </div>
    </div>
</div>
<!-- Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="posLiveToast" class="toast align-items-center text-white bg-success border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="posLiveToastBody">
                <i class="bi bi-check-circle-fill me-2"></i> Sale completed successfully!
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var cart = [];
    var currentCategoryFilter = 'all';
    var activeModalProduct = null;
    var modalInstance = null;
    var isSubmittingSale = false;

    var cartItems = document.getElementById('cartItems');
    var subtotalEl = document.getElementById('subtotal');
    var discountTotalEl = document.getElementById('discountTotal');
    var grandTotalEl = document.getElementById('grandTotal');
    var cartItemCount = document.getElementById('cartItemCount');
    var searchInput = document.getElementById('searchProduct');
    var paidAmountInput = document.getElementById('paid_amount');
    var productQtyModalEl = document.getElementById('productQtyModal');

    // Toast Notification helper
    function showPosToast(message, isError) {
        var toastEl = document.getElementById('posLiveToast');
        var toastBody = document.getElementById('posLiveToastBody');
        if (!toastEl || !toastBody) {
            alert(message);
            return;
        }
        toastEl.className = 'toast align-items-center text-white border-0 shadow ' + (isError ? 'bg-danger' : 'bg-success');
        toastBody.innerHTML = '<i class="bi ' + (isError ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill') + ' me-2"></i> ' + message;
        var bsToast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 4000 });
        bsToast.show();
    }

    // ==========================================
    // 1. Category Filtering & Search Logic
    // ==========================================
    window.filterByCategory = function(catId, btn) {
        document.querySelectorAll('.cat-filter-btn').forEach(function(b) {
            b.classList.remove('btn-dark', 'active');
            b.classList.add('btn-outline-secondary');
        });
        if (btn) {
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-dark', 'active');
        }
        currentCategoryFilter = String(catId);
        applyProductFilters();
    };

    function applyProductFilters() {
        var q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        document.querySelectorAll('.product-item').forEach(function(el) {
            var name = (el.getAttribute('data-name') || '').toLowerCase();
            var barcode = (el.getAttribute('data-barcode') || '').toLowerCase();
            var fabric = (el.getAttribute('data-fabric') || '').toLowerCase();
            var catId = String(el.getAttribute('data-category-id') || '');

            var matchesSearch = (!q || name.indexOf(q) !== -1 || barcode.indexOf(q) !== -1 || fabric.indexOf(q) !== -1);
            var matchesCat = (currentCategoryFilter === 'all' || catId === currentCategoryFilter);

            el.style.display = (matchesSearch && matchesCat) ? '' : 'none';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyProductFilters);
        // Press Enter on search: if 1 match found, open its modal directly
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var visibleItems = Array.from(document.querySelectorAll('.product-item')).filter(function(el) {
                    return el.style.display !== 'none';
                });
                if (visibleItems.length === 1) {
                    var card = visibleItems[0].querySelector('.pos-product-card');
                    if (card) card.click();
                }
            }
        });
    }

    // =========================================================
    // 2. Product Modal: Qty, Price & Unit Selection
    // =========================================================
    window.openProductModal = function(prod) {
        activeModalProduct = prod;

        document.getElementById('modalProdName').textContent = prod.name;
        document.getElementById('modalProdBarcode').textContent = prod.barcode || 'NO-BARCODE';
        var stockSummary = 'Shop: ' + window.fmtQty(prod.stock || 0) + ' ' + prod.base_unit;
        if (prod.godown_stock && prod.godown_stock > 0) {
            stockSummary += ' | Godam: ' + window.fmtQty(prod.godown_stock) + ' ' + prod.base_unit;
        }
        document.getElementById('modalStockBadge').textContent = stockSummary;

        // Display subtle metadata if product has fabric / brand / color
        var metaEl = document.getElementById('modalProdMeta');
        if (metaEl) {
            var metaParts = [];
            if (prod.brand_name) metaParts.push(prod.brand_name);
            if (prod.fabric) metaParts.push(prod.fabric);
            if (prod.color) metaParts.push(prod.color);
            if (prod.size) metaParts.push(prod.size);
            if (metaParts.length > 0) {
                metaEl.textContent = metaParts.join(' • ');
                metaEl.style.display = 'inline-block';
            } else {
                metaEl.style.display = 'none';
            }
        }

        // Default Unit setup
        activeModalProduct.selectedUnit = prod.base_unit;
        activeModalProduct.currentPrice = prod.base_price;
        activeModalProduct.selectedVariantId = null;
        activeModalProduct.selectedVariantName = '';

        var unitSection = document.getElementById('modalUnitSection');
        var unitOptions = document.getElementById('modalUnitOptions');
        var unitHelper = document.getElementById('modalUnitHelper');
        var volumeSection = document.getElementById('modalVolumeSection');
        var volumeOptions = document.getElementById('modalVolumeOptions');
        var volumeHelper = document.getElementById('modalVolumeHelper');

        if (prod.product_type === 'volume') {
            // Volume products: choose the exact volume, each with its own price and stock.
            unitSection.style.display = 'none';
            unitHelper.textContent = '';
            var volumes = prod.variants || [];
            if (volumes.length === 0) {
                volumeSection.style.display = 'block';
                volumeOptions.innerHTML = '<span class="text-danger small">No volumes configured for this product.</span>';
                volumeHelper.textContent = '';
            } else {
                volumeSection.style.display = 'block';
                volumeOptions.innerHTML = volumes.map(function(v) {
                    return `<button type="button" class="btn btn-sm btn-outline-primary modal-volume-btn" data-variant-id="${v.id}" onclick="selectModalVolume(${v.id}, '${String(v.name).replace(/'/g, "\\'")}', ${v.selling_price}, ${v.quantity})">
                        <i class="bi bi-tag me-1"></i> ${v.name}
                        <span class="badge bg-light text-dark border ms-1">Rs. ${window.fmtNum(v.selling_price)}</span>
                        <span class="badge bg-light text-dark border ms-1">${window.fmtQty(v.quantity)} ${prod.base_unit}</span>
                    </button>`;
                }).join('');
                volumeHelper.textContent = 'Select the volume you are selling. Stock is deducted from that volume only.';

                var first = volumes.find(function(v) { return v.quantity > 0; }) || volumes[0];
                selectModalVolume(first.id, first.name, first.selling_price, first.quantity);
            }
        } else {
            volumeSection.style.display = 'none';
            volumeOptions.innerHTML = '';
            volumeHelper.textContent = '';

            if (prod.sub_unit && prod.conversion_factor > 1) {
                unitSection.style.display = 'block';
                unitOptions.innerHTML = `
                    <button type="button" class="btn btn-sm btn-primary modal-unit-btn flex-fill" data-unit="${prod.base_unit}" onclick="selectModalUnit('${prod.base_unit}', ${prod.base_price})">
                        <i class="bi bi-circle-fill me-1" style="font-size:8px"></i> ${prod.base_unit} (Rs. ${window.fmtNum(prod.base_price)})
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary modal-unit-btn flex-fill" data-unit="${prod.sub_unit}" onclick="selectModalUnit('${prod.sub_unit}', ${prod.sub_price})">
                        <i class="bi bi-box-seam me-1"></i> ${prod.sub_unit} (Rs. ${window.fmtNum(prod.sub_price)})
                    </button>
                `;
                unitHelper.textContent = `1 ${prod.sub_unit} = ${prod.conversion_factor} ${prod.base_unit}`;
            } else {
                unitSection.style.display = 'none';
                unitHelper.textContent = '';
            }
        }

        // Qty & Unit setup
        var isFabric = (prod.base_unit === 'gaz' || prod.base_unit === 'meter');
        var qtyInput = document.getElementById('modalQtyInput');
        qtyInput.step = isFabric ? '0.25' : '1';
        qtyInput.value = isFabric ? '2.5' : '1';
        document.getElementById('modalQtyUnitLabel').textContent = prod.base_unit;
        document.getElementById('modalRateUnitLabel').textContent = prod.base_unit;

        // Quick add buttons
        var quickBtns = document.getElementById('modalQuickAddButtons');
        if (isFabric) {
            quickBtns.innerHTML = `
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(1.5)">1.5</button>
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(2.5)">2.5</button>
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(4)">4</button>
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(7)">7</button>
            `;
        } else {
            quickBtns.innerHTML = `
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(1)">1</button>
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(2)">2</button>
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(5)">5</button>
                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px" onclick="setModalQty(10)">10</button>
            `;
        }

        // Volume products me selectModalVolume() pehle hi asal volume price set kar chuka hai,
        // is liye yahan base price se overwrite nahi karna.
        var initialPrice = activeModalProduct.currentPrice != null ? activeModalProduct.currentPrice : prod.base_price;
        document.getElementById('modalPriceInput').value = window.fmtNum(initialPrice);
        var discountInput = document.getElementById('modalDiscountInput');
        if (discountInput) {
            discountInput.value = window.fmtNum(prod.discount || 0);
        }

        calculateModalTotal();

        modalInstance = bootstrap.Modal.getOrCreateInstance(productQtyModalEl);
        modalInstance.show();

        // Auto-focus Quantity input when modal opens
        setTimeout(function() {
            var qi = document.getElementById('modalQtyInput');
            if (qi) {
                qi.focus();
                qi.select();
            }
        }, 250);
    };

    // When modal is fully shown, ensure Quantity input is focused and selected
    if (productQtyModalEl) {
        productQtyModalEl.addEventListener('shown.bs.modal', function() {
            var qi = document.getElementById('modalQtyInput');
            if (qi) {
                qi.focus();
                qi.select();
            }
        });
    }

    // Step 1: Press Enter in Quantity input -> Focus Price input
    var modalQtyInput = document.getElementById('modalQtyInput');
    if (modalQtyInput) {
        modalQtyInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                var pi = document.getElementById('modalPriceInput');
                if (pi) {
                    pi.focus();
                    pi.select();
                }
            }
        });
    }

    // Step 2: Press Enter in Price input -> Add to Cart
    var modalPriceInput = document.getElementById('modalPriceInput');
    if (modalPriceInput) {
        modalPriceInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                commitModalToCart();
            }
        });
    }

    // Press Enter in Discount input -> Add to Cart
    var modalDiscountInput = document.getElementById('modalDiscountInput');
    if (modalDiscountInput) {
        modalDiscountInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                commitModalToCart();
            }
        });
    }

    // Fallback: Enter anywhere else inside the modal triggers commit
    if (productQtyModalEl) {
        productQtyModalEl.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                var target = e.target;
                if (target && target.id === 'modalQtyInput') {
                    return; // Already handled above to move to price
                }
                e.preventDefault();
                commitModalToCart();
            }
        });
    }

    window.selectModalVolume = function(variantId, name, price, stock) {
        if (!activeModalProduct) return;
        activeModalProduct.selectedVariantId = variantId;
        activeModalProduct.selectedVariantName = name;
        activeModalProduct.selectedUnit = activeModalProduct.base_unit;
        activeModalProduct.currentPrice = price;

        document.getElementById('modalPriceInput').value = window.fmtNum(price);
        document.getElementById('modalQtyUnitLabel').textContent = activeModalProduct.base_unit;
        document.getElementById('modalRateUnitLabel').textContent = activeModalProduct.base_unit;
        document.getElementById('modalStockBadge').textContent = name + ': ' + window.fmtQty(stock) + ' ' + activeModalProduct.base_unit;

        document.querySelectorAll('.modal-volume-btn').forEach(function(btn) {
            if (String(btn.getAttribute('data-variant-id')) === String(variantId)) {
                btn.classList.remove('btn-outline-primary');
                btn.classList.add('btn-primary');
            } else {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            }
        });

        calculateModalTotal();
    };

    window.selectModalUnit = function(unitName, price) {
        if (!activeModalProduct) return;
        activeModalProduct.selectedUnit = unitName;
        activeModalProduct.currentPrice = price;

        document.getElementById('modalPriceInput').value = window.fmtNum(price);
        document.getElementById('modalQtyUnitLabel').textContent = unitName;
        document.getElementById('modalRateUnitLabel').textContent = unitName;

        document.querySelectorAll('.modal-unit-btn').forEach(function(btn) {
            if (btn.getAttribute('data-unit') === unitName) {
                btn.classList.remove('btn-outline-primary');
                btn.classList.add('btn-primary');
            } else {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            }
        });

        calculateModalTotal();
    };

    window.adjustModalQty = function(delta) {
        var input = document.getElementById('modalQtyInput');
        var val = parseFloat(input.value) || 0;
        var step = parseFloat(input.step) || 1;
        var newVal = Math.max(step, Math.round((val + (delta * step)) * 100) / 100);
        input.value = newVal;
        calculateModalTotal();
    };

    window.setModalQty = function(val) {
        document.getElementById('modalQtyInput').value = val;
        calculateModalTotal();
    };

    window.calculateModalTotal = function() {
        var qty = parseFloat(document.getElementById('modalQtyInput').value) || 0;
        var price = parseFloat(document.getElementById('modalPriceInput').value) || 0;
        var discInput = document.getElementById('modalDiscountInput');
        var disc = discInput ? (parseFloat(discInput.value) || 0) : 0;
        var total = Math.max(0, (qty * price) - disc);
        document.getElementById('modalTotalPreview').textContent = window.fmtNum(total);
    };

    // Step 3: Commit item to cart and focus Paid Amount field
    window.commitModalToCart = function() {
        if (!activeModalProduct) return;

        var qty = parseFloat(document.getElementById('modalQtyInput').value) || 0;
        if (qty <= 0) {
            alert('Please enter a valid quantity greater than 0.');
            return;
        }

        var price = parseFloat(document.getElementById('modalPriceInput').value) || 0;
        var discInput = document.getElementById('modalDiscountInput');
        var disc = discInput ? (parseFloat(discInput.value) || 0) : 0;
        var unit = activeModalProduct.selectedUnit || activeModalProduct.base_unit;
        var variantId = activeModalProduct.selectedVariantId || null;

        if (activeModalProduct.product_type === 'volume' && !variantId) {
            alert('Please select a volume first.');
            return;
        }

        var variantText = '';
        var parts = [];
        if (activeModalProduct.product_type === 'volume') {
            variantText = activeModalProduct.selectedVariantName || '';
        }
        if (activeModalProduct.fabric) parts.push(activeModalProduct.fabric);
        if (activeModalProduct.color) parts.push(activeModalProduct.color);
        if (activeModalProduct.size) parts.push(activeModalProduct.size);
        if (parts.length > 0) variantText = parts.join(' • ');

        // Check if matching item already in cart
        var existing = cart.find(function(i) {
            return i.id === activeModalProduct.id && i.unit === unit && i.variant_id === variantId && i.variant === variantText && i.price === price;
        });

        if (existing) {
            existing.qty = Math.round((existing.qty + qty) * 100) / 100;
            existing.discount += disc;
        } else {
            cart.push({
                id: activeModalProduct.id,
                name: activeModalProduct.name,
                barcode: activeModalProduct.barcode,
                base_unit: activeModalProduct.base_unit,
                sub_unit: activeModalProduct.sub_unit,
                conversion_factor: activeModalProduct.conversion_factor,
                unit: unit,
                variant: variantText,
                variant_id: variantId,
                qty: qty,
                price: price,
                discount: disc,
                stock: activeModalProduct.stock
            });
        }

        if (modalInstance) {
            modalInstance.hide();
        }

        renderCart();

        // Step 4: Automatically focus and select the Paid Amount field
        setTimeout(function() {
            if (paidAmountInput) {
                paidAmountInput.focus();
                paidAmountInput.select();
            }
        }, 250);
    };

    // Step 5: Press Enter on Paid Amount input -> Complete Sale & Print Bill
    if (paidAmountInput) {
        paidAmountInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                completeSale();
            }
        });
    }

    // ==========================================
    // 3. Cart Rendering & Actions
    // ==========================================
    window.removeFromCart = function(index) {
        cart.splice(index, 1);
        renderCart();
    };

    window.clearCart = function() {
        if (cart.length === 0) return;
        if (!confirm('Are you sure you want to clear the cart?')) return;
        cart = [];
        renderCart();
    };

    function renderCart() {
        var html = '';

        cart.forEach(function(item, idx) {
            var lineTotal = item.price * item.qty;
            var lineDisc = item.discount;

            var isSub = item.sub_unit && (String(item.unit).toLowerCase() === String(item.sub_unit).toLowerCase());

            html += `
            <div class="cart-item acp-cart-compact">
                <div class="acp-cart-row-top">
                    <div class="acp-cart-name-wrap">
                        <span class="fw-bold text-dark acp-cart-prod-name">${item.name}</span>
                        ${item.variant ? `<span class="badge bg-light text-dark border acp-cart-micro-badge">${item.variant}</span>` : ''}
                    </div>
                    <div class="acp-cart-price-edit" title="Editable Price (Rate)">
                        <span class="acp-cart-rs">Rs.</span>
                        <input type="number" class="form-control form-control-sm acp-cart-price-input" min="0" step="0.01" value="${window.fmtNum(item.price)}"
                               oninput="updateCartPrice(${idx}, this.value)" onblur="normalizeCartField(${idx}, 'price', this)"
                               aria-label="Rate per unit">
                    </div>
                </div>
                <div class="acp-cart-row-bottom">
                    <div class="acp-cart-meta-controls">
                        <span class="badge ${isSub ? 'bg-success' : 'bg-primary'} acp-cart-unit-badge">${item.unit}</span>
                        <label class="acp-cart-qty-inline">
                            <span>Qty</span>
                            <input type="number" class="form-control form-control-sm acp-cart-qty-input" min="0.01" step="any" value="${window.fmtQty(item.qty)}"
                                   oninput="updateCartQty(${idx}, this.value)" onblur="normalizeCartField(${idx}, 'qty', this)"
                                   aria-label="Quantity">
                        </label>
                        <span class="cart-line-hint" id="cartLineHint-${idx}">${cartLineHint(item)}</span>
                    </div>
                    <button type="button" class="btn btn-link text-danger p-0 acp-cart-del-btn" onclick="removeFromCart(${idx})" title="Remove">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                ${lineDisc > 0 ? `<div class="text-danger mt-1" style="font-size: 10px;">Disc: -Rs. ${window.fmtNum(lineDisc)}</div>` : ''}
            </div>
            `;
        });

        cartItems.innerHTML = html || '<div class="text-center text-muted py-4"><i class="bi bi-cart-x fs-1 d-block mb-1 text-secondary"></i>Your cart is empty.<br><small>Click on any product to add it.</small></div>';
        cartItemCount.textContent = cart.length + ' Items';
        recalcCartTotals();
    }

    // Quantity / rate are editable right in the cart.
    window.updateCartQty = function(index, value) {
        var item = cart[index];
        var qty = parseFloat(value);
        if (!item || !isFinite(qty) || qty <= 0) return;
        item.qty = qty;
        refreshCartLine(index);
    };

    window.updateCartPrice = function(index, value) {
        var item = cart[index];
        var price = parseFloat(value);
        if (!item || !isFinite(price) || price < 0) return;
        item.price = price;
        refreshCartLine(index);
    };

    window.normalizeCartField = function(index, field, input) {
        var item = cart[index];
        if (!item) return;

        if (field === 'qty') {
            var qty = parseFloat(input.value);
            item.qty = (isFinite(qty) && qty > 0) ? qty : 1;
            input.value = window.fmtQty(item.qty);
        } else {
            var price = parseFloat(input.value);
            item.price = (isFinite(price) && price >= 0) ? price : 0;
            input.value = window.fmtNum(item.price);
        }

        refreshCartLine(index);
    };

    function cartLineHint(item) {
        var isSub = item.sub_unit && String(item.unit).toLowerCase() === String(item.sub_unit).toLowerCase();
        return isSub ? '(' + window.fmtQty(item.qty * item.conversion_factor) + ' ' + item.base_unit + ')' : '';
    }

    function refreshCartLine(index) {
        var item = cart[index];
        if (!item) return;

        var totalEl = document.getElementById('cartLineTotal-' + index);
        if (totalEl) {
            totalEl.textContent = 'Rs. ' + window.fmtNum(Math.max(0, item.price * item.qty - item.discount));
        }

        var hintEl = document.getElementById('cartLineHint-' + index);
        if (hintEl) {
            hintEl.textContent = cartLineHint(item);
        }

        recalcCartTotals();
    }

    function recalcCartTotals() {
        var subtotal = 0, discountTotal = 0;
        cart.forEach(function(item) {
            subtotal += item.price * item.qty;
            discountTotal += item.discount;
        });

        var grandTotal = Math.max(0, subtotal - discountTotal);
        subtotalEl.textContent = window.fmtNum(subtotal);
        discountTotalEl.textContent = window.fmtNum(discountTotal);
        grandTotalEl.textContent = window.fmtNum(grandTotal);

        if (paidAmountInput) {
            paidAmountInput.value = window.fmtNum(grandTotal);
        }
    }

    // ==========================================
    // 4. Complete Sale & Auto-Print Bill
    // ==========================================
    window.completeSale = function() {
        if (isSubmittingSale) return;

        if (cart.length === 0) { 
            alert('Your cart is empty! Please add a product first.'); 
            return; 
        }

        var items = cart.map(function(i) {
            return {
                product_id: i.id,
                variant_id: i.variant_id || null,
                unit: i.unit,
                quantity: i.qty,
                price: i.price,
                discount: i.discount,
                total: (i.price * i.qty) - i.discount
            };
        });

        var subtotal = items.reduce(function(s, i) { return s + (i.price * i.quantity); }, 0);
        var discount = items.reduce(function(s, i) { return s + i.discount; }, 0);
        var total = Math.max(0, subtotal - discount);
        var paid = parseFloat(paidAmountInput.value) || 0;

        isSubmittingSale = true;

        fetch('{{ route('admin.sales.store') }}', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json', 
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                _token: '{{ csrf_token() }}',
                customer_id: document.getElementById('customer_id').value || null,
                warehouse_id: document.getElementById('warehouse_id').value || null,
                sale_date: '{{ date('Y-m-d') }}',
                subtotal: subtotal, 
                discount: discount, 
                tax: 0, 
                total: total, 
                paid_amount: paid,
                allow_negative_stock: true,
                account_id: document.getElementById('payment_method').selectedOptions[0]?.getAttribute('data-id') || null,
                payment_method: document.getElementById('payment_method').value,
                items: items
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            isSubmittingSale = false;
            if (res.success) {
                // Print invoice in the same tab via hidden iframe (no new browser tab)
                if (typeof window.printUrlInSameTab === 'function') {
                    window.printUrlInSameTab('/admin/sales/' + res.sale_id + '/invoice');
                } else {
                    window.location.href = '/admin/sales/' + res.sale_id + '/invoice';
                }

                // Show success toast
                showPosToast('Sale completed successfully! Invoice #' + (res.invoice_number || ''));

                // Reset cart for next customer
                cart = [];
                renderCart();

                // Focus search bar for next customer
                setTimeout(function() {
                    if (searchInput) {
                        searchInput.focus();
                        searchInput.select();
                    }
                }, 300);
            } else {
                if (printWindow && !printWindow.closed) {
                    printWindow.close();
                }
                showPosToast(res.message || 'Error occurred while saving sale.', true);
            }
        })
        .catch(function(err) { 
            isSubmittingSale = false;
            if (printWindow && !printWindow.closed) {
                printWindow.close();
            }
            showPosToast('Failed to process sale. Please check inventory stock or server connection.', true);
        });
    };

    window.holdSale = function() {
        if (cart.length === 0) {
            alert('Cart is empty!');
            return;
        }

        fetch('{{ route('admin.sales.hold') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                customer_id: document.getElementById('customer_id').value || null,
                warehouse_id: document.getElementById('warehouse_id').value || null,
                account_id: document.getElementById('payment_method').selectedOptions[0]?.getAttribute('data-id') || null,
                items: cart.map(function(i) {
                    return {
                        product_id: i.id,
                        name: i.name,
                        barcode: i.barcode,
                        base_unit: i.base_unit,
                        sub_unit: i.sub_unit,
                        conversion_factor: i.conversion_factor,
                        unit: i.unit,
                        variant: i.variant,
                        variant_id: i.variant_id || null,
                        quantity: i.qty,
                        price: i.price,
                        discount: i.discount,
                        stock: i.stock
                    };
                })
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res.success) {
                showPosToast(res.message || 'Hold save nahi hui.', true);
                return;
            }
            cart = [];
            renderCart();
            loadHeldCount();
            showPosToast('Sale held as ' + (res.hold_number || ''));
        })
        .catch(function() {
            showPosToast('Hold save nahi hui. Server se rabta check karein.', true);
        });
    };

    function loadHeldCount() {
        fetch('{{ route('admin.sales.held') }}', { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var badge = document.getElementById('heldCount');
                if (badge) badge.textContent = (res.holds || []).length;
            })
            .catch(function() {});
    }

    window.openHeldSales = function() {
        var body = document.getElementById('heldSalesList');
        body.innerHTML = '<div class="text-center text-muted py-4">Loading...</div>';

        var modalEl = document.getElementById('heldSalesModal');
        var m = bootstrap.Modal.getOrCreateInstance(modalEl);
        m.show();

        fetch('{{ route('admin.sales.held') }}', { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var holds = res.holds || [];
                if (holds.length === 0) {
                    body.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-inbox fs-2 d-block mb-2"></i>Koi sale hold par nahi hai.</div>';
                    return;
                }

                var html = '<div class="list-group list-group-flush">';
                holds.forEach(function(h) {
                    html += '<div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-2 px-2">'
                        + '<div style="min-width:0;">'
                        + '<div class="fw-bold text-dark" style="font-size:13px;">' + (h.hold_number || '') + '</div>'
                        + '<div class="text-muted" style="font-size:11px;">' + (h.customer || 'Walk-in') + ' &middot; ' + (h.items || 0) + ' items &middot; ' + (h.created_at || '') + '</div>'
                        + '</div>'
                        + '<div class="d-flex align-items-center gap-2" style="flex-shrink:0;">'
                        + '<span class="fw-bold" style="font-size:12px;">Rs. ' + window.fmtNum(h.total || 0) + '</span>'
                        + '<button class="btn btn-sm btn-primary py-0 px-2" style="font-size:11px;" onclick="resumeHeldSale(' + h.id + ')">Resume</button>'
                        + '<button class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:11px;" onclick="deleteHeldSale(' + h.id + ')"><i class="bi bi-trash"></i></button>'
                        + '</div>'
                        + '</div>';
                });
                html += '</div>';
                body.innerHTML = html;
            })
            .catch(function() {
                body.innerHTML = '<div class="text-center text-danger py-4">Held sales load nahi huay.</div>';
            });
    };

    window.resumeHeldSale = function(id) {
        fetch('{{ url('admin/sales/held') }}/' + id, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (!res.success || !res.hold) return;

                cart = (res.hold.items || []).map(function(i) {
                    return {
                        id: i.id,
                        name: i.name,
                        barcode: i.barcode,
                        base_unit: i.base_unit,
                        sub_unit: i.sub_unit,
                        conversion_factor: i.conversion_factor,
                        unit: i.unit,
                        variant: i.variant,
                        variant_id: i.variant_id || null,
                        qty: i.qty,
                        price: i.price,
                        discount: i.discount,
                        stock: i.stock
                    };
                });

                if (res.hold.customer_id) {
                    var custSel = document.getElementById('customer_id');
                    if (custSel) custSel.value = res.hold.customer_id;
                }
                if (res.hold.warehouse_id) {
                    var whSel = document.getElementById('warehouse_id');
                    if (whSel) whSel.value = res.hold.warehouse_id;
                }

                renderCart();

                var modalEl = document.getElementById('heldSalesModal');
                var m = bootstrap.Modal.getInstance(modalEl);
                if (m) m.hide();

                deleteHeldSale(id, true);
                showPosToast('Held sale resume ho gayi. Ab bill complete karein.');
            })
            .catch(function() {
                showPosToast('Held sale resume nahi hui.', true);
            });
    };

    window.deleteHeldSale = function(id, silent) {
        fetch('{{ url('admin/sales/held') }}/' + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(function(r) { return r.json(); })
        .then(function() {
            loadHeldCount();
            if (!silent) openHeldSales();
        })
        .catch(function() {
            if (!silent) showPosToast('Held sale delete nahi hui.', true);
        });
    };

    loadHeldCount();

    // Quick customer creation
    window.savePosQuickCustomer = function(e) {
        e.preventDefault();
        var name = document.getElementById('pos_cust_name').value.trim();
        if (!name) return;

        var phone = document.getElementById('pos_cust_phone').value.trim();
        var balance = parseFloat(document.getElementById('pos_cust_balance').value) || 0;
        var address = document.getElementById('pos_cust_address').value.trim();
        var saveBtn = document.getElementById('btnSaveCustomer');
        var origBtnHtml = saveBtn ? saveBtn.innerHTML : '';

        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
        }

        fetch('{{ route('admin.customers.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                name: name,
                phone: phone,
                balance: balance,
                address: address
            })
        })
        .then(function(r) {
            return r.json().then(function(data) {
                return { ok: r.ok, data: data };
            });
        })
        .then(function(res) {
            if (!res.ok) {
                var errMsg = (res.data && res.data.message) ? res.data.message : 'Failed to create customer.';
                if (res.data && res.data.errors) {
                    var firstKey = Object.keys(res.data.errors)[0];
                    if (firstKey && res.data.errors[firstKey][0]) {
                        errMsg = res.data.errors[firstKey][0];
                    }
                }
                showPosToast(errMsg, true);
                return;
            }

            var customer = (res.data && res.data.customer) ? res.data.customer : res.data;
            var newId = customer && customer.id ? String(customer.id) : '';
            if (!newId) {
                showPosToast('Customer created, but ID was missing. Please refresh.', true);
                return;
            }

            var custName = customer.name || name;
            var custPhone = customer.phone || phone;

            var custSelect = document.getElementById('customer_id');
            var opt = document.createElement('option');
            opt.value = newId;
            opt.textContent = custName + (custPhone ? ' (' + custPhone + ')' : '');
            opt.selected = true;
            custSelect.appendChild(opt);
            custSelect.value = newId;
            custSelect.dispatchEvent(new Event('change', { bubbles: true }));

            var modalEl = document.getElementById('posCreateCustomerModal');
            var m = bootstrap.Modal.getInstance(modalEl);
            if (m) m.hide();
            document.getElementById('posQuickCustomerForm').reset();
            showPosToast('Customer added successfully!');
        })
        .catch(function() {
            showPosToast('Network error while creating customer. Please try again.', true);
        })
        .finally(function() {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = origBtnHtml;
            }
        });
    };

    renderCart();
})();
</script>
@endpush
