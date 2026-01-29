<?php

use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');

        // Export route
        Route::get('/export', [ReportController::class, 'export'])->name('export');

        // Generic report by type slug
        Route::get('/{typeSlug}', [ReportController::class, 'show'])->name('show');
    });
});
