<?php

namespace App\Providers;

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::bind('transaction', function ($value) {
            $id = decodeId($value);
            abort_unless($id, 404);

            return Transaction::findOrFail($id);
        });

          Route::bind('reviewer', function ($value) {
            $id = decodeId($value);
            abort_unless($id, 404);

            return TransactionReviewer::findOrFail($id);
        });
    }
}
