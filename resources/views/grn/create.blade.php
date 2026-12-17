@extends('admin.layouts.app')

@section('title', 'Receive Goods - ' . $purchase->purchase_number)

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0"><i class="bi bi-box-arrow-in-down me-2"></i>Goods Receiving (GRN)</h5>
                <small class="text-white-50">Purchase {{ $purchase->purchase_number }} • {{ $purchase->supplier->name ?? '' }}</small>
            </div>
            <a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Purchase</a>
        </div>
        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Ordered</div><div class="fw-bold">{{ fmt_qty($totals['ordered']) }}</div></div></div>
                <div class="col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Already Received</div><div class="fw-bold text-success">{{ fmt_qty($totals['received']) }}</div></div></div>
                <div class="col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Damaged / Short</div><div class="fw-bold text-warning">{{ fmt_qty($totals['damaged']) }} / {{ fmt_qty($totals['short']) }}</div></div></div>
                <div class="col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Pending</div><div class="fw-bold text-danger">{{ fmt_qty($totals['pending']) }}</div></div></div>
            </div>

            @if(session('error'))
                <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
            @endif

            <form action="{{ route('admin.purchases.receive.store', $purchase) }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">GRN Number</label>
                        <input type="text" name="grn_number" class="form-control" value="{{ old('grn_number', $grnNumber) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">Receipt Date</label>
                        <input type="date" name="receipt_date" class="form-control" value="{{ old('receipt_date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">Bilty / Shipment</label>
                        <select name="bilty_id" class="form-select">
                            <option value="">-- No specific bilty --</option>
                            @foreach($purchase->bilties as $bilty)
                                <option value="{{ $bilty->id }}" {{ old('bilty_id') == $bilty->id ? 'selected' : '' }}>{{ $bilty->bilty_number }} ({{ $bilty->transport_company ?: 'Transport' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">Remarks</label>
                        <input type="text" name="remarks" class="form-control" value="{{ old('remarks') }}" placeholder="Optional">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-muted">
                                <th style="min-width:200px">Product</th>
                                <th class="text-center">Ordered</th>
                                <th class="text-center">Received</th>
                                <th class="text-center">Pending</th>
                                <th style="width:130px">Receive Unit</th>
                                <th style="width:120px" class="text-center">Receiving</th>
                                <th style="width:110px" class="text-center">Damaged</th>
                                <th style="width:110px" class="text-center">Short</th>
                                <th style="min-width:140px">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchase->items as $index => $item)
                                @php
                                    $product = $item->product;
                                    $unit = $product->unit ?? 'pc';
                                    $pending = (float) $item->pending_quantity;
                                    $canSet = $product && $product->isSet() && $product->conversion_factor > 1;
                                @endphp
                                <tr class="grn-row" data-pending="{{ $pending }}" data-factor="{{ $canSet ? (float) $product->conversion_factor : 1 }}">
                                    <td>
                                        <div class="fw-semibold">{{ $product->name ?? 'Deleted product' }}</div>
                                        @if($item->variant)
                                            <span class="badge bg-primary bg-opacity-10 text-primary border">{{ $item->variant->name }}</span>
                                        @endif
                                        <div class="small text-muted">
                                            @if($canSet)
                                                1 {{ $product->sub_unit ?: 'Set' }} = {{ fmt_qty($product->conversion_factor) }} {{ $unit }}
                                            @else
                                                Unit: {{ $unit }}
                                            @endif
                                        </div>
                                        <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $item->id }}">
                                    </td>
                                    <td class="text-center">{{ fmt_qty($item->quantity) }} <small class="text-muted">{{ $unit }}</small></td>
                                    <td class="text-center text-success">{{ fmt_qty($item->received_quantity) }}</td>
                                    <td class="text-center text-danger fw-semibold">{{ fmt_qty($pending) }}</td>
                                    <td>
                                        <select name="items[{{ $index }}][unit]" class="form-select form-select-sm unit-choice" onchange="updateRow(this)">
                                            <option value="{{ $unit }}">{{ $unit }} (base)</option>
                                            @if($canSet)
                                                <option value="{{ $product->sub_unit ?: 'Set' }}">{{ $product->sub_unit ?: 'Set' }} ({{ fmt_qty($product->conversion_factor) }} {{ $unit }})</option>
                                            @endif
                                        </select>
                                    </td>
                                    <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][received]" class="form-control form-control-sm text-center qty-received" value="{{ old('items.' . $index . '.received') }}" oninput="updateRow(this)" placeholder="0"></td>
                                    <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][damaged]" class="form-control form-control-sm text-center qty-damaged" value="{{ old('items.' . $index . '.damaged') }}" placeholder="0"></td>
                                    <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][short]" class="form-control form-control-sm text-center qty-short" value="{{ old('items.' . $index . '.short') }}" placeholder="0"></td>
                                    <td><input type="text" name="items[{{ $index }}][remarks]" class="form-control form-control-sm" value="{{ old('items.' . $index . '.remarks') }}"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="alert alert-info py-2 small mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Sirf <strong>Receiving</strong> quantity physical stock me add hoti hai. Damaged stock saleable nahi banta; Short quantity supplier/transport reconciliation ke liye record hoti hai.
                </div>

                <button type="submit" class="btn btn-success px-4"><i class="bi bi-check2-circle me-1"></i> Save Receiving</button>
                <a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-outline-secondary ms-2">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateRow(el) {
    const row = el.closest('.grn-row');
    if (!row) return;

    const pendingBase = parseFloat(row.dataset.pending) || 0;
    const factor = parseFloat(row.dataset.factor) || 1;
    const unitSelect = row.querySelector('.unit-choice');
    const chosenUnit = unitSelect ? unitSelect.value : '';
    const isSet = factor > 1 && chosenUnit && chosenUnit.toLowerCase() !== (unitSelect.options[0].value || '').toLowerCase();
    const unitFactor = isSet ? factor : 1;

    const received = parseFloat(row.querySelector('.qty-received').value) || 0;
    const damaged = parseFloat(row.querySelector('.qty-damaged').value) || 0;
    const short = parseFloat(row.querySelector('.qty-short').value) || 0;
    const totalBase = (received + damaged + short) * unitFactor;
    const receivedInput = row.querySelector('.qty-received');

    if (totalBase > pendingBase + 0.0001) {
        receivedInput.classList.add('is-invalid');
        receivedInput.title = 'Pending quantity se zyada nahi ho sakti (' + pendingBase + ' base units).';
    } else {
        receivedInput.classList.remove('is-invalid');
        receivedInput.removeAttribute('title');
    }
}
</script>
@endpush
