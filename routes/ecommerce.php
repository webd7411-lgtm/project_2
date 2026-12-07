<?php

use App\Http\Controllers\Admin\Ecommerce\CatalogController;
use App\Http\Controllers\Admin\Ecommerce\ContentController;
use App\Http\Controllers\Admin\Ecommerce\CouponController;
use App\Http\Controllers\Admin\Ecommerce\CustomerController as EcomCustomerController;
use App\Http\Controllers\Admin\Ecommerce\DashboardController as EcomDashboardController;
use App\Http\Controllers\Admin\Ecommerce\OrderController as EcomOrderController;
use App\Http\Controllers\Admin\Ecommerce\ReviewController as EcomReviewController;
use App\Http\Controllers\Admin\Ecommerce\SettingsController as EcomSettingsController;
use App\Http\Controllers\Shop\AccountController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\NewsletterController;
use App\Http\Controllers\Shop\ReviewController;
use App\Http\Controllers\Shop\ShopController;
use App\Http\Controllers\Shop\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public storefront (root domain)
|--------------------------------------------------------------------------
*/
Route::middleware(['ecom.context', 'ecom.enabled'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('shop.home');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
    Route::get('/category/{slug}', [ShopController::class, 'category'])->name('shop.category');
    Route::get('/collection/{type}', [ShopController::class, 'collection'])
        ->whereIn('type', ['new', 'featured', 'best', 'trending', 'volume', 'set', 'sale'])
        ->name('shop.collection');
    Route::get('/search', [ShopController::class, 'search'])->name('shop.search');
    Route::get('/product/{slug}', [ShopController::class, 'product'])->name('shop.product');
    Route::post('/product/{slug}/review', [ReviewController::class, 'store'])->middleware('throttle:6,1')->name('shop.review.store');

    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('shop.cart');
    Route::get('/cart/summary', [CartController::class, 'summary'])->name('shop.cart.summary');
    Route::post('/cart/add', [CartController::class, 'add'])->middleware('throttle:60,1')->name('shop.cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('shop.cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('shop.cart.remove');
    Route::post('/cart/clear', [CartController::class, 'clear'])->name('shop.cart.clear');
    Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('shop.cart.coupon');
    Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('shop.cart.coupon.remove');

    // Checkout / orders
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('shop.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:12,1')->name('shop.checkout.store');
    Route::get('/order/{number}/confirmation', [CheckoutController::class, 'confirmation'])->name('shop.order.confirmation');
    Route::get('/track-order', [CheckoutController::class, 'trackForm'])->name('shop.track');
    Route::post('/track-order', [CheckoutController::class, 'track'])->middleware('throttle:12,1')->name('shop.track.submit');

    // Content & utilities
    Route::get('/about', [HomeController::class, 'about'])->name('shop.about');
    Route::get('/contact', [HomeController::class, 'contact'])->name('shop.contact');
    Route::post('/contact', [HomeController::class, 'contactSend'])->middleware('throttle:6,1')->name('shop.contact.send');
    Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:10,1')->name('shop.newsletter');
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('shop.sitemap');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('shop.robots');

    // Optional customer accounts
    Route::prefix('account')->name('shop.account.')->group(function () {
        Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
        Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
        Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
        Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
        Route::get('/forgot-password', [AccountController::class, 'forgotForm'])->name('password.request');
        Route::post('/forgot-password', [AccountController::class, 'sendReset'])->middleware('throttle:6,1')->name('password.email');
        Route::get('/reset-password/{token}', [AccountController::class, 'resetForm'])->name('password.reset');
        Route::post('/reset-password', [AccountController::class, 'reset'])->middleware('throttle:6,1')->name('password.store');

        Route::middleware('ecom.auth')->group(function () {
            Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
            Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
            Route::put('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
            Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
            Route::get('/orders/{number}', [AccountController::class, 'order'])->name('order');
            Route::get('/addresses', [AccountController::class, 'addresses'])->name('addresses');
            Route::post('/addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
            Route::delete('/addresses/{address}', [AccountController::class, 'deleteAddress'])->name('addresses.delete');
            Route::post('/addresses/{address}/default', [AccountController::class, 'defaultAddress'])->name('addresses.default');
        });
    });
});

/*
|--------------------------------------------------------------------------
| E-Commerce management inside the existing software
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'ecom.enabled'])
    ->prefix('admin/ecommerce')
    ->name('admin.ecommerce.')
    ->group(function () {
        Route::get('/', [EcomDashboardController::class, 'index'])->name('dashboard');

        // Settings
        Route::get('/settings', [EcomSettingsController::class, 'index'])->name('settings');
        Route::post('/settings', [EcomSettingsController::class, 'update'])->name('settings.update');

        // Catalogue publishing
        Route::get('/products', [CatalogController::class, 'products'])->name('products');
        Route::put('/products/{product}', [CatalogController::class, 'updateProduct'])->name('products.update');
        Route::post('/products/{product}/toggle', [CatalogController::class, 'togglePublish'])->name('products.toggle');
        Route::post('/products/bulk', [CatalogController::class, 'bulk'])->name('products.bulk');
        Route::post('/products/sync', [CatalogController::class, 'sync'])->name('products.sync');
        Route::get('/categories', [CatalogController::class, 'categories'])->name('categories');
        Route::put('/categories/{category}', [CatalogController::class, 'updateCategory'])->name('categories.update');

        // Homepage content
        Route::get('/content', [ContentController::class, 'index'])->name('content');
        Route::post('/banners', [ContentController::class, 'bannerStore'])->name('banners.store');
        Route::put('/banners/{banner}', [ContentController::class, 'bannerUpdate'])->name('banners.update');
        Route::delete('/banners/{banner}', [ContentController::class, 'bannerDestroy'])->name('banners.destroy');
        Route::put('/sections/{section}', [ContentController::class, 'sectionUpdate'])->name('sections.update');
        Route::post('/testimonials', [ContentController::class, 'testimonialStore'])->name('testimonials.store');
        Route::put('/testimonials/{testimonial}', [ContentController::class, 'testimonialUpdate'])->name('testimonials.update');
        Route::delete('/testimonials/{testimonial}', [ContentController::class, 'testimonialDestroy'])->name('testimonials.destroy');
        Route::post('/gallery', [ContentController::class, 'galleryStore'])->name('gallery.store');
        Route::delete('/gallery/{gallery}', [ContentController::class, 'galleryDestroy'])->name('gallery.destroy');

        // Website orders
        Route::get('/orders', [EcomOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [EcomOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/status', [EcomOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/confirm', [EcomOrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('/orders/{order}/paid', [EcomOrderController::class, 'markPaid'])->name('orders.paid');
        Route::post('/orders/{order}/cancel', [EcomOrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/orders/{order}/invoice', [EcomOrderController::class, 'invoice'])->name('orders.invoice');

        // Promotions
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::post('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

        // Customers & reviews
        Route::get('/customers', [EcomCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [EcomCustomerController::class, 'show'])->name('customers.show');
        Route::get('/reviews', [EcomReviewController::class, 'index'])->name('reviews');
        Route::post('/reviews/{review}/approve', [EcomReviewController::class, 'approve'])->name('reviews.approve');
        Route::delete('/reviews/{review}', [EcomReviewController::class, 'destroy'])->name('reviews.destroy');
    });

/*
|--------------------------------------------------------------------------
| Management software entry point: /software
|--------------------------------------------------------------------------
*/
Route::get('/software', function () {
    return auth()->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
})->name('software');

Route::get('/software/login', function () {
    return auth()->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
})->name('software.login');

Route::get('/software/{any}', function (string $any) {
    if (!auth()->check()) {
        return redirect()->route('login')->with('status', 'Please sign in to access the management software.');
    }

    return redirect('/admin/' . ltrim($any, '/'));
})->where('any', '.*')->name('software.any');
