<?php
use App\Http\Controllers\Api\UserInfoController;
use App\Http\Middleware\AuthenticateUserService;
use Illuminate\Support\Facades\Route;

Route::get('/users/{userId}', [UserInfoController::class, 'show'])
    ->middleware(['throttle:user-service', AuthenticateUserService::class])
    ->name('api.users.show');

