<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');
Route::post('/login/check-lock', [LoginController::class, 'checkLock'])->name('login.check-lock');

// Public Email Verification Routes
Route::get('/verify-email/{token}', [EmailVerificationController::class, 'show'])
    ->name('verify.email');
    
Route::post('/complete-registration', [EmailVerificationController::class, 'completeRegistration'])->name('complete.registration');

 Route::get('/test-email', function () {
    try {
        Mail::raw('Test email from Laravel Employee System', function ($message) {
            $message->to('charlespelayo27@gmail.com')
                    ->subject('Email Configuration Test');
        });
        
        return '<h1>✅ Email Sent Successfully!</h1><p>Check your inbox at your-personal-email@gmail.com</p>';
    } catch (\Exception $e) {
        return '<h1>❌ Email Failed!</h1><p>Error: ' . $e->getMessage() . '</p>';
    }
});
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/reports.php';
require __DIR__.'/api.php';