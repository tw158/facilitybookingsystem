<?php
use App\Http\Controllers\Api\UserInfoController;
use App\Http\Controllers\Api\BookingInfoController;
use App\Http\Controllers\Api\ApprovalBookingController;
use App\Http\Middleware\AuthenticateUserService;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:user-service', AuthenticateUserService::class,
    \App\Http\Middleware\FacilityApiAccess::class.':facility|booking|approval'])->group(function () {
    Route::get('/bookings/schedule', [\App\Http\Controllers\Api\BookingScheduleController::class,'index'])->name('api.bookings.schedule');
});
Route::middleware(['throttle:user-service', AuthenticateUserService::class,
    \App\Http\Middleware\FacilityApiAccess::class.':booking|approval'])->group(function () {
    Route::get('/facilities', [\App\Http\Controllers\Api\FacilityInfoController::class,'index'])->name('api.facilities.index');
    Route::get('/facilities/{facility}', [\App\Http\Controllers\Api\FacilityInfoController::class,'show'])->name('api.facilities.show');
    Route::get('/facilities/{facility}/availability', [\App\Http\Controllers\Api\FacilityInfoController::class,'availability'])->name('api.facilities.availability');
});

Route::get('/users/{userId}', [UserInfoController::class, 'show'])
    ->middleware(['throttle:user-service', AuthenticateUserService::class])
    ->name('api.users.show');

Route::get('/bookings', [BookingInfoController::class, 'index'])
    ->middleware(['throttle:user-service', AuthenticateUserService::class])
    ->name('api.bookings.index');

Route::middleware(['throttle:user-service', AuthenticateUserService::class,
    \App\Http\Middleware\FacilityApiAccess::class.':approval'])->group(function () {
    Route::get('/approval/bookings', [ApprovalBookingController::class, 'index'])
        ->name('api.approval.bookings.index');
    Route::patch('/bookings/{bookingId}/decision', [ApprovalBookingController::class, 'decide'])
        ->name('api.bookings.decision');
});

