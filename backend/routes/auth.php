<?php

use App\Http\Controllers\Api\Auth\ProfileController;
use App\Http\Controllers\Auth\MeController;
use App\Http\Middleware\EnsureRegistrationEnabled;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware(['guest:web', 'throttle:login']);
Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('me', MeController::class)->middleware('auth:sanctum');
Route::patch('me', [ProfileController::class, 'update'])->middleware('auth:sanctum');

Route::post('register', [RegisteredUserController::class, 'store'])
    ->middleware([EnsureRegistrationEnabled::class, 'guest:web', 'throttle:auth-mail']);

Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware(['guest:web', 'throttle:auth-mail']);

Route::post('reset-password', [NewPasswordController::class, 'store'])
    ->middleware('guest:web');

Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth:sanctum', 'throttle:auth-mail']);

// The name is required: the verification mail builds its signed link from it.
Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth:sanctum', 'signed'])
    ->name('verification.verify');

Route::put('password', [PasswordController::class, 'update'])
    ->middleware('auth:sanctum');
