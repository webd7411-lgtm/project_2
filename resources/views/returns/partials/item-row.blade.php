@php
    $index = $index ?? 0;
    $prefix = $rowPrefix ?? 'items';
@endphp
<tr>
    <td style="min-width: 190px;">
        <select name="{{ $prefix }}[{{ $index }}][product_id]" class="form-select form-select-sm product-select" required>
            <option value="">Select product</option>
            @foreach($products as $p)
                <option value="{{ $p->id }}"
                        data-product-type="{{ $p->product_type ?? 'normal' }}"
                        data-unit="{{ $p->unit ?: 'pc' }}"
                        data-sub-unit="{{ $p->sub_unit ?? '' }}"
                        data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name])->values()->toJson() }}">{{ $p->name }}@if($p->barcode) ({{ $p->barcode }})@endif</option>
            @endforeach
        </select>
    </td>
    <td style="min-width: 130px;">
        <select name="{{ $prefix }}[{{ $index }}][variant_id]" class="form-select form-select-sm variant-select" style="display:none;"><option value="">Select volume</option></select>
    </td>
    <td style="width: 85px;">
        <input type="text" name="{{ $prefix }}[{{ $index }}][unit]" class="form-control form-control-sm row-unit" placeholder="pc">
    </td>
    <td style="width: 90px;">
        <input type="number" step="0.01" min="0.01" name="{{ $prefix }}[{{ $index }}][quantity]" class="form-control form-control-sm row-qty" value="1" required>
    </td>
    <td style="width: 100px;">
        <input type="number" step="0.01" min="0" name="{{ $prefix }}[{{ $index }}][price]" class="form-control form-control-sm row-rate" value="0" required>
    </td>
    <td style="width: 110px;">
        <input type="number" step="0.01" min="0" name="{{ $prefix }}[{{ $index }}][amount]" class="form-control form-control-sm row-amount" value="0" required>
    </td>
    <td style="width: 40px;">
        <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove row"><i class="bi bi-x"></i></button>
    </td>
</tr>
