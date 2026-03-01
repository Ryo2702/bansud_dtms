<?php

use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Head\HeadDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'web', 'throttle:60,1'])->group(function () {
  Route::get('/notifications/counts', [NotificationController::class, 'getCounts'])
    ->name('notifications.counts');

  Route::get('/notifications/list', [NotificationController::class, 'getNotifications'])
    ->name('notifications.list');

  Route::post('/notifications/mark-read', [NotificationController::class, 'markAsRead'])
    ->name('notifications.mark-read');

  Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])
    ->name('notifications.mark-all-read');

  // Message/Chat notification routes
  Route::get('/messages/recent', [NotificationController::class, 'getRecentMessages'])
    ->name('messages.recent');

  Route::get('/messages/count', [NotificationController::class, 'getMessageCount'])
    ->name('messages.count');

  // Head Dashboard Stats API
  Route::prefix('head')->group(function () {
    Route::get('/my-transaction-status', [HeadDashboardController::class, 'getMyTransactionStatus'])
      ->name('head.my-transaction-status');

    Route::get('/my-review-activity', [HeadDashboardController::class, 'getMyReviewActivity'])
      ->name('head.my-review-activity');

    Route::get('/my-transaction-trends', [HeadDashboardController::class, 'getMyTransactionTrends'])
      ->name('head.my-transaction-trends');
  });
});




