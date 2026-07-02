@extends('admin.layouts.app')

@section('title', 'POS Sales')

@push('styles')
<style>
.pos-container { display: flex; gap: 20px; }
.pos-products { flex: 1; }
.pos-cart { width: 400px; position: sticky; top: 20px; align-self: flex-start; }
.pos-product-card { cursor: pointer; transition: all 0.2s; }
.pos-product-card:hover { border-color: #8B4513; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.cart-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee; }
.cart-item .qty-control { display: flex; align-items: center; gap: 5px; }
#searchProduct { width: 100%; padding: 12px; border: 2px solid #dee2e6; border-radius: 8px; font-size: 16px; margin-bottom: 15px; }
#searchProduct:focus { border-color: #8B4513; outline: none; }
</style>
@endpush

@section('content')
<div class="container-fluid pos-container">
    <div class="pos-products">
        <input type="text" id="searchProduct" placeholder="Search product by name or barcode...">
        <div class="row g-2" id="productGrid">
            @foreach($products as $product)
            <div class="col-md-4 col-lg-3 product-item" data-name="{{ strtolower($product->name) }}" data-barcode="{{ strtolower($product->barcode) }}" data-id="{{ $product->id }}" data-price="{{ $product->selling_price }}" data-discount="{{ $product->discount }}" data-name-display="{{ $product->name }}">
                <div class="card pos-product-card h-100" onclick="addToCart({{ $product->id }}, '{{ $product->name }}', {{ $product->selling_price }}, {{ $product->discount }})">
                    <div class="card-body text-center p-2">
                        <small class="text-muted d-block">{{ $product->name }}</small>
                        <strong class="d-block">${{ number_format($product->selling_price, 2) }}</strong>
                        <small class="text-muted">Stock: {{ $product->quantity }}</small>
                        <small class="d-block text-secondary">{{ $product->barcode }}</small>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="pos-cart">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <h6 class="mb-0"><i class="bi bi-cart"></i> Sale Cart</h6>
            </div>
            <div class="card-body p-2">
                <div class="mb-2">
                    <select id="customer_id" class="form-select form-select-sm">
                        <option value="">Walk-in Customer</option>
                        @foreach(\App\Models\Customer::all() as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div id="cartItems" style="max-height: 350px; overflow-y: auto;"></div>
                <hr>
                <div class="d-flex justify-content-between"><span>Subtotal:</span><strong>$<span id="subtotal">0.00</span></strong></div>
                <div class="d-flex justify-content-between"><span>Discount:</span><strong>$<span id="discountTotal">0.00</span></strong></div>
                <div class="d-flex justify-content-between"><span>Tax (0%):</span><strong>$<span id="tax">0.00</span></strong></div>
                <hr>
                <div class="d-flex justify-content-between fs-5"><strong>Total:</strong><strong>$<span id="grandTotal">0.00</span></strong></div>
                <div class="mt-2">
                    <label class="form-label small">Payment Method</label>
                    <select id="payment_method" class="form-select form-select-sm">
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Bank">Bank</option>
                        <option value="Mixed">Mixed</option>
                    </select>
                </div>
                <div class="mt-2">
                    <label class="form-label small">Paid Amount</label>
                    <input type="number" id="paid_amount" class="form-control form-control-sm" value="0" step="0.01">
                </div>
                <div class="mt-2">
                    <label class="form-label small">Payment Status</label>
                    <select id="payment_status" class="form-select form-select-sm">
                        <option value="Paid">Paid</option>
                        <option value="Partial">Partial</option>
                        <option value="Due">Due</option>
                    </select>
                </div>
                <button class="btn btn-success w-100 mt-3" onclick="completeSale()"><i class="bi bi-check-lg"></i> Complete Sale</button>
                <button class="btn btn-warning w-100 mt-1" onclick="holdSale()"><i class="bi bi-pause"></i> Hold</button>
                <button class="btn btn-secondary w-100 mt-1" onclick="clearCart()"><i class="bi bi-x-lg"></i> Clear</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var cart = [];
    var cartItems = document.getElementById('cartItems');
    var subtotalEl = document.getElementById('subtotal');
    var discountTotalEl = document.getElementById('discountTotal');
    var taxEl = document.getElementById('tax');
    var grandTotalEl = document.getElementById('grandTotal');
    var searchInput = document.getElementById('searchProduct');
    var paidAmountInput = document.getElementById('paid_amount');
    var paymentStatusSelect = document.getElementById('payment_status');

    function autoPaymentStatus() {
        var paid = parseFloat(paidAmountInput.value) || 0;
        var totalEl = document.getElementById('grandTotal');
        var total = parseFloat(totalEl.textContent) || 0;
        if (paid <= 0) { paymentStatusSelect.value = 'Due'; }
        else if (paid >= total) { paymentStatusSelect.value = 'Paid'; }
        else { paymentStatusSelect.value = 'Partial'; }
    }

    window.addToCart = function(id, name, price, discount) {
        discount = discount || 0;
        var existing = cart.find(function(i) { return i.id === id; });
        if (existing) { existing.qty++; }
        else { cart.push({ id: id, name: name, price: price, discount: discount, qty: 1 }); }
        renderCart();
    };

    window.removeFromCart = function(id) {
        cart = cart.filter(function(i) { return i.id !== id; });
        renderCart();
    };

    window.updateQty = function(id, delta) {
        var item = cart.find(function(i) { return i.id === id; });
        if (item) { item.qty = Math.max(1, item.qty + delta); renderCart(); }
    };

    window.changeQtyInput = function(id, val) {
        var item = cart.find(function(i) { return i.id === id; });
        if (item) { item.qty = Math.max(1, parseInt(val) || 1); renderCart(); }
    };

    window.updateDiscount = function(id, val) {
        var item = cart.find(function(i) { return i.id === id; });
        if (item) { item.discount = Math.max(0, parseFloat(val) || 0); renderCart(); }
    };

    function renderCart() {
        var html = '';
        var subtotal = 0, discountTotal = 0;
        cart.forEach(function(item) {
            var total = item.price * item.qty;
            var disc = item.discount * item.qty;
            subtotal += total;
            discountTotal += disc;
            html += '<div class="cart-item">' +
                '<div><small class="fw-bold">' + item.name + '</small>' +
                '<div class="qty-control" style="display:flex;align-items:center;gap:4px;margin-top:4px">' +
                '<button class="btn btn-sm btn-outline-secondary" onclick="updateQty(' + item.id + ', -1)">-</button>' +
                '<input type="number" class="form-control form-control-sm" value="' + item.qty + '" min="1" onchange="changeQtyInput(' + item.id + ', this.value)" style="width:55px;text-align:center">' +
                '<button class="btn btn-sm btn-outline-secondary" onclick="updateQty(' + item.id + ', 1)">+</button>' +
                '</div></div>' +
                '<div class="text-end">' +
                '<div class="mb-1"><small>Disc: <input type="number" class="form-control form-control-sm d-inline" value="' + item.discount.toFixed(2) + '" min="0" step="0.01" onchange="updateDiscount(' + item.id + ', this.value)" style="width:70px"></small></div>' +
                '<div>$' + (total - disc).toFixed(2) + '</div>' +
                '<button class="btn btn-sm btn-danger mt-1" onclick="removeFromCart(' + item.id + ')"><i class="bi bi-trash"></i></button>' +
                '</div></div>';
        });
        cartItems.innerHTML = html || '<p class="text-muted text-center my-3">Cart is empty</p>';
        var total = subtotal - discountTotal;
        subtotalEl.textContent = subtotal.toFixed(2);
        discountTotalEl.textContent = discountTotal.toFixed(2);
        taxEl.textContent = '0.00';
        grandTotalEl.textContent = total.toFixed(2);
        autoPaymentStatus();
    }

    window.clearCart = function() {
        if (!confirm('Clear cart?')) return;
        cart = [];
        renderCart();
    };

    window.completeSale = function() {
        if (cart.length === 0) { alert('Cart is empty!'); return; }
        var items = cart.map(function(i) {
            return {
                product_id: i.id,
                quantity: i.qty,
                price: i.price,
                discount: i.discount,
                total: (i.price * i.qty) - (i.discount * i.qty)
            };
        });
        var subtotal = items.reduce(function(s, i) { return s + (i.price * i.quantity); }, 0);
        var discount = items.reduce(function(s, i) { return s + (i.discount * i.quantity); }, 0);
        var total = subtotal - discount;
        var paid = parseFloat(paidAmountInput.value) || 0;
        fetch('{{ route('admin.sales.store') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({
                _token: '{{ csrf_token() }}',
                customer_id: document.getElementById('customer_id').value || null,
                sale_date: '{{ date('Y-m-d') }}',
                subtotal: subtotal, discount: discount, tax: 0, total: total, paid_amount: paid,
                payment_method: document.getElementById('payment_method').value,
                payment_status: paymentStatusSelect.value,
                items: items
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success) {
                alert('Sale completed! Invoice: ' + res.invoice_number);
                if (confirm('Print invoice?')) {
                    window.open('/admin/sales/' + res.sale_id + '/invoice', '_blank');
                }
                cart = [];
                renderCart();
            }
        })
        .catch(function() { alert('Error: Something went wrong'); });
    };

    window.holdSale = function() {
        if (cart.length === 0) { alert('Cart is empty!'); return; }
        alert('Hold feature - sale items will be saved');
        clearCart();
    };

    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            var q = this.value.toLowerCase();
            document.querySelectorAll('.product-item').forEach(function(el) {
                var name = (el.getAttribute('data-name') || '').toLowerCase();
                var barcode = (el.getAttribute('data-barcode') || '').toLowerCase();
                el.style.display = (name.indexOf(q) !== -1 || barcode.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    if (paidAmountInput) {
        paidAmountInput.addEventListener('input', autoPaymentStatus);
    }
})();
</script>
@endpush
