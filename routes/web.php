<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\BuilderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\EmailConfirmationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteEventController;
use App\Http\Controllers\SiteImageController;
use App\Http\Controllers\SiteVideoController;
use App\Http\Controllers\Store;
use App\Http\Middleware\NeedsStore;
use Illuminate\Support\Facades\Route;

// Everything on a subdomain goes to its website. No session or login exists there, so it must come first.
Route::domain('{subdomain}.'.config('sites.root_domain'))
    ->withoutMiddleware('web')
    ->middleware('throttle:120,1,events')
    ->post('/_events', [SiteEventController::class, 'store'])
    ->where(['subdomain' => '[^.]+'])
    ->name('site.events');
Route::domain('{subdomain}.'.config('sites.root_domain'))->withoutMiddleware('web')->where(['subdomain' => '[^.]+'])->group(function () {
    Route::post('/_cart', [ShopController::class, 'cart'])->middleware('throttle:120,1,cart')->name('site.cart');
    Route::post('/_checkout', [ShopController::class, 'checkout'])->middleware('throttle:10,1,checkout')->name('site.checkout');
});
Route::domain('{subdomain}.'.config('sites.root_domain'))
    ->withoutMiddleware('web')
    ->any('/{path?}', [SiteController::class, 'show'])
    ->where(['subdomain' => '[^.]+', 'path' => '.*'])
    ->name('site');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/designs/{template}/{name?}/{path?}', [HomeController::class, 'design'])
    ->where(['name' => '[a-z0-9-]{1,'.config('sites.max_length').'}', 'path' => '.*'])
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1,designs')
    ->name('design');

// Runs without a session: it can overlap with a form submit and would otherwise use up its error messages.
Route::get('/availability', [DomainController::class, 'availability'])
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1')
    ->name('availability');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/back-to-admin', [Admin\LoginAsController::class, 'destroy'])->name('login-as.stop');

    // Open before the email is confirmed, so a mistyped email can be corrected.
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::middleware('throttle:10,1')->group(function () {
        Route::put('/account/email', [AccountController::class, 'updateEmail'])->name('account.email');
        Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    });

    Route::get('/confirm-email', [EmailConfirmationController::class, 'show'])->name('verification.notice');
    Route::post('/confirm-email', [EmailConfirmationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/confirm-email/{id}/{hash}', [EmailConfirmationController::class, 'confirm'])->middleware('signed')->name('verification.verify');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/new', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceController::class, 'store'])->middleware('throttle:10,1')->block()->name('services.store');
    Route::get('/domains', [DomainController::class, 'index'])->name('domains');
    Route::get('/orders/{order}', [OrderPaymentController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}', [OrderPaymentController::class, 'store'])->middleware('throttle:10,1')->name('orders.pay');
    Route::delete('/orders/{order}', [OrderPaymentController::class, 'destroy'])->name('orders.cancel');
});

Route::middleware(['auth', 'verified', 'can:update,site'])->prefix('services/{site}')->name('builder.')->group(function () {
    Route::get('/builder', [BuilderController::class, 'show'])->name('show');
    Route::post('/builder', [BuilderController::class, 'start'])->name('start');
    Route::put('/builder', [BuilderController::class, 'save'])->middleware('throttle:240,1')->name('save');
    Route::get('/builder/canvas', [BuilderController::class, 'canvas'])->name('canvas');
    Route::get('/builder/template/{template}', [BuilderController::class, 'template'])->name('template');
    Route::post('/publish', [BuilderController::class, 'publish'])->name('publish');
    Route::delete('/changes', [BuilderController::class, 'discard'])->name('discard');
    Route::get('/preview/{path?}', [BuilderController::class, 'preview'])->where('path', '.*')->name('preview');

    Route::post('/images', [SiteImageController::class, 'store'])->middleware('throttle:60,1')->name('images.store');
    Route::post('/videos', [SiteVideoController::class, 'store'])->middleware('throttle:20,1')->name('videos.store');
    Route::delete('/videos/{video}', [SiteVideoController::class, 'destroy'])->scopeBindings()->name('videos.destroy');
    Route::delete('/images/{image}', [SiteImageController::class, 'destroy'])->scopeBindings()->name('images.destroy');
});

Route::middleware(['auth', 'verified', 'can:update,site'])->prefix('services/{site}')->group(function () {
    Route::get('/analytics', AnalyticsController::class)->name('analytics');

    Route::prefix('store')->name('store.')->scopeBindings()->group(function () {
        Route::get('/', [Store\StoreController::class, 'show'])->name('show');
        Route::post('/', [Store\StoreController::class, 'open'])->name('open');

        Route::middleware(NeedsStore::class)->group(function () {
            Route::get('/customers', [Store\StoreController::class, 'customers'])->name('customers');
            Route::get('/settings', [Store\StoreController::class, 'settings'])->name('settings');
            Route::put('/settings', [Store\StoreController::class, 'update'])->name('update');
            Route::delete('/samples', [Store\StoreController::class, 'clear'])->name('clear');

            Route::get('/orders', [Store\OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [Store\OrderController::class, 'show'])->name('orders.show');
            Route::put('/orders/{order}', [Store\OrderController::class, 'update'])->name('orders.update');

            Route::resource('products', Store\ProductController::class)->except('show');
            Route::put('/categories/{category}', [Store\ProductController::class, 'renameCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [Store\ProductController::class, 'destroyCategory'])->name('categories.destroy');

            Route::resource('discounts', Store\DiscountController::class)->only('index', 'store', 'update', 'destroy');
        });
    });
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\OverviewController::class)->name('overview');
    Route::get('/activity', Admin\ActivityController::class)->name('activity');
    Route::get('/templates', Admin\TemplateController::class)->name('templates');
    Route::get('/requests', [Admin\SubdomainRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/{subdomainRequest}/approve', [Admin\SubdomainRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{subdomainRequest}/reject', [Admin\SubdomainRequestController::class, 'reject'])->name('requests.reject');
    Route::post('/requests/{subdomainRequest}/ask-again', [Admin\SubdomainRequestController::class, 'askAgain'])->name('requests.ask');
    Route::get('/payments/{payment}/receipt', [Admin\SubdomainRequestController::class, 'receipt'])->name('payments.receipt');
    Route::get('/prices', [Admin\PriceController::class, 'edit'])->name('prices.edit');
    Route::put('/prices', [Admin\PriceController::class, 'update'])->name('prices.update');
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/confirm', [Admin\UserController::class, 'confirm'])->name('users.confirm');
    Route::post('/users/{user}/disable', [Admin\UserController::class, 'disable'])->name('users.disable');
    Route::post('/users/{user}/enable', [Admin\UserController::class, 'enable'])->name('users.enable');
    Route::post('/users/{user}/reset-link', [Admin\UserController::class, 'resetLink'])->middleware('throttle:6,1')->name('users.reset');
    Route::put('/users/{user}/admin', [Admin\UserController::class, 'rights'])->middleware('throttle:10,1')->name('users.rights');
    Route::post('/users/{user}/login-as', [Admin\LoginAsController::class, 'store'])->name('users.login-as');
    Route::get('/websites', [Admin\WebsiteController::class, 'index'])->name('websites.index');
    Route::get('/websites/{site}', [Admin\WebsiteController::class, 'show'])->name('websites.show');
    Route::delete('/websites/{site}', [Admin\WebsiteController::class, 'destroy'])->name('websites.destroy');
    Route::post('/websites/{site}/disable', [Admin\WebsiteController::class, 'disable'])->name('websites.disable');
    Route::post('/websites/{site}/enable', [Admin\WebsiteController::class, 'enable'])->name('websites.enable');
    Route::get('/email', [Admin\EmailSettingsController::class, 'edit'])->name('email.edit');
    Route::put('/email', [Admin\EmailSettingsController::class, 'update'])->middleware('throttle:10,1')->name('email.update');
    Route::delete('/email', [Admin\EmailSettingsController::class, 'destroy'])->name('email.destroy');
});
