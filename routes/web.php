<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CourierController as AdminCourierController;
use App\Http\Controllers\Admin\DeliveryZoneController as AdminDeliveryZoneController;
use App\Http\Controllers\Admin\DiscountController as AdminDiscountController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartDiscountController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OffersController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/shop')->name('home');

// Starter kit: team dashboard URL. DashboardController only redirects.
Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');

    Route::get('/my-orders', [OrderController::class, 'index'])->name('orders.index');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::put('/wishlist/{product}', [WishlistController::class, 'set'])->name('wishlist.set');
});

// Shop
Route::get('/shop', [ProductController::class, 'index'])->name('shop');
Route::get('/shop/{product:slug}', [ProductController::class, 'show'])->name('shop.show');
Route::get('/offers', [OffersController::class, 'index'])->name('offers.index');

// Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/discount', [CartDiscountController::class, 'store'])->name('cart.discount.store');
Route::delete('/cart/discount', [CartDiscountController::class, 'destroy'])->name('cart.discount.destroy');
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

// Checkout and orders (the tracking code is the access key)
Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:10,1')->name('orders.cancel');

// Tracking
Route::get('/track', [TrackController::class, 'create'])->name('track.create');
Route::post('/track', [TrackController::class, 'store'])->middleware('throttle:10,1')->name('track.store');
Route::post('/track/resend', [TrackController::class, 'resend'])->middleware('throttle:5,1')->name('track.resend');

// Admin
Route::prefix('admin')->middleware(['auth', EnsureAdmin::class])->group(function () {
    Route::get('orders', [AdminOrderController::class, 'index'])->name('admin.orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
    Route::patch('orders/{order}', [AdminOrderController::class, 'update'])->name('admin.orders.update');
    Route::patch('orders/{order}/courier', [AdminOrderController::class, 'courier'])->name('admin.orders.courier');
    Route::post('orders/{order}/sent', [AdminOrderController::class, 'markSent'])->name('admin.orders.sent');
    Route::patch('orders/{order}/delivery', [AdminOrderController::class, 'delivery'])->name('admin.orders.delivery');

    Route::resource('products', AdminProductController::class)->except('show')->names('admin.products');
    Route::resource('categories', AdminCategoryController::class)->only(['index', 'store', 'update', 'destroy'])->names('admin.categories');
    Route::resource('couriers', AdminCourierController::class)->except('show')->names('admin.couriers');
    Route::resource('discounts', AdminDiscountController::class)->except('show')->names('admin.discounts');

    Route::resource('delivery-zones', AdminDeliveryZoneController::class)
        ->except('show')
        ->parameters(['delivery-zones' => 'zone'])
        ->names('admin.delivery-zones');

    Route::get('settings', [AdminSettingsController::class, 'edit'])->name('admin.settings.edit');
    Route::put('settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');
});

require __DIR__.'/settings.php';
