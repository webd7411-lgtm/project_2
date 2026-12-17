@php
    $selectedPurchases = old('purchase_ids', isset($bilty) ? $bilty->purchases->pluck('id')->all() : ($preselected ?? []));
@endphp

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Bilty Number <span class="text-danger">*</span></label>
        <input type="text" name="bilty_number" class="form-control" value="{{ old('bilty_number', $bilty->bilty_number ?? $biltyNumber ?? '') }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Transport Company</label>
        <input type="text" name="transport_company" class="form-control" value="{{ old('transport_company', $bilty->transport_company ?? '') }}" placeholder="e.g. Nadeem Goods Transport">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Vehicle Number</label>
        <input type="text" name="vehicle_number" class="form-control" value="{{ old('vehicle_number', $bilty->vehicle_number ?? '') }}" placeholder="e.g. LES-1234">
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Bilty Date</label>
        <input type="date" name="bilty_date" class="form-control" value="{{ old('bilty_date', isset($bilty) && $bilty->bilty_date ? $bilty->bilty_date->format('Y-m-d') : date('Y-m-d')) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Dispatch Date</label>
        <input type="date" name="dispatch_date" class="form-control" value="{{ old('dispatch_date', isset($bilty) && $bilty->dispatch_date ? $bilty->dispatch_date->format('Y-m-d') : date('Y-m-d')) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Expected Arrival</label>
        <input type="date" name="expected_arrival_date" class="form-control" value="{{ old('expected_arrival_date', isset($bilty) && $bilty->expected_arrival_date ? $bilty->expected_arrival_date->format('Y-m-d') : '') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Status</label>
        <select name="status" class="form-select">
            @foreach(['in_transit' => 'In Transit', 'arrived' => 'Arrived', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" {{ old('status', $bilty->status ?? 'in_transit') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Origin City</label>
        <input type="text" name="origin_city" class="form-control" value="{{ old('origin_city', $bilty->origin_city ?? '') }}" placeholder="e.g. Faisalabad">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Destination City</label>
        <input type="text" name="destination_city" class="form-control" value="{{ old('destination_city', $bilty->destination_city ?? '') }}" placeholder="e.g. Lahore">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Driver Name</label>
        <input type="text" name="driver_name" class="form-control" value="{{ old('driver_name', $bilty->driver_name ?? '') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label fw-bold">Bilty Document / Image</label>
        <input type="file" name="attachment" class="form-control" accept="image/*,application/pdf">
        @if(!empty($bilty?->attachment_path))
            <small class="text-muted">Current: <a href="{{ asset('storage/' . $bilty->attachment_path) }}" target="_blank">View</a></small>
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Transport Charges (Rs)</label>
        <input type="number" step="0.01" min="0" name="transport_charges" class="form-control" value="{{ old('transport_charges', $bilty->transport_charges ?? 0) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Bilty Charges (Rs)</label>
        <input type="number" step="0.01" min="0" name="bilty_charges" class="form-control" value="{{ old('bilty_charges', $bilty->bilty_charges ?? 0) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Other Transport Expenses (Rs)</label>
        <input type="number" step="0.01" min="0" name="other_charges" class="form-control" value="{{ old('other_charges', $bilty->other_charges ?? 0) }}">
    </div>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Remarks</label>
    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks', $bilty->remarks ?? '') }}</textarea>
</div>

<div class="card border-primary mb-3">
    <div class="card-header bg-primary text-white py-2">
        <i class="bi bi-link-45deg me-1"></i> Linked Purchases <span class="text-white-50 small">(ek bilty par ek ya zyada purchases)</span>
    </div>
    <div class="card-body">
        @error('purchase_ids') <div class="alert alert-danger py-1 small">{{ $message }}</div> @enderror
        <div class="table-responsive" style="max-height: 340px; overflow-y:auto;">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th style="width:40px"></th>
                        <th>Purchase #</th>
                        <th>Supplier</th>
                        <th>Date</th>
                        <th class="text-end">Ordered</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                    <tr>
                        <td><input class="form-check-input" type="checkbox" name="purchase_ids[]" value="{{ $purchase->id }}" {{ in_array($purchase->id, $selectedPurchases) ? 'checked' : '' }}></td>
                        <td class="fw-semibold font-monospace">{{ $purchase->purchase_number }}</td>
                        <td>{{ $purchase->supplier->name ?? '-' }}</td>
                        <td class="small">{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d M Y') }}</td>
                        <td class="text-end">{{ fmt_qty($purchase->ordered_quantity) }}</td>
                        <td class="text-center"><span class="badge bg-{{ $purchase->status_color }}">{{ $purchase->status_label }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Koi pending purchase nahi hai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
