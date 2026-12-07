<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\CustomerClaimController;
use App\Http\Controllers\CustomerClaimRecordController;
use App\Http\Controllers\BackupController;

Route::middleware(['auth'])->group(function () {
    // Master Data Management (Admin & Staff)
    Route::middleware(['role:admin,supervisor,kashift,karu_qc,asst_manager,manager,oshef'])->prefix('admin')->name('admin.')->group(function () {
        // Items
        Route::get('items/import-template', [ItemController::class, 'downloadTemplate'])->name('items.import-template');
        Route::post('items/import', [ItemController::class, 'import'])->name('items.import');
        Route::delete('items/{id}/pdf/{index}', [ItemController::class, 'deletePdf'])->name('items.delete-pdf');
        Route::delete('items/{id}/pdf-similar', [ItemController::class, 'deleteSimilarPdf'])->name('items.delete-similar-pdf');
        Route::delete('items/{id}/drawing', [ItemController::class, 'deleteDrawing'])->name('items.delete-drawing');
        Route::post('items/bulk-upload-pdf', [ItemController::class, 'bulkUploadPdf'])->name('items.bulk-upload-pdf');
        Route::post('items/add-customer', [ItemController::class, 'addCustomer'])->name('items.add-customer');
        Route::post('items/delete-customer', [ItemController::class, 'deleteCustomer'])->name('items.delete-customer');
        Route::get('items/pending-approval', [ItemController::class, 'getPendingApprovalItems'])->name('items.pending-approval');
        Route::post('items/{id}/approve', [ItemController::class, 'approve'])->name('items.approve');
        Route::post('items/{id}/reject', [ItemController::class, 'reject'])->name('items.reject');
        Route::resource('items', ItemController::class)->except(['create']);

        // Categories
        Route::resource('categories', CategoryController::class)->except(['create']);

        // Thickness Standards

        // Settings UI Prototype
        Route::get('settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings/general', [\App\Http\Controllers\SettingsController::class, 'updateGeneralSettings'])->name('settings.general.update');
        Route::get('settings/permissions', [\App\Http\Controllers\SettingsController::class, 'getPermissions'])->name('settings.permissions');
        
        // Dashboard Layout Settings
        Route::get('settings/dashboard-layouts', [\App\Http\Controllers\SettingsController::class, 'getDashboardLayouts'])->name('settings.dashboard-layouts');
        Route::post('settings/dashboard-layouts', [\App\Http\Controllers\SettingsController::class, 'saveDashboardLayouts'])->name('settings.dashboard-layouts.save');
        
        // User Management CRUD
        Route::post('settings/users', [\App\Http\Controllers\SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::put('settings/users/{id}', [\App\Http\Controllers\SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::patch('settings/users/{id}/reset-password', [\App\Http\Controllers\SettingsController::class, 'resetPassword'])->name('settings.users.reset-password');
        Route::patch('settings/users/{id}/status', [\App\Http\Controllers\SettingsController::class, 'toggleUserStatus'])->name('settings.users.status');
        Route::get('settings/users/export', [\App\Http\Controllers\SettingsController::class, 'exportUsers'])->name('settings.users.export');
        Route::post('settings/users/import', [\App\Http\Controllers\SettingsController::class, 'importUsers'])->name('settings.users.import');
        Route::delete('settings/users/{id}', [\App\Http\Controllers\SettingsController::class, 'deleteUser'])->name('settings.users.delete');
        
        // Menu & Permissions Management
        Route::get('settings/menus/{id}', [\App\Http\Controllers\SettingsController::class, 'getMenuDetails'])->name('settings.menus.details');
        Route::put('settings/menus/{id}', [\App\Http\Controllers\SettingsController::class, 'updateMenuDetails'])->name('settings.menus.update');
        Route::post('settings/menus/order', [\App\Http\Controllers\SettingsController::class, 'updateMenuOrder'])->name('settings.menus.order');
        Route::post('settings/permissions', [\App\Http\Controllers\SettingsController::class, 'savePermissions'])->name('settings.permissions.save');
        
        // Next Process Management
        Route::post('settings/next-processes', [\App\Http\Controllers\SettingsController::class, 'storeNextProcess'])->name('settings.next-processes.store');
        Route::put('settings/next-processes/{id}', [\App\Http\Controllers\SettingsController::class, 'updateNextProcess'])->name('settings.next-processes.update');
        Route::delete('settings/next-processes/{id}', [\App\Http\Controllers\SettingsController::class, 'deleteNextProcess'])->name('settings.next-processes.delete');
        
        // Measuring Tools Management
        Route::post('settings/measuring-tools', [\App\Http\Controllers\SettingsController::class, 'storeMeasuringTool'])->name('settings.measuring-tools.store');
        Route::put('settings/measuring-tools/{id}', [\App\Http\Controllers\SettingsController::class, 'updateMeasuringTool'])->name('settings.measuring-tools.update');
        Route::delete('settings/measuring-tools/{id}', [\App\Http\Controllers\SettingsController::class, 'deleteMeasuringTool'])->name('settings.measuring-tools.delete');
        Route::post('settings/measuring-tools/sync-items', [\App\Http\Controllers\SettingsController::class, 'syncMeasuringToolsToItems'])->name('settings.measuring-tools.sync-items');
        
        // Document Header Management
        Route::get('settings/document-headers', [\App\Http\Controllers\SettingsController::class, 'getDocumentHeaders'])->name('settings.document-headers');
        Route::post('settings/document-headers', [\App\Http\Controllers\SettingsController::class, 'storeDocumentHeader'])->name('settings.document-headers.store');
        Route::delete('settings/document-headers/{id}', [\App\Http\Controllers\SettingsController::class, 'deleteDocumentHeader'])->name('settings.document-headers.delete');
        
        // Activity Logs
        Route::get('settings/activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('settings.activity_logs');
        
        // Backup & Restore Management (Admin / Superadmin / Administrator)
        Route::middleware(['role:admin,superadmin,administrator,manager'])->prefix('backup')->name('backup.')->group(function () {
            Route::get('/', [BackupController::class, 'index'])->name('index');
            Route::post('/full', [BackupController::class, 'createFullBackup'])->name('full');
            Route::get('/backup-progress/{backupId}', [BackupController::class, 'backupProgress'])->name('backup-progress');
            Route::get('/download/{filename}', [BackupController::class, 'downloadBackup'])->name('download');
            Route::delete('/{filename}', [BackupController::class, 'deleteBackup'])->name('delete');
            Route::post('/restore-full', [BackupController::class, 'restoreFullBackup'])->name('restore-full');
            Route::get('/restore-progress/{restoreId}', [BackupController::class, 'restoreProgress'])->name('restore-progress');
            Route::get('/export-module/{module}', [BackupController::class, 'exportModuleData'])->name('export-module');
            Route::post('/import-module', [BackupController::class, 'importModuleData'])->name('import-module');
        });
        
        // Monthly Reports
        Route::resource('monthly-reports', MonthlyReportController::class);
        Route::post('monthly-reports/{id}/set-active', [MonthlyReportController::class, 'setActive'])->name('monthly_reports.set_active');

        // Customer Claims
        Route::resource('customer-claims', CustomerClaimController::class)->except(['create', 'edit']);

        // Customer Claim Records (Detailed List)
        Route::get('customer-claim-records-export', [CustomerClaimRecordController::class, 'exportPdf'])->name('customer-claim-records.export');
        Route::get('customer-claim-records-print', [CustomerClaimRecordController::class, 'printView'])->name('customer-claim-records.print');
        Route::delete('customer-claim-records/{id}/attachment/{index}', [CustomerClaimRecordController::class, 'deleteAttachment'])->name('customer-claim-records.attachment.destroy');
        Route::resource('customer-claim-records', CustomerClaimRecordController::class)->names('customer-claim-records');
        
});

    // Public/Shared Access to Master Files
    Route::get('items/search-by-part', [ItemController::class, 'searchByPartNumber'])->name('items.search-by-part');
    Route::get('items/check-qr-unique', [ItemController::class, 'checkQrUniqueness'])->name('items.check-qr-unique');
    Route::get('items/{id}/pdf/{index?}', [ItemController::class, 'servePdf'])->name('items.pdf');
    Route::get('items/{id}/logs', [\App\Http\Controllers\ActivityLogController::class, 'getItemLogs'])->name('items.logs');

    Route::get('monthly-reports/{id}/pdf', [MonthlyReportController::class, 'servePdf'])->name('monthly_reports.pdf');

    // Approvals: Fetch users by role for bulk approval assignment
    Route::get('approvals/users-by-role', [\App\Http\Controllers\SettingsController::class, 'getUsersByRole'])->name('approvals.users_by_role');
});
