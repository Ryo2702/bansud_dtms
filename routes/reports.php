<?php

use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::prefix('reports')->name('reports.')->group(function () {
        // Admin - Global reports (enhanced with dynamic filters)
        Route::middleware(['role:Admin'])->group(function () {
            Route::get('/', [ReportController::class, 'adminReport'])->name('index');
            Route::get('/admin', [ReportController::class, 'adminReport'])->name('adminReport');
        });

        // Head - Department reports
        Route::middleware(['role:Head'])->group(function () {
            Route::get('/head-report', [ReportController::class, 'headReport'])->name('headReport');
        });

        // Export route (both Admin and Head can export)
        Route::get('/export', [ReportController::class, 'export'])->name('export');
    });
});
