<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SubdomainRequestController;
use Illuminate\Support\Facades\Route;

// Everything on a subdomain goes to its website. No session or login exists there, so it must come first.
Route::domain('{subdomain}.'.config('sites.root_domain'))
    ->withoutMiddleware('web')
    ->any('/{path?}', [SiteController::class, 'show'])
    ->where(['subdomain' => '[^.]+', 'path' => '.*'])
    ->name('site');

Route::get('/', [SubdomainRequestController::class, 'create'])->name('home');
Route::post('/requests', [SubdomainRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');

// Runs without a session: it can overlap with a form submit and would otherwise use up its error messages.
Route::get('/availability', [SubdomainRequestController::class, 'availability'])
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1')
    ->name('availability');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/requests');
    Route::get('/requests', [Admin\SubdomainRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/{subdomainRequest}/approve', [Admin\SubdomainRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{subdomainRequest}/reject', [Admin\SubdomainRequestController::class, 'reject'])->name('requests.reject');
});
