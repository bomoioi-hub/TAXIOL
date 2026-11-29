<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DriverVerificationController;
use App\Http\Controllers\Admin\PricingRuleController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\StatsSettingsController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VehicleCategoryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Driver\DashboardController as DriverDashboardController;
use App\Http\Controllers\Driver\OfferController as DriverOfferController;
use App\Http\Controllers\Driver\RegistrationController as DriverRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Passenger\BookingController as PassengerBookingController;
use App\Http\Controllers\Passenger\DashboardController as PassengerDashboardController;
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
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->middleware('permission:dashboard.view')
                ->name('dashboard');

            Route::middleware('permission:users.manage')
                ->prefix('pengemudi')->name('drivers.')
                ->group(function () {
                    Route::get('/', [DriverVerificationController::class, 'index'])->name('index');
                    Route::get('/dokumen/{document}', [DriverVerificationController::class, 'document'])->name('document');
                    Route::get('/{driver}', [DriverVerificationController::class, 'show'])->name('show');
                    Route::post('/{driver}/setujui', [DriverVerificationController::class, 'approve'])->name('approve');
                    Route::post('/{driver}/tolak', [DriverVerificationController::class, 'reject'])->name('reject');
                });

            Route::middleware('permission:users.manage')
                ->prefix('pengguna')->name('users.')
                ->group(function () {
                    Route::get('/', [AdminUserController::class, 'index'])->name('index');
                    Route::get('/{user}/ubah', [AdminUserController::class, 'edit'])->name('edit');
                    Route::put('/{user}', [AdminUserController::class, 'update'])->name('update');
                });

            Route::middleware('permission:categories.manage')
                ->prefix('kategori-armada')->name('categories.')
                ->group(function () {
                    Route::get('/', [VehicleCategoryController::class, 'index'])->name('index');
                    Route::get('/tambah', [VehicleCategoryController::class, 'create'])->name('create');
                    Route::post('/', [VehicleCategoryController::class, 'store'])->name('store');
                    Route::get('/{category}/ubah', [VehicleCategoryController::class, 'edit'])->name('edit');
                    Route::put('/{category}', [VehicleCategoryController::class, 'update'])->name('update');
                });

            Route::middleware('permission:pricing.manage')
                ->prefix('tarif')->name('pricing.')
                ->group(function () {
                    Route::get('/', [PricingRuleController::class, 'index'])->name('index');
