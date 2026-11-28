<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::post('/pesan', [LandingController::class, 'search'])
    ->middleware('throttle:20,1')
    ->name('booking.search');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:super_admin,admin_operator')
        ->prefix('admin')->name('admin.')
        ->group(function () {
            Route::view('/dashboard', 'roles.dashboard', ['title' => 'Dashboard Administrator'])
                ->name('dashboard');
        });

    Route::middleware('role:passenger')
        ->prefix('penumpang')->name('passenger.')
        ->group(function () {
            Route::view('/dashboard', 'roles.dashboard', ['title' => 'Dashboard Penumpang'])
                ->name('dashboard');
        });

    Route::middleware('role:driver')
        ->prefix('driver')->name('driver.')
        ->group(function () {
            Route::view('/dashboard', 'roles.dashboard', ['title' => 'Dashboard Pengemudi'])
                ->name('dashboard');
        });
});
