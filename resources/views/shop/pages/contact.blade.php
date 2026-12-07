@extends('shop.layouts.app')

@section('title', 'Contact — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Client care</p>
            <h1>Contact us</h1>
            <p>We are here for sizing, styling and order questions.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="contact-layout">
            <div class="contact-info reveal">
                <div class="contact-block">
                    <span class="eyebrow">Visit</span>
                    <p>{{ $store->get('ecom_contact_address', $store->get('shop_address', 'Main Bazar, Lahore, Pakistan')) }}</p>
                </div>
                <div class="contact-block">
                    <span class="eyebrow">Call or WhatsApp</span>
                    <p><a href="tel:{{ $store->get('ecom_contact_phone', $store->get('shop_phone')) }}">{{ $store->get('ecom_contact_phone', $store->get('shop_phone', '—')) }}</a></p>
                </div>
                <div class="contact-block">
                    <span class="eyebrow">Email</span>
                    <p><a href="mailto:{{ $store->get('ecom_contact_email', $store->get('shop_email')) }}">{{ $store->get('ecom_contact_email', $store->get('shop_email', '—')) }}</a></p>
                </div>
                <div class="contact-block">
                    <span class="eyebrow">Hours</span>
                    <p>Monday – Saturday<br>11:00 – 20:00</p>
                </div>
            </div>

            <form action="{{ route('shop.contact.send') }}" method="POST" class="contact-form reveal" style="--delay: 100ms">
                @csrf
                <div class="form-row">
                    <label>Your name<input type="text" name="name" value="{{ old('name') }}" required></label>
                    <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
                </div>
                <label>Message<textarea name="message" rows="6" required>{{ old('message') }}</textarea></label>
                <button type="submit" class="btn-lux">Send message</button>
            </form>
        </div>
    </div>
</section>
@endsection
