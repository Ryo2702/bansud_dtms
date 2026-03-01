<?php
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');
Route::post('/login/check-lock', [LoginController::class, 'checkLock'])->name('login.check-lock');

// Password Reset Routes
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');

// Public Email Verification Routes
Route::get('/verify-email/{token}', [EmailVerificationController::class, 'show'])
    ->name('verify.email');

Route::get('/profile/verify-email/{id}/{token}', [ProfileController::class, 'verifyEmail'])
    ->name('profile.verify-email');

Route::post('/complete-registration', [EmailVerificationController::class, 'completeRegistration'])->middleware('throttle:3,5')->name('complete.registration');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/reports.php';
require __DIR__.'/api.php';
