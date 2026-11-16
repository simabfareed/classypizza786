<?php

use App\Http\Controllers\Admin\OrderPrintController;
use App\Http\Controllers\Admin\SubscriberExportController;
use App\Http\Controllers\LogoutController;
use App\Livewire\Account;
use App\Livewire\Admin;
use App\Livewire\Auth;
use App\Livewire\Store;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/
Route::livewire('/', Store\Home::class)->name('home');
Route::livewire('/menu', Store\Menu::class)->name('menu');
Route::livewire('/checkout', Store\Checkout::class)->name('checkout');
Route::livewire('/track', Store\TrackOrder::class)->name('orders.track');
Route::livewire('/orders/{order}', Store\OrderStatus::class)->name('orders.show');
Route::livewire('/contact', Store\Contact::class)->name('contact');

/*
|--------------------------------------------------------------------------
| Customer accounts
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::livewire('/login', Auth\Login::class)->name('login');
    Route::livewire('/register', Auth\Register::class)->name('register');
    Route::livewire('/forgot-password', Auth\ForgotPassword::class)->name('password.request');
    Route::livewire('/reset-password/{token}', Auth\ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::livewire('/account', Account\Dashboard::class)->name('account');
});

Route::post('/logout', LogoutController::class)->name('logout');

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/login', Admin\Login::class)->middleware('guest')->name('login');

    Route::middleware('admin')->group(function () {
        Route::livewire('/', Admin\Dashboard::class)->name('dashboard');
        Route::livewire('/orders', Admin\Orders\Index::class)->name('orders.index');
        Route::livewire('/orders/{order}', Admin\Orders\Show::class)->name('orders.show');
        Route::get('/orders/{order}/print', OrderPrintController::class)->name('orders.print');
        Route::livewire('/customers', Admin\Customers::class)->name('customers');
        Route::livewire('/menu', Admin\Menu\Items::class)->name('menu.items');
        Route::livewire('/menu/options', Admin\Menu\ModifierGroups::class)->name('menu.modifiers');
        Route::livewire('/categories', Admin\Categories::class)->name('categories');
        Route::livewire('/offers', Admin\Offers::class)->name('offers');
        Route::livewire('/coupons', Admin\Coupons::class)->name('coupons');
        Route::livewire('/testimonials', Admin\Testimonials::class)->name('testimonials');
        Route::livewire('/subscribers', Admin\Subscribers::class)->name('subscribers');
        Route::get('/subscribers/export', SubscriberExportController::class)->name('subscribers.export');
        Route::livewire('/profile', Admin\Profile::class)->name('profile');

        // Owner-only areas
        Route::middleware('admin:admin')->group(function () {
            Route::livewire('/settings', Admin\Settings::class)->name('settings');
            Route::livewire('/team', Admin\Team::class)->name('team');
        });
    });
});
