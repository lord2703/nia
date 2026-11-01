<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Collector;
use App\Http\Controllers\FarmerRegistrationController;
use App\Http\Controllers\PublicController;

// ── Public Homepage ───────────────────────────────────────────
Route::get('/', [PublicController::class, 'index'])->name('home');
// The public lookup is limited per IP so the member list can't be scraped by trying every Farmer ID.
Route::get('/search', [PublicController::class, 'search'])->middleware('throttle:60,1')->name('public.search');
Route::get('/farmer-detail', [PublicController::class, 'farmerDetail'])->middleware('throttle:60,1')->name('public.farmer');
Route::get('/privacy', [PublicController::class, 'privacy'])->name('privacy');

// ── Staff Login (Admin + Collector only) ──────────────────────
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:30,1')->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Forgot password (staff); throttled so the form can't be used to flood an inbox.
Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,10')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,10')->name('password.update');

// ── Farmer Registration (public form only — no farmer login/portal) ──
Route::prefix('farmer')->name('farmer.')->group(function () {
    Route::get('/', [FarmerRegistrationController::class, 'showForm'])->name('login');
    Route::get('/register', [FarmerRegistrationController::class, 'create'])->name('registration');
    Route::post('/register', [FarmerRegistrationController::class, 'register'])->middleware('throttle:20,60')->name('register');
});

// ── Admin ─────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Notifications
    Route::get('/ajax/get-notifications',        [Admin\NotificationController::class, 'get'])->middleware('session.readonly')->name('notifications.get');
    Route::post('/ajax/mark-notifications-read', [Admin\NotificationController::class, 'markRead'])->name('notifications.markRead');
    Route::post('/ajax/delete-notifications',    [Admin\NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Topbar search dropdown
    Route::get('/ajax/search', [Admin\SearchController::class, 'index'])->name('search');

    // Import CSV on the Farmers and Contributions pages ({type} = farmers | contributions)
    Route::post('/import/{type}',          [Admin\ImportController::class, 'store'])->whereIn('type', ['farmers', 'contributions'])->name('import.store');
    Route::get('/import/{type}/template',  [Admin\ImportController::class, 'template'])->whereIn('type', ['farmers', 'contributions'])->name('import.template');

    // Farmers
    Route::get('/farmers',              [Admin\FarmerController::class, 'index'])->name('farmers.index');
    Route::get('/farmers/register',     [Admin\FarmerController::class, 'create'])->name('farmers.create');
    Route::post('/farmers/add',         [Admin\FarmerController::class, 'store'])->name('farmers.store');
    Route::post('/farmers/edit',        [Admin\FarmerController::class, 'update'])->name('farmers.update');
    Route::post('/farmers/delete',      [Admin\FarmerController::class, 'destroy'])->name('farmers.destroy');
    Route::get('/farmers/data-record',  [Admin\FarmerController::class, 'dataRecord'])->name('farmers.dataRecord');
    Route::post('/farmers/approve',     [Admin\FarmerController::class, 'approve'])->name('farmers.approve');
    Route::post('/farmers/reject',      [Admin\FarmerController::class, 'reject'])->name('farmers.reject');
    Route::post('/farmers/edit-history',   [Admin\FarmerController::class, 'editHistory'])->name('farmers.editHistory');
    Route::post('/farmers/delete-history', [Admin\FarmerController::class, 'deleteHistory'])->name('farmers.deleteHistory');

    // Contributions
    Route::get('/contributions',        [Admin\ContributionController::class, 'index'])->name('contributions.index');
    Route::post('/contributions/add',   [Admin\ContributionController::class, 'store'])->name('contributions.store');
    Route::post('/contributions/edit',  [Admin\ContributionController::class, 'update'])->name('contributions.update');
    Route::post('/contributions/void',  [Admin\ContributionController::class, 'void'])->name('contributions.void');

    // Reports
    Route::get('/reports',              [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/generate',    [Admin\ReportController::class, 'generate'])->name('reports.generate');

    // Audit
    Route::get('/audit',                [Admin\AuditController::class, 'index'])->name('audit.index');
    Route::post('/audit/delete',        [Admin\AuditController::class, 'destroy'])->name('audit.destroy');
    Route::get('/audit/export',         [Admin\AuditController::class, 'export'])->name('audit.export');

    // Users
    Route::get('/users',   [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users/add',    [Admin\UserController::class, 'store'])->name('users.store');
    Route::post('/users/edit',   [Admin\UserController::class, 'update'])->name('users.update');
    Route::post('/users/delete', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    // Settings
    Route::get('/settings',              [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/save',        [Admin\SettingController::class, 'save'])->name('settings.save');
    Route::get('/settings/get',          [Admin\SettingController::class, 'getSetting'])->name('settings.get');
    Route::post('/settings/gcash-qr',        [Admin\SettingController::class, 'uploadGcashQr'])->name('settings.gcashQr.upload');
    Route::post('/settings/gcash-qr/remove', [Admin\SettingController::class, 'removeGcashQr'])->name('settings.gcashQr.remove');
    Route::post('/settings/backup',          [Admin\SettingController::class, 'backupNow'])->name('settings.backup.run');
    Route::get('/settings/backup/{name}',    [Admin\SettingController::class, 'downloadBackup'])->where('name', '[A-Za-z0-9_.-]+')->name('settings.backup.download');
    Route::get('/settings/areas',        [Admin\SettingController::class, 'getAreas'])->name('settings.areas.get');
    Route::post('/settings/areas/add',   [Admin\SettingController::class, 'addArea'])->name('settings.areas.add');
    Route::post('/settings/areas/delete',[Admin\SettingController::class, 'deleteArea'])->name('settings.areas.delete');
    Route::post('/settings/areas/toggle',[Admin\SettingController::class, 'toggleArea'])->name('settings.areas.toggle');

    // Profile
    Route::get('/profile',           [Admin\ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/update',   [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [Admin\ProfileController::class, 'changePassword'])->name('profile.password');
});

// ── Collector ─────────────────────────────────────────────────
Route::prefix('collector')->name('collector.')->middleware('collector')->group(function () {
    Route::get('/dashboard', [Collector\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/update-status', [Collector\DashboardController::class, 'updateStatus'])->name('dashboard.updateStatus');

    // Notifications
    Route::get('/ajax/get-notifications',        [Collector\NotificationController::class, 'get'])->middleware('session.readonly')->name('notifications.get');
    Route::post('/ajax/mark-notifications-read', [Collector\NotificationController::class, 'markRead'])->name('notifications.markRead');
    Route::post('/ajax/delete-notifications',    [Collector\NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Topbar search dropdown
    Route::get('/ajax/search', [Collector\SearchController::class, 'index'])->name('search');

    // Contributions
    Route::get('/contributions',               [Collector\ContributionController::class, 'index'])->name('contributions.index');
    Route::post('/contributions/update-status',[Collector\ContributionController::class, 'updateStatus'])->name('contributions.updateStatus');
    Route::get('/contributions/export',        [Collector\ContributionController::class, 'export'])->name('contributions.export');

    // Record payment
    Route::get('/record',        [Collector\RecordController::class, 'index'])->name('record.index');
    Route::post('/record/store', [Collector\RecordController::class, 'store'])->name('record.store');

    // Overdue
    Route::get('/overdue',               [Collector\OverdueController::class, 'index'])->name('overdue.index');
    Route::post('/overdue/mark-paid',    [Collector\OverdueController::class, 'markPaid'])->name('overdue.markPaid');
    Route::post('/overdue/mark-pending', [Collector\OverdueController::class, 'markPending'])->name('overdue.markPending');
    Route::post('/overdue/void',         [Collector\OverdueController::class, 'void'])->name('overdue.void');

    // Receipts
    Route::get('/receipts', [Collector\ReceiptController::class, 'index'])->name('receipts.index');

    // Farmers
    Route::get('/farmers',                   [Collector\FarmerController::class, 'index'])->name('farmers.index');
    Route::get('/farmers/register',          [Collector\FarmerController::class, 'create'])->name('farmers.create');
    Route::post('/farmers/add',              [Collector\FarmerController::class, 'store'])->name('farmers.store');
    Route::post('/farmers/delete-pending',   [Collector\FarmerController::class, 'deletePending'])->name('farmers.deletePending');
    Route::post('/farmers/update-status',    [Collector\FarmerController::class, 'updateStatus'])->name('farmers.updateStatus');

    // Profile
    Route::get('/profile',            [Collector\ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/update',    [Collector\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password',  [Collector\ProfileController::class, 'changePassword'])->name('profile.password');
});