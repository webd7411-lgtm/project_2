@php
    $prefix = $rowPrefix ?? 'items';
@endphp
<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-2" id="{{ $prefix }}Table">
        <thead class="table-light">
            <tr>
                <th>Product</th>
                <th>Volume</th>
                <th>Unit</th>
                <th>Qty</th>
                <th>{{ $priceLabel ?? 'Rate' }}</th>
                <th>Amount</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="{{ $prefix }}Body">
            @include('returns.partials.item-row', ['rowPrefix' => $prefix, 'index' => 0, 'products' => $products])
        </tbody>
    </table>
</div>
<div class="d-flex justify-content-between align-items-center mb-3">
    <button type="button" class="btn btn-sm btn-outline-primary" id="{{ $prefix }}Add"><i class="bi bi-plus-circle me-1"></i> Add item</button>
    <strong>Total: Rs. <span id="{{ $prefix }}Total">0.00</span></strong>
</div>
<script>
(function () {
    var prefix = @json($prefix);
    var body = document.getElementById(prefix + 'Body');
    var addBtn = document.getElementById(prefix + 'Add');
    if (!body || !addBtn) return;

    function recalc() {
        var total = 0;
        Array.prototype.forEach.call(body.querySelectorAll('tr'), function (tr) {
            var qty = parseFloat(tr.querySelector('.row-qty').value) || 0;
            var rate = parseFloat(tr.querySelector('.row-rate').value) || 0;
            var amount = tr.querySelector('.row-amount');
            amount.value = window.fmtNum(qty * rate);
            total += qty * rate;
        });
        var label = document.getElementById(prefix + 'Total');
        if (label) label.textContent = window.fmtNum(total);
        document.dispatchEvent(new CustomEvent('itemsTotal:' + prefix, { detail: total }));
    }

    function updateVariant(select) {
        var tr = select.closest('tr');
        var opt = select.options[select.selectedIndex];
        var variant = tr.querySelector('.variant-select');
        var unit = tr.querySelector('.row-unit');
        if (!opt || !opt.value) return;
        unit.value = opt.dataset.unit || 'pc';
        var variants = [];
        try { variants = JSON.parse(opt.dataset.variants || '[]') || []; } catch (e) { variants = []; }
        if (opt.dataset.productType === 'volume') {
            variant.innerHTML = '<option value="">Select volume</option>' + variants.map(function (v) {
                return '<option value="' + v.id + '">' + v.name + '</option>';
            }).join('');
            variant.style.display = '';
            variant.required = true;
        } else {
            variant.innerHTML = '<option value="">Select volume</option>';
            variant.style.display = 'none';
            variant.required = false;
        }
    }

    body.addEventListener('change', function (e) {
        if (e.target.classList.contains('product-select')) updateVariant(e.target);
        recalc();
    });
    body.addEventListener('input', recalc);
    body.addEventListener('click', function (e) {
        if (e.target.closest('.remove-row')) {
            if (body.querySelectorAll('tr').length > 1) e.target.closest('tr').remove();
            recalc();
        }
    });

    addBtn.addEventListener('click', function () {
        var first = body.querySelector('tr');
        var clone = first.cloneNode(true);
        var n = body.querySelectorAll('tr').length;
        Array.prototype.forEach.call(clone.querySelectorAll('input, select'), function (el) {
            el.name = el.name.replace(/\[0\]/, '[' + n + ']');
            if (el.classList.contains('variant-select')) { el.value = ''; el.style.display = 'none'; el.required = false; }
            else if (el.classList.contains('row-qty')) el.value = '1';
            else if (el.classList.contains('row-rate') || el.classList.contains('row-amount')) el.value = '0';
            else if (el.classList.contains('product-select')) el.value = '';
            else el.value = '';
        });
        body.appendChild(clone);
        recalc();
    });

    recalc();
})();
</script>
