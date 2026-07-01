@extends('admin.layouts.app')

@section('title', 'New Purchase')

@push('styles')
<style>.item-row { background: #f8f9fa; padding: 10px; border-radius: 8px; margin-bottom: 10px; }</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header"><h5 class="mb-0">New Purchase</h5></div>
        <div class="card-body">
            <form action="{{ route('admin.purchases.store') }}" method="POST" id="purchaseForm">
                @csrf
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Purchase Number</label>
                        <input type="text" name="purchase_number" class="form-control" value="{{ $purchaseNumber }}" readonly>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select name="supplier_id" class="form-select" required>
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                    </div>
                </div>

                <h6 class="mt-3">Purchase Items</h6>
                <div id="itemsContainer">
                    <div class="item-row">
                        <div class="row">
                            <div class="col-md-5">
                                <label class="form-label">Product <span class="text-danger">*</span></label>
                                <select name="items[0][product_id]" class="form-select product-select" required>
                                    <option value="">Select Product</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}" data-price="{{ $p->purchase_price }}">{{ $p->name }} ({{ $p->barcode }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="items[0][quantity]" class="form-control qty" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Cost Price <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="items[0][cost_price]" class="form-control cost-price" min="0" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="button" class="btn btn-danger remove-item d-none"><i class="bi bi-x"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-success mt-2" id="addItem"><i class="bi bi-plus"></i> Add Item</button>

                <div class="row mt-4">
                    <div class="col-md-4 offset-md-8">
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Total Cost:</span>
                                    <strong>$<span id="totalCost">0.00</span></strong>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Paid Amount</label>
                                    <input type="number" step="0.01" name="paid_amount" class="form-control" value="0">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Payment Status</label>
                                    <select name="payment_status" class="form-select">
                                        <option value="Paid">Paid</option>
                                        <option value="Partial">Partial</option>
                                        <option value="Due" selected>Due</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="total_cost" id="totalCostInput">
                <button type="submit" class="btn btn-primary mt-3" id="saveBtn">Save Purchase</button>
                <a href="{{ route('admin.purchases.index') }}" class="btn btn-secondary mt-3">Cancel</a>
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

    function calculateTotal() {
        var total = 0;
        var rows = itemsContainer.querySelectorAll('.item-row');
        rows.forEach(function(row) {
            var qty = parseFloat(row.querySelector('.qty').value) || 0;
            var price = parseFloat(row.querySelector('.cost-price').value) || 0;
            total += qty * price;
        });
        document.getElementById('totalCost').textContent = total.toFixed(2);
        document.getElementById('totalCostInput').value = total.toFixed(2);
    }

    function updateRemoveButtons() {
        var rows = itemsContainer.querySelectorAll('.item-row');
        var btns = itemsContainer.querySelectorAll('.remove-item');
        btns.forEach(function(btn) {
            btn.classList.toggle('d-none', rows.length <= 1);
        });
    }

    document.getElementById('addItem').addEventListener('click', function() {
        var div = document.createElement('div');
        div.className = 'item-row';
        div.innerHTML = '<div class="row">' +
            '<div class="col-md-5"><label class="form-label">Product</label><select name="items[' + itemIndex + '][product_id]" class="form-select product-select" required>' +
            '<option value="">Select Product</option>' +
            @foreach($products as $p)
            '<option value="{{ $p->id }}" data-price="{{ $p->purchase_price }}">{{ $p->name }} ({{ $p->barcode }})</option>' +
            @endforeach
            '</select></div>' +
            '<div class="col-md-2"><label class="form-label">Quantity</label><input type="number" name="items[' + itemIndex + '][quantity]" class="form-control qty" min="1" required></div>' +
            '<div class="col-md-3"><label class="form-label">Cost Price</label><input type="number" step="0.01" name="items[' + itemIndex + '][cost_price]" class="form-control cost-price" min="0" required></div>' +
            '<div class="col-md-2 d-flex align-items-end"><button type="button" class="btn btn-danger remove-item"><i class="bi bi-x"></i></button></div>' +
            '</div>';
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
            var price = this.options[this.selectedIndex].getAttribute('data-price');
            row.querySelector('.cost-price').value = price || '';
            calculateTotal();
        });
        row.querySelector('.qty').addEventListener('input', calculateTotal);
        row.querySelector('.cost-price').addEventListener('input', calculateTotal);
    }

    document.querySelectorAll('.item-row').forEach(attachEvents);
    updateRemoveButtons();
    calculateTotal();
})();
</script>
@endpush
