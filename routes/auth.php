<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\LoginLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Support\Facades\Route;

Route::get('login', [AuthenticatedSessionController::class, 'create'])->middleware('guest')->name('login');

Route::post('login/link', [LoginLinkController::class, 'send'])
    ->middleware([InvokeDeferredCallbacks::class, 'throttle:10,1,login-mail-'])->name('login.link.send');
Route::post('login/code', [LoginLinkController::class, 'loginWithCode'])
    ->middleware('throttle:15,1,login-code-')->name('login.code');
Route::get('login/link/{id}/{token}', [LoginLinkController::class, 'show'])
    ->whereNumber('id')->where('token', '(?:secours-)?[a-zA-Z0-9]{64}')->name('login.link.show');
Route::post('login/link/confirm', [LoginLinkController::class, 'login'])
    ->middleware('throttle:15,1,login-confirm-')->name('login.link.confirm');

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::view('confirm-identity', 'auth.confirm-identity')->name('identity.confirm');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
