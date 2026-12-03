<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ComplaintManagementController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DriverVerificationController;
use App\Http\Controllers\Admin\PricingRuleController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\StatsSettingsController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VehicleCategoryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Driver\DashboardController as DriverDashboardController;
use App\Http\Controllers\Driver\OfferController as DriverOfferController;
use App\Http\Controllers\Driver\PassengerVerificationController as DriverPassengerVerificationController;
use App\Http\Controllers\Driver\RegistrationController as DriverRegistrationController;
use App\Http\Controllers\Driver\TripController as DriverTripController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Otp\PhoneVerificationController;
use App\Http\Controllers\Passenger\BookingController as PassengerBookingController;
use App\Http\Controllers\Passenger\DashboardController as PassengerDashboardController;
use App\Http\Controllers\Passenger\VehiclePhotoController;
use App\Http\Controllers\Passenger\VerificationController as PassengerVerificationController;
use App\Http\Middleware\EnsurePhoneVerified;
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

Route::middleware('auth')
    ->prefix('verifikasi-wa')->name('otp.')
    ->group(function () {
        Route::get('/', [PhoneVerificationController::class, 'create'])->name('create');
        Route::post('/kirim', [PhoneVerificationController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('store');
        Route::get('/kode', [PhoneVerificationController::class, 'codeForm'])->name('code');
        Route::post('/kode', [PhoneVerificationController::class, 'verify'])->name('verify');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/aduan/{booking}', [ComplaintController::class, 'create'])->name('complaint.create');
    Route::post('/aduan/{booking}', [ComplaintController::class, 'store'])->name('complaint.store');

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
                    Route::post('/', [PricingRuleController::class, 'store'])->name('store');
                    Route::get('/{rule}/ubah', [PricingRuleController::class, 'edit'])->name('edit');
                    Route::put('/{rule}', [PricingRuleController::class, 'update'])->name('update');
                    Route::delete('/{rule}', [PricingRuleController::class, 'destroy'])->name('destroy');
                });

            Route::middleware('permission:promotions.manage')
                ->prefix('promo')->name('promotions.')
                ->group(function () {
                    Route::get('/', [PromotionController::class, 'index'])->name('index');
                    Route::get('/tambah', [PromotionController::class, 'create'])->name('create');
                    Route::post('/', [PromotionController::class, 'store'])->name('store');
                    Route::get('/{promotion}/ubah', [PromotionController::class, 'edit'])->name('edit');
                    Route::put('/{promotion}', [PromotionController::class, 'update'])->name('update');
                });

            Route::middleware('permission:reviews.manage')
                ->group(function () {
                    Route::prefix('testimoni')->name('testimonials.')
                        ->group(function () {
                            Route::get('/', [TestimonialController::class, 'index'])->name('index');
                            Route::get('/tambah', [TestimonialController::class, 'create'])->name('create');
                            Route::post('/', [TestimonialController::class, 'store'])->name('store');
                            Route::get('/{testimonial}/ubah', [TestimonialController::class, 'edit'])->name('edit');
                            Route::put('/{testimonial}', [TestimonialController::class, 'update'])->name('update');
                            Route::delete('/{testimonial}', [TestimonialController::class, 'destroy'])->name('destroy');
                        });

                    Route::prefix('ulasan')->name('reviews.')
                        ->group(function () {
                            Route::get('/', [ReviewModerationController::class, 'index'])->name('index');
                            Route::post('/{review}/sembunyikan', [ReviewModerationController::class, 'hide'])->name('hide');
                            Route::post('/{review}/tampilkan', [ReviewModerationController::class, 'show'])->name('show');
                        });
                });

            Route::middleware('permission:settings.manage')
                ->group(function () {
                    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
                    Route::get('/laporan/pesanan', [ReportController::class, 'bookings'])->name('reports.bookings');

                    Route::prefix('aduan')->name('complaints.')
                        ->group(function () {
                            Route::get('/', [ComplaintManagementController::class, 'index'])->name('index');
                            Route::put('/{complaint}', [ComplaintManagementController::class, 'update'])->name('update');
                        });

                    Route::prefix('pengaturan')->name('settings.')->group(function () {
                        Route::get('/statistik', [StatsSettingsController::class, 'edit'])->name('stats.edit');
                        Route::put('/statistik', [StatsSettingsController::class, 'update'])->name('stats.update');
                        Route::get('/sistem', [SystemSettingsController::class, 'edit'])->name('system.edit');
                        Route::put('/sistem', [SystemSettingsController::class, 'update'])->name('system.update');
                    });
                });
        });

    Route::middleware('role:passenger')
        ->prefix('penumpang')->name('passenger.')
        ->group(function () {
            Route::get('/dashboard', [PassengerDashboardController::class, 'index'])->name('dashboard');
        });

    Route::middleware('role:passenger')->group(function () {
        Route::middleware(['permission:bookings.create', EnsurePhoneVerified::class])->group(function () {
            Route::get('/pesan/konfirmasi', [PassengerBookingController::class, 'confirm'])->name('booking.confirm');
            Route::post('/pesan/konfirmasi', [PassengerBookingController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('booking.store');
        });

        Route::middleware('permission:bookings.view_own')->group(function () {
            Route::get('/perjalanan', [PassengerBookingController::class, 'history'])->name('booking.history');
            Route::get('/perjalanan/{booking}', [PassengerBookingController::class, 'show'])->name('booking.show');
            Route::get('/perjalanan/{booking}/status', [PassengerBookingController::class, 'status'])->name('booking.status');
        });

        Route::middleware(['permission:bookings.view_own', EnsurePhoneVerified::class])
            ->prefix('perjalanan/{booking}/keamanan')->name('passenger.verification.')
            ->group(function () {
                Route::get('/', [PassengerVerificationController::class, 'show'])->name('show');
                Route::get('/foto', VehiclePhotoController::class)->name('photo');
                Route::post('/kode', [PassengerVerificationController::class, 'issueCode'])
                    ->middleware('throttle:10,1')
                    ->name('code');
                Route::post('/plat', [PassengerVerificationController::class, 'verifyPlate'])
                    ->middleware('throttle:10,1')
                    ->name('plate');
            });

        Route::post('/perjalanan/{booking}/batal', [PassengerBookingController::class, 'cancel'])
            ->middleware('permission:bookings.cancel_own')
            ->name('booking.cancel');
    });

    Route::middleware('role:driver')
        ->prefix('driver')->name('driver.')
        ->group(function () {
            Route::get('/dashboard', [DriverDashboardController::class, 'index'])->name('dashboard');
            Route::post('/online', [DriverDashboardController::class, 'toggleOnline'])->name('toggle');
            Route::post('/lokasi', [DriverDashboardController::class, 'location'])->name('location');

            Route::get('/daftar', [DriverRegistrationController::class, 'create'])->name('register');
            Route::post('/daftar', [DriverRegistrationController::class, 'store'])->name('register.store');
            Route::post('/dokumen', [DriverRegistrationController::class, 'uploadDocument'])->name('documents.store');

            Route::post('/tawaran/{offer}/terima', [DriverOfferController::class, 'accept'])->name('offers.accept');
            Route::post('/tawaran/{offer}/tolak', [DriverOfferController::class, 'reject'])->name('offers.reject');

            Route::get('/perjalanan/{booking}', [DriverTripController::class, 'show'])->name('trip.show');
            Route::post('/perjalanan/{booking}/tiba', [DriverTripController::class, 'arrive'])->name('trip.arrive');
            Route::post('/perjalanan/{booking}/jemput', [DriverTripController::class, 'pickup'])->name('trip.pickup');
            Route::post('/perjalanan/{booking}/mulai', [DriverTripController::class, 'start'])->name('trip.start');
            Route::post('/perjalanan/{booking}/selesai', [DriverTripController::class, 'finish'])->name('trip.finish');
            Route::post('/perjalanan/{booking}/tunai', [DriverTripController::class, 'cash'])->name('trip.cash');

            Route::get('/perjalanan/{booking}/verifikasi', [DriverPassengerVerificationController::class, 'show'])
                ->name('verification.show');
            Route::post('/perjalanan/{booking}/verifikasi', [DriverPassengerVerificationController::class, 'verify'])
                ->middleware('throttle:10,1')
                ->name('verification.verify');
        });
});
