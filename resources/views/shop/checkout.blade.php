@extends('shop.layouts.app')

@section('title', 'Checkout — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Secure checkout</p>
            <h1>Complete your order</h1>
            <p>Delivery details and payment, in one considered step.</p>
        </div>
    </div>
</section>

<section class="section section-checkout">
    <div class="container-fluid px-3 px-lg-5">
        <form action="{{ route('shop.checkout.store') }}" method="POST" class="checkout-layout" id="checkoutForm">
            @csrf
            <div class="checkout-main">
                <div class="checkout-card reveal">
                    <div class="checkout-card-head">
                        <span class="step-number">01</span>
                        <h2>Contact & delivery</h2>
                    </div>
                    <div class="form-row">
                        <label>Full name *
                            <input type="text" name="name" value="{{ old('name', $customer?->name ?? $defaultAddress?->name) }}" required autocomplete="name">
                            @error('name')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <label>Mobile number *
                            <input type="tel" name="phone" value="{{ old('phone', $customer?->phone ?? $defaultAddress?->phone) }}" required autocomplete="tel" placeholder="03xx xxxxxxx">
                            @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                    <div class="form-row">
                        <label>Email (optional)
                            <input type="email" name="email" value="{{ old('email', $customer?->email) }}" autocomplete="email">
                            @error('email')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <label>City *
                            <select name="city" required id="citySelect" autocomplete="address-level2">
                                <option value="">Select your city</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city }}" @selected(old('city', $defaultAddress?->city) === $city)>{{ $city }}</option>
                                @endforeach
                            </select>
                            @error('city')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                    <label>Complete delivery address *
                        <textarea name="address" rows="3" required autocomplete="street-address" placeholder="House / street / area, landmark">{{ old('address', $defaultAddress?->address) }}</textarea>
                        @error('address')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label>Order notes (optional)
                        <textarea name="notes" rows="2" placeholder="Anything we should know about your delivery">{{ old('notes') }}</textarea>
                    </label>
                </div>

                <div class="checkout-card reveal" style="--delay: 100ms">
                    <div class="checkout-card-head">
                        <span class="step-number">02</span>
                        <h2>Payment</h2>
                    </div>
                    <div class="payment-options">
                        @foreach($paymentMethods as $value => $label)
                            <label class="payment-option {{ $loop->first ? 'active' : '' }}">
                                <input type="radio" name="payment_method" value="{{ $value }}" @checked(old('payment_method', $loop->first ? $value : null) === $value) data-payment-option>
                                <span class="payment-icon">
                                    @if($value === 'Cash on Delivery')<i class="bi bi-cash-stack"></i>
                                    @elseif($value === 'Bank Transfer')<i class="bi bi-bank"></i>
                                    @else<i class="bi bi-credit-card"></i>@endif
                                </span>
                                <span class="payment-copy">
                                    <strong>{{ $label }}</strong>
                                    <small>
                                        @if($value === 'Cash on Delivery') Pay when your order arrives.
                                        @elseif($value === 'Bank Transfer') Transfer and confirm your payment.
                                        @else Pay securely through our online gateway.
                                        @endif
                                    </small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<span class="field-error">{{ $message }}</span>@enderror

                    @if($store->get('ecom_bank_details'))
                        <div class="payment-details" data-bank-details>
                            <p class="eyebrow">Bank details</p>
                            <p>{!! nl2br(e($store->get('ecom_bank_details'))) !!}</p>
                            <small>After transferring, our team will verify your payment.</small>
                        </div>
                    @endif
                    @if($store->get('ecom_online_note'))
                        <div class="payment-details" data-online-details>
                            <p>{{ $store->get('ecom_online_note') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <aside class="checkout-summary reveal" style="--delay: 60ms">
                <h2>Your order</h2>
                <div class="checkout-items">
                    @foreach($summary['items'] as $item)
                        <div class="checkout-item">
                            <div class="checkout-item-image">
                                @if($item['image'])
                                    <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy">
                                @else
                                    <span class="image-fallback">{{ strtoupper(substr($item['name'], 0, 1)) }}</span>
                                @endif
                                <span class="checkout-qty">{{ rtrim(rtrim(number_format($item['quantity'], 2, '.', ''), '0'), '.') }}</span>
                            </div>
                            <div class="checkout-item-copy">
                                <strong>{{ $item['name'] }}</strong>
                                <small>
                                    @if($item['variant_name']){{ $item['variant_name'] }} · @endif
                                    @if($item['mode'] === 'set') Complete set
                                    @elseif($item['mode'] === 'piece') Single piece
                                    @else {{ ucfirst($item['mode']) }} @endif
                                </small>
                            </div>
                            <span class="checkout-item-total">{{ $store->money($item['unit_price'] * $item['quantity']) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="summary-rows">
                    <div><span>Subtotal</span><span>{{ $summary['subtotal_label'] }}</span></div>
                    @if($summary['discount'] > 0)<div class="discount-row"><span>Discount</span><span>−{{ $summary['discount_label'] }}</span></div>@endif
                    <div><span>Shipping</span><span id="checkoutShipping">{{ $summary['shipping_label'] }}</span></div>
                    <div class="summary-total"><span>Total</span><span id="checkoutTotal">{{ $summary['total_label'] }}</span></div>
                </div>

                <button type="submit" class="btn-lux w-100" data-place-order>Place order</button>
                <p class="summary-note"><i class="bi bi-shield-lock"></i> Your details are protected. Stock is validated before your order is confirmed.</p>
                <a href="{{ route('shop.cart') }}" class="link-underline back-link"><i class="bi bi-arrow-left"></i> Back to bag</a>
            </aside>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
    window.CHECKOUT = {
        subtotal: {{ (float) $summary['subtotal'] }},
        discount: {{ (float) $summary['discount'] }},
        flat: {{ (float) $store->get('ecom_shipping_flat', 250) }},
        threshold: {{ (float) $store->get('ecom_free_shipping_threshold', 0) }},
        cityRates: @json($store->cityShippingRates()),
        symbol: @json($store->currencySymbol())
    };
</script>
@endpush
