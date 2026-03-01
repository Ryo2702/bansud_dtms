<?php

use App\Http\Controllers\Reports\AdminReportController;
use App\Http\Controllers\Reports\HeadReportController;
use App\Http\Controllers\Reports\ReportExportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::prefix('reports')->name('reports.')->group(function () {
        // Admin - Global reports
        Route::middleware(['role:Admin'])->group(function () {
            Route::get('/', [AdminReportController::class, 'index'])->name('index');
            Route::get('/admin', [AdminReportController::class, 'index'])->name('adminReport');
        });

        // Head - Department reports
        Route::middleware(['role:Head'])->group(function () {
            Route::get('/head-report', [HeadReportController::class, 'index'])->name('headReport');
        });

        // Export route (both Admin and Head can export)
        Route::middleware(['role:Admin|Head'])
            ->get('/export', [ReportExportController::class, 'export'])->name('export');
    });
});
