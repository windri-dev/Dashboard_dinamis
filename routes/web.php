<?php

use App\Http\Controllers\Auth\LoginRegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DynamicMenuController;
use App\Http\Controllers\DynamicTableController;
use App\Http\Controllers\PasswordChangeVerificationController;
use App\Http\Controllers\RoleChangeVerificationController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\UserController;
use App\Models\Dashboard;
use Illuminate\Support\Facades\Route;

// Root Route - Redirect to appropriate page
Route::get('/', function () {
    if (Illuminate\Support\Facades\Auth::check()) {
        return redirect()->route('dashboard.index');
    }

    return redirect()->route('login');
})->name('home');

// Authentication Routes (Public)
Route::get('/login', [LoginRegisterController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginRegisterController::class, 'login'])
    ->middleware('throttle:5,1') // 5 attempts per minute
    ->name('login.post');
Route::post('/logout', [LoginRegisterController::class, 'logout'])->name('logout');

// 2FA Verification (Pre-login)
Route::get('/2fa/verify', [TwoFactorController::class, 'showVerify'])->name('2fa.verify');
Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])
    ->middleware('throttle:3,1') // 3 attempts per minute
    ->name('2fa.verify.post');

// Protected Routes (Butuh Login & Permission)
Route::middleware(['auth'])->group(function () {

    // 2FA Setup
    Route::get('/2fa/setup', [TwoFactorController::class, 'showSetup'])->name('2fa.setup');
    Route::get('/2fa/status', [TwoFactorController::class, 'getStatus'])->name('2fa.status');
    Route::post('/2fa/enable', [TwoFactorController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/disable', [TwoFactorController::class, 'disable'])->name('2fa.disable');

    // Dashboard Routes - No permission check needed (all authenticated users can access)
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::get('/stats-api', [DashboardController::class, 'getStatsApi'])->name('stats_api');

        Route::get('/analytics', [DashboardController::class, 'analytics'])->name('analytics');
        Route::get('/table/{table}', [DashboardController::class, 'showTable'])->name('table');
        Route::post('/table/{table}/store', [DashboardController::class, 'storeTableData'])->name('table.store');
        Route::put('/table/{table}/{id}', [DashboardController::class, 'updateTableData'])->name('table.update');
        Route::delete('/table/{table}/{id}', [DashboardController::class, 'destroyTableData'])->name('table.destroy');
        Route::post('/table/{table}/bulk-delete', [DashboardController::class, 'bulkDeleteTableData'])->name('table.bulk-delete');
        Route::post('/table/{table}/bulk-download', [DashboardController::class, 'bulkDownloadTableData'])->name('table.bulk-download');
        Route::get('/table/{table}/print', [DashboardController::class, 'printTable'])->name('table.print');
        Route::post('/table/{table}/generate-sample', [DashboardController::class, 'generateDataFromSample'])->name('table.generate-sample');
    });

    // Settings Routes
    Route::prefix('settings')->name('settings.')->group(function () {

        // Dynamic Menus Management - Permission: menus
        Route::middleware(['permission:menus'])->group(function () {
            Route::resource('dynamic-menus', DynamicMenuController::class);
            Route::get('/dynamic-menus/{dynamicMenu}/items', [DynamicMenuController::class, 'menuItems'])->name('dynamic-menu-items');
            Route::post('/dynamic-menu-items', [DynamicMenuController::class, 'storeItem'])->name('dynamic-menu-items.store');
            Route::put('/dynamic-menu-items/{item}', [DynamicMenuController::class, 'updateItem'])->name('dynamic-menu-items.update');
            Route::delete('/dynamic-menu-items/{item}', [DynamicMenuController::class, 'destroyItem'])->name('dynamic-menu-items.destroy');
            Route::get('/dynamic-menu-items/{parentId}/submenus', [DynamicMenuController::class, 'submenus'])->name('dynamic-menu-items.submenus');
        });

        // Dynamic Tables Management - Permission: tables
        Route::middleware(['permission:tables'])->group(function () {
            Route::get('/dynamic-tables/fetch-existing-tables', [DynamicTableController::class, 'fetchExistingTables'])->name('dynamic-tables.fetch-existing');
            Route::resource('dynamic-tables', DynamicTableController::class);
            Route::get('/dynamic-tables/{dynamicTable}/columns', [DynamicTableController::class, 'columns'])->name('dynamic-table-columns');
            Route::post('/dynamic-tables/{dynamicTable}/columns', [DynamicTableController::class, 'storeColumn'])->name('dynamic-table-columns.store');
            Route::put('/table-columns/{column}', [DynamicTableController::class, 'updateColumn'])->name('table-columns.update');
            Route::delete('/table-columns/{column}', [DynamicTableController::class, 'destroyColumn'])->name('table-columns.destroy');
        });

        // Data Generator - Permission: tables (inherit dari tables permission)
        Route::middleware(['permission:tables'])->group(function () {
            Route::prefix('data-generator')->name('data-generator.')->group(function () {
                Route::get('/', [App\Http\Controllers\DataGeneratorController::class, 'index'])->name('index');
                Route::post('/generate', [App\Http\Controllers\DataGeneratorController::class, 'generate'])->name('generate');
                Route::get('/foreign-keys', [App\Http\Controllers\DataGeneratorController::class, 'getForeignKeys'])->name('foreign-keys');
            });

            // Semi-Manual Data Generator Routes
            Route::prefix('semi-manual')->name('semi-manual.')->group(function () {
                Route::get('/', [App\Http\Controllers\SemiManualDataController::class, 'create'])->name('create');
                Route::post('/store', [App\Http\Controllers\SemiManualDataController::class, 'store'])->name('store');
                Route::post('/preview', [App\Http\Controllers\SemiManualDataController::class, 'preview'])->name('preview');
            });
        });

        // Roles Management - Permission: roles
        Route::middleware(['permission:roles'])->group(function () {
            Route::prefix('roles')->name('roles.')->group(function () {
                Route::get('/', [RolesController::class, 'index'])->name('index');
                Route::get('/create', [RolesController::class, 'create'])->name('create');
                Route::post('/', [RolesController::class, 'store'])->name('store');
                Route::get('/{role}/edit', [RolesController::class, 'edit'])->name('edit');
                Route::put('/{role}', [RolesController::class, 'update'])->name('update');
                Route::delete('/{role}', [RolesController::class, 'destroy'])->name('destroy');
            });
        });

        // Users Management - Permission: users
        Route::middleware(['permission:users'])->group(function () {
            Route::prefix('users')->name('users.')->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::get('/create', [UserController::class, 'create'])->name('create');
                Route::post('/', [UserController::class, 'store'])->name('store');
                Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
                Route::put('/{user}', [UserController::class, 'update'])->name('update');
                Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');

                // 2FA Verification for Role Changes
                Route::get('/verify-role-change', [RoleChangeVerificationController::class, 'showVerificationForm'])->name('verify-role-change');
                Route::post('/verify-role-change', [RoleChangeVerificationController::class, 'verify'])->name('verify-role-change.submit');
                Route::post('/cancel-role-change', [RoleChangeVerificationController::class, 'cancel'])->name('cancel-role-change');

                // Password Management (semua user yg login bisa akses ini)
                Route::withoutMiddleware(['permission:users'])->group(function () {
                    Route::get('/password/change', [UserController::class, 'changePassword'])->name('password.change');
                    Route::put('/password/update', [UserController::class, 'updatePassword'])->name('password.update');

                    // 2FA Verification for Password Changes
                    Route::get('/verify-password-change', [PasswordChangeVerificationController::class, 'showVerificationForm'])->name('verify-password-change');
                    Route::post('/verify-password-change', [PasswordChangeVerificationController::class, 'verify'])->name('verify-password-change.submit');
                    Route::post('/cancel-password-change', [PasswordChangeVerificationController::class, 'cancel'])->name('cancel-password-change');
                });
            });
        });

        // Permissions Maintenance - Permission: permissions
        Route::middleware(['permission:permissions'])->group(function () {
            Route::prefix('permissions')->name('permissions.')->group(function () {
                Route::post('/cleanup', [DynamicMenuController::class, 'cleanupOrphanedPermissions'])->name('cleanup');
                Route::post('/bulk-sync', [DynamicMenuController::class, 'bulkSyncPermissions'])->name('bulk-sync');
                Route::post('/rebuild', [DynamicMenuController::class, 'rebuildAllPermissions'])->name('rebuild');
                Route::get('/stats', [DynamicMenuController::class, 'getPermissionStats'])->name('stats');
            });
        });

        // API Management - Permission: api
        Route::middleware(['permission:api'])->group(function () {
            Route::prefix('api')->name('api.')->group(function () {
                Route::get('/', [App\Http\Controllers\ApiManagementController::class, 'index'])->name('index');
                Route::get('/create', [App\Http\Controllers\ApiManagementController::class, 'create'])->name('create');
                Route::post('/', [App\Http\Controllers\ApiManagementController::class, 'store'])->name('store');
                Route::post('/generate', [App\Http\Controllers\ApiManagementController::class, 'generateForTable'])->name('generate');
                Route::get('/get-columns/{tableName}', [App\Http\Controllers\ApiManagementController::class, 'getColumns'])->name('get-columns');
                Route::post('/preview', [App\Http\Controllers\ApiManagementController::class, 'preview'])->name('preview');

                Route::get('/{apiEndpoint}', [App\Http\Controllers\ApiManagementController::class, 'show'])->name('show');
                Route::get('/{apiEndpoint}/edit', [App\Http\Controllers\ApiManagementController::class, 'edit'])->name('edit');
                Route::put('/{apiEndpoint}', [App\Http\Controllers\ApiManagementController::class, 'update'])->name('update');
                Route::delete('/{apiEndpoint}', [App\Http\Controllers\ApiManagementController::class, 'destroy'])->name('destroy');
                Route::patch('/{apiEndpoint}/toggle', [App\Http\Controllers\ApiManagementController::class, 'toggleStatus'])->name('toggle');
            });
        });

        // Database Management - Permission: database
        Route::middleware(['permission:database'])->group(function () {
            Route::prefix('database')->group(function () {
                // Connections
                Route::post('connections/test-direct', [\App\Http\Controllers\Settings\DatabaseConnectionController::class, 'testDirect'])
                    ->name('database-connections.test-direct');
                Route::resource('connections', \App\Http\Controllers\Settings\DatabaseConnectionController::class)
                    ->names('database-connections');
                Route::post('connections/{connection}/test', [\App\Http\Controllers\Settings\DatabaseConnectionController::class, 'test'])
                    ->name('database-connections.test');

                // Backups (Full & Selective)
                Route::get('backups', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'index'])->name('backups.index');
                Route::post('backups', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'store'])->name('backups.store');
                Route::get('backups/create-selective', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'selectiveForm'])->name('backups.selectiveForm');
                Route::post('backups/selective', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'storeSelective'])->name('backups.storeSelective');
                Route::get('backups/{backup}', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'show'])->name('backups.show');
                Route::post('backups/{backup}/restore', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'restore'])->name('backups.restore');
                Route::get('backups/{backup}/download', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'download'])->name('backups.download');
                Route::delete('backups/{backup}', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'destroy'])->name('backups.destroy');

                // Backup Schedules
                Route::get('backups-schedules', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleIndex'])->name('backups.scheduleIndex');
                Route::get('backups-schedules/create', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleCreate'])->name('backups.scheduleCreate');
                Route::get('backups-schedules/{id}/edit', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleCreate'])->name('backups.scheduleEdit');
                Route::post('backups-schedules', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleStore'])->name('backups.scheduleStore');
                Route::put('backups-schedules/{schedule}', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleUpdate'])->name('backups.scheduleUpdate');
                Route::delete('backups-schedules/{schedule}', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleDestroy'])->name('backups.scheduleDestroy');
                Route::patch('backups-schedules/{schedule}/toggle', [\App\Http\Controllers\Settings\DatabaseBackupController::class, 'scheduleToggle'])->name('backups.scheduleToggle');

                // Data Import
                Route::get('import', [\App\Http\Controllers\Settings\DatabaseImportController::class, 'index'])->name('database.import');
                Route::post('import/preview', [\App\Http\Controllers\Settings\DatabaseImportController::class, 'preview'])->name('database.import.preview');
                Route::post('import', [\App\Http\Controllers\Settings\DatabaseImportController::class, 'store'])->name('database.import.store');
                Route::get('import/{import}', [\App\Http\Controllers\Settings\DatabaseImportController::class, 'show'])->name('database.import.show');
                Route::get('import/{import}/progress', [\App\Http\Controllers\Settings\DatabaseImportController::class, 'progress'])->name('database.import.progress');
                Route::delete('import/{import}', [\App\Http\Controllers\Settings\DatabaseImportController::class, 'destroy'])->name('database.import.destroy');
            });
        });
    });
});
