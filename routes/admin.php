<?php

use App\Http\Controllers\Admin\AuditLog\AuditLogController;
use App\Http\Controllers\Admin\Departments\DepartmentController;
use App\Http\Controllers\DocumentTagController;
use App\Http\Controllers\Admin\TransactionLogController;
use App\Http\Controllers\Admin\Users\UserController;
use App\Http\Controllers\Stat\StatController;
use App\Http\Controllers\Transaction\WorkflowConfigController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Allow authenticated users (including Heads) to create custom document tags
    Route::post('admin/document-tags', [DocumentTagController::class, 'store'])->name('admin.document-tags.store');

    Route::prefix('admin')->name('admin.')->middleware(['role:Admin'])->group(function () {

        // User CRUD routes
        Route::resource('users', UserController::class);

        // Resend verification email
        Route::post('users/{id}/resend-verification', [UserController::class, 'resendVerification'])
            ->name('users.resend-verification');

        Route::prefix('departments')->name('departments.')->group(function () {
            Route::resource('/', DepartmentController::class)->parameters(['departments' => 'department']);
            Route::put('/{id}', [DepartmentController::class, 'update'])->name('update');
            Route::get('/{id}/edit', [DepartmentController::class, 'edit'])->name('edit');
            Route::get('/{id}/users', [DepartmentController::class, 'users'])->name('users');
            Route::post('/{id}/assign-user', [DepartmentController::class, 'assignUser'])->name('assign-user');
            Route::delete('/{id}/remove-user', [DepartmentController::class, 'removeUser'])->name('remove-user');
            Route::get('/{id}/document-tags', [DepartmentController::class, 'documentTags'])->name('document-tags');
            Route::get('/{id}/workflows-with-tags', [DepartmentController::class, 'workflowsWithTags'])->name('workflows-with-tags');
            Route::get('/{id}/active-document-tags', [DepartmentController::class, 'activeDocumentTags'])->name('active-document-tags');
        });

        Route::prefix('document-tags')->name('document-tags.')->group(function () {
            Route::get('/', [DocumentTagController::class, 'index'])->name('index');
            Route::get('/create', [DocumentTagController::class, 'create'])->name('create');
            Route::get('/{documentTag}', [DocumentTagController::class, 'show'])->name('show');
            Route::get('/{documentTag}/edit', [DocumentTagController::class, 'edit'])->name('edit');
            Route::put('/{documentTag}', [DocumentTagController::class, 'update'])->name('update');
            Route::delete('/{documentTag}', [DocumentTagController::class, 'destroy'])->name('destroy');
            Route::post('/{documentTag}/toggle-status', [DocumentTagController::class, 'toggleStatus'])->name('toggle-status');
            Route::get('/department/{department}', [DocumentTagController::class, 'getByDepartment'])->name('by-department');
            Route::post('/bulk-assign', [DocumentTagController::class, 'bulkAssignToWorkflow'])->name('bulk-assign');
        });

        Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
            Route::get('/', [AuditLogController::class, 'index'])->name('index');
            Route::get('/export', [AuditLogController::class, 'export'])->name('export');
            
            if (app()->environment('local', 'testing')) {
                Route::get('/test', [AuditLogController::class, 'test'])->name('test');
                Route::match(['POST', 'PUT', 'DELETE'], '/test/action', [AuditLogController::class, 'testAction'])->name('test.action');
            }
            Route::get('/{auditLog}', [AuditLogController::class, 'show'])->name('show');
        });

        Route::prefix('transaction-logs')->name('transaction-logs.')->group(function () {
            Route::get('/', [TransactionLogController::class, 'index'])->name('index');
        });

        // Time Control routes
        Route::prefix('time-control')->name('time-control.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\TimeControlController::class, 'index'])->name('index');
            Route::post('/set', [\App\Http\Controllers\Admin\TimeControlController::class, 'setTime'])->name('set');
            Route::post('/clear', [\App\Http\Controllers\Admin\TimeControlController::class, 'clearTime'])->name('clear');
            Route::post('/quick-set', [\App\Http\Controllers\Admin\TimeControlController::class, 'quickSet'])->name('quick-set');
            Route::post('/advance', [\App\Http\Controllers\Admin\TimeControlController::class, 'advanceTime'])->name('advance');
            Route::post('/grace-period/update', [\App\Http\Controllers\Admin\TimeControlController::class, 'updateGracePeriod'])->name('grace-period.update');
            Route::post('/grace-period/process', [\App\Http\Controllers\Admin\TimeControlController::class, 'processGracePeriods'])->name('grace-period.process');
            Route::post('/grace-period/recalculate', [\App\Http\Controllers\Admin\TimeControlController::class, 'recalculateGracePeriods'])->name('grace-period.recalculate');
            Route::post('/office-days/update', [\App\Http\Controllers\Admin\TimeControlController::class, 'updateOfficeDays'])->name('office-days.update');
            Route::post('/hour-limit/toggle', [\App\Http\Controllers\Admin\TimeControlController::class, 'toggleHourLimit'])->name('hour-limit.toggle');
            Route::get('/custom-days', [\App\Http\Controllers\Admin\TimeControlController::class, 'getCustomDays'])->name('custom-days.get');
            Route::post('/custom-days/toggle', [\App\Http\Controllers\Admin\TimeControlController::class, 'toggleCustomDay'])->name('custom-days.toggle');
        });

        Route::prefix('workflows')->name('workflows.')->group(function () {
            Route::get('/', [WorkflowConfigController::class, 'index'])->name('index');
            Route::get('/create', [WorkflowConfigController::class, 'create'])->name('create');
            Route::post('/', [WorkflowConfigController::class, 'store'])->name('store');
            Route::get('/{workflow}/edit', [WorkflowConfigController::class, 'edit'])->name('edit');
            Route::put('/{workflow}', [WorkflowConfigController::class, 'update'])->name('update');
            Route::delete('/{workflow}', [WorkflowConfigController::class, 'destroy'])->name('destroy');
            Route::post('/preview', [WorkflowConfigController::class, 'preview'])->name('preview');
            Route::post('/{workflow}/duplicate', [WorkflowConfigController::class, 'duplicate'])->name('duplicate');
            Route::post('/{workflow}/toggle-status', [WorkflowConfigController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{workflow}/archive', [WorkflowConfigController::class, 'archive'])->name('archive');
            Route::post('/{workflow}/unarchive', [WorkflowConfigController::class, 'unarchive'])->name('unarchive');
            Route::get('/{workflow}/document-tags', [WorkflowConfigController::class, 'getDocumentTags'])->name('document-tags');
            Route::get('/{workflow}/tag-departments', [WorkflowConfigController::class, 'getTagDepartments'])->name('tag-departments');
            Route::prefix('archive')->name('archive.')->group(function () {
                Route::get('/', [WorkflowConfigController::class, 'archiveIndex'])->name('index');
            });
        });

        Route::prefix('stats')->name('stats.')->group(function () {
            Route::get('/workflow-usage', [StatController::class, 'workflowUsage'])->name('workflow-usage');
            Route::get('/workflow-usage/export', [StatController::class, 'exportWorkflowUsage'])->name('workflow-usage.export');
            Route::get('/department-requests', [StatController::class, 'departmentRequests'])->name('department-requests');
            Route::get('/transaction-status', [StatController::class, 'transactionStatus'])->name('transaction-status');
            Route::get('/transaction-trends', [StatController::class, 'getTransactionTrends'])->name('transaction-trends');
            Route::get('/processing-time-by-department', [StatController::class, 'getProcessingTimeByDepartment'])->name('processing-time-department');
            Route::get('/reviewer-performance', [StatController::class, 'getReviewerPerformance'])->name('reviewer-performance');
        });
    });
});
