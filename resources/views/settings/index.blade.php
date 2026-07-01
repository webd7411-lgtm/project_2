@extends('admin.layouts.app')

@section('title', 'Settings')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header"><h5 class="mb-0">Shop Settings</h5></div>
        <div class="card-body">
            <form action="{{ route('admin.settings.update') }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Shop Name</label>
                        <input type="text" name="shop_name" class="form-control" value="{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Shop Email</label>
                        <input type="email" name="shop_email" class="form-control" value="{{ \App\Models\Setting::getValue('shop_email', '') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="shop_phone" class="form-control" value="{{ \App\Models\Setting::getValue('shop_phone', '') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Currency</label>
                        <input type="text" name="currency" class="form-control" value="{{ \App\Models\Setting::getValue('currency', '$') }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" step="0.01" name="tax_rate" class="form-control" value="{{ \App\Models\Setting::getValue('tax_rate', '0') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Receipt Footer</label>
                        <input type="text" name="receipt_footer" class="form-control" value="{{ \App\Models\Setting::getValue('receipt_footer', 'Thank you for your business!') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="shop_address" class="form-control" rows="3">{{ \App\Models\Setting::getValue('shop_address', '') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </form>
        </div>
    </div>
</div>
@endsection
