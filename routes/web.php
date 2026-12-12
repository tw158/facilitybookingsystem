<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\MyBookingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\BookingApprovalController;
use App\Http\Controllers\BookingNotificationController;
use App\Http\Controllers\BookingWaitlistController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureActiveAccount::class, 'auth.session'])->group(function () {
    Route::middleware('can:browse-facilities')->group(function () {
        Route::get('/facilities', [\App\Http\Controllers\FacilityBrowseController::class,'index'])->name('facilities.index');
        Route::get('/facilities/{facility}', [\App\Http\Controllers\FacilityBrowseController::class,'show'])->name('facilities.show');
        Route::get('/facilities/{facility}/photo', [\App\Http\Controllers\FacilityBrowseController::class,'photo'])->name('facilities.photo');
    });
    Route::prefix('admin/facilities')->name('admin.facilities.')->middleware('can:manage-facilities')->group(function () {
        Route::get('/{facility}/availability', [\App\Http\Controllers\FacilityBrowseController::class,'show'])->name('show');
        Route::get('/{facility}/photo', [\App\Http\Controllers\FacilityBrowseController::class,'photo'])->name('photo');
        Route::post('/{facility}/closures', [\App\Http\Controllers\Admin\FacilityClosureController::class,'store'])->name('closures.store');
        Route::patch('/{facility}/closures/{closure}/reopen', [\App\Http\Controllers\Admin\FacilityClosureController::class,'reopen'])->name('closures.reopen');
        Route::get('/{facility}/edit', [FacilityController::class,'edit'])->name('edit');
        Route::delete('/{facility}', [FacilityController::class,'destroy'])->name('destroy');
        Route::get('/{facility}/maintenance', [\App\Http\Controllers\Admin\FacilityMaintenanceController::class,'index'])->name('maintenance.index');
        Route::post('/{facility}/maintenance', [\App\Http\Controllers\Admin\FacilityMaintenanceController::class,'store'])->name('maintenance.store');
        Route::patch('/{facility}/maintenance/{maintenance}', [\App\Http\Controllers\Admin\FacilityMaintenanceController::class,'update'])->name('maintenance.update');
        Route::delete('/{facility}/maintenance/{maintenance}', [\App\Http\Controllers\Admin\FacilityMaintenanceController::class,'destroy'])->name('maintenance.destroy');
    });
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/notifications', [BookingNotificationController::class, 'index'])
        ->middleware('can:view-own-bookings')->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [BookingNotificationController::class, 'markAsRead'])
        ->middleware('can:view-own-bookings')->name('notifications.read');

    Route::middleware('can:manage-profile')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    });

    Route::get('/my-bookings', [MyBookingsController::class, 'index'])
        ->middleware('can:view-own-bookings')->name('bookings.mine');
    Route::post('/bookings', [BookingController::class, 'store'])
        ->middleware('can:view-own-bookings')->name('bookings.store');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->middleware('can:view-own-bookings')->name('bookings.cancel');
    Route::post('/waitlists', [BookingWaitlistController::class, 'store'])
        ->middleware('can:view-own-bookings')->name('waitlists.store');
    Route::patch('/waitlists/{waitlist}/cancel', [BookingWaitlistController::class, 'cancel'])
        ->middleware('can:view-own-bookings')->name('waitlists.cancel');

    Route::prefix('admin')->name('admin.')->middleware('can:manage-users')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
    Route::prefix('admin')->name('admin.')->middleware('can:manage-facilities')->group(function () { Route::get('/facilities',[FacilityController::class,'index'])->name('facilities.index'); Route::post('/facilities',[FacilityController::class,'store'])->name('facilities.store'); Route::patch('/facilities/{facility}',[FacilityController::class,'update'])->name('facilities.update'); });
    Route::prefix('admin')->name('admin.')->middleware('can:manage-bookings')->group(function () { Route::get('/bookings',[BookingApprovalController::class,'index'])->name('bookings.index'); Route::patch('/bookings/{booking}',[BookingApprovalController::class,'update'])->name('bookings.update'); });
});
