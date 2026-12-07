@extends('shop.layouts.app')

@section('title', 'My Addresses — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Client account</p>
            <h1>Addresses</h1>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="account-layout">
            @include('shop.account.partials.nav')
            <div class="account-main reveal" style="--delay: 80ms">
                <div class="account-card">
                    <h2>Saved addresses</h2>
                    @if($addresses->count())
                        <div class="address-grid">
                            @foreach($addresses as $address)
                                <div class="address-card {{ $address->is_default ? 'default' : '' }}">
                                    <div class="address-card-head">
                                        <strong>{{ $address->label ?: 'Address' }}</strong>
                                        @if($address->is_default)<span class="badge-lux">Default</span>@endif
                                    </div>
                                    <p>{{ $address->name }}<br>{{ $address->phone }}<br>{{ $address->address }}<br>{{ $address->city }}</p>
                                    <div class="address-actions">
                                        @unless($address->is_default)
                                            <form action="{{ route('shop.account.addresses.default', $address) }}" method="POST">@csrf<button type="submit">Make default</button></form>
                                        @endunless
                                        <form action="{{ route('shop.account.addresses.delete', $address) }}" method="POST">@csrf @method('DELETE')<button type="submit" class="text-danger">Remove</button></form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="muted">No saved addresses yet.</p>
                    @endif
                </div>

                <div class="account-card">
                    <h2>Add an address</h2>
                    <form action="{{ route('shop.account.addresses.store') }}" method="POST" class="auth-form">
                        @csrf
                        <div class="form-row">
                            <label>Label (optional)<input type="text" name="label" placeholder="Home, Office…"></label>
                            <label>Full name<input type="text" name="name" value="{{ old('name', $customer->name) }}" required></label>
                        </div>
                        <div class="form-row">
                            <label>Mobile number<input type="tel" name="phone" value="{{ old('phone', $customer->phone) }}" required></label>
                            <label>City<input type="text" name="city" value="{{ old('city') }}" required></label>
                        </div>
                        <label>Address<textarea name="address" rows="3" required>{{ old('address') }}</textarea></label>
                        <label class="checkbox"><input type="checkbox" name="is_default"> Set as default address</label>
                        <button type="submit" class="btn-lux">Save address</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
