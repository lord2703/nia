<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Collector;
use App\Http\Controllers\Farmer;
use App\Http\Controllers\PublicController;

// ── Public Homepage ───────────────────────────────────────────
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/search', [PublicController::class, 'search'])->name('public.search');
Route::get('/farmer-detail', [PublicController::class, 'farmerDetail'])->name('public.farmer');

// ── Staff Login (Admin + Collector only) ──────────────────────
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

// ── Farmer Registration Page ──────────────────────────────────
// /farmer now shows the NIA registration form only (no login UI).
// Farmers register here; admin approves from the admin portal.
Route::prefix('farmer')->name('farmer.')->group(function () {
    Route::get('/', [LoginController::class, 'showFarmerLogin'])->name('login');
    Route::get('/logout', [LoginController::class, 'farmerLogout'])->name('logout');
    Route::post('/register', [Farmer\DashboardController::class, 'register'])->name('register');

    // Farmer portal — protected routes for existing farmer accounts
    Route::middleware('farmer')->group(function () {
        Route::get('/dashboard',      [Farmer\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/contributions',  [Farmer\ContributionController::class, 'index'])->name('contributions.index');
        Route::get('/notifications',  [Farmer\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/mark-read', [Farmer\NotificationController::class, 'markRead'])->name('notifications.markRead');
        Route::get('/profile',        [Farmer\ProfileController::class, 'index'])->name('profile.index');
        Route::post('/profile/update',[Farmer\ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/password',[Farmer\ProfileController::class, 'changePassword'])->name('profile.password');
    });
});

// ── Admin ─────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Notifications
    Route::get('/ajax/get-notifications',        [Admin\NotificationController::class, 'get'])->name('notifications.get');
    Route::post('/ajax/mark-notifications-read', [Admin\NotificationController::class, 'markRead'])->name('notifications.markRead');

    // Farmers
    Route::get('/farmers',              [Admin\FarmerController::class, 'index'])->name('farmers.index');
    Route::post('/farmers/add',         [Admin\FarmerController::class, 'store'])->name('farmers.store');
    Route::post('/farmers/edit',        [Admin\FarmerController::class, 'update'])->name('farmers.update');
    Route::post('/farmers/delete',      [Admin\FarmerController::class, 'destroy'])->name('farmers.destroy');
    Route::post('/farmers/approve',     [Admin\FarmerController::class, 'approve'])->name('farmers.approve');
    Route::post('/farmers/reject',      [Admin\FarmerController::class, 'reject'])->name('farmers.reject');
    Route::post('/farmers/edit-history',   [Admin\FarmerController::class, 'editHistory'])->name('farmers.editHistory');
    Route::post('/farmers/delete-history', [Admin\FarmerController::class, 'deleteHistory'])->name('farmers.deleteHistory');

    // Contributions
    Route::get('/contributions',        [Admin\ContributionController::class, 'index'])->name('contributions.index');
    Route::post('/contributions/add',   [Admin\ContributionController::class, 'store'])->name('contributions.store');
    Route::post('/contributions/edit',  [Admin\ContributionController::class, 'update'])->name('contributions.update');
    Route::post('/contributions/delete',[Admin\ContributionController::class, 'destroy'])->name('contributions.destroy');

    // Reports
    Route::get('/reports',              [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/generate',    [Admin\ReportController::class, 'generate'])->name('reports.generate');

    // Audit
    Route::get('/audit',                [Admin\AuditController::class, 'index'])->name('audit.index');
    Route::post('/audit/delete',        [Admin\AuditController::class, 'destroy'])->name('audit.destroy');
    Route::get('/audit/export',         [Admin\AuditController::class, 'export'])->name('audit.export');

    // Users
    Route::get('/users',                        [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users/add',                   [Admin\UserController::class, 'store'])->name('users.store');
    Route::post('/users/edit',                  [Admin\UserController::class, 'update'])->name('users.update');
    Route::post('/users/delete',                [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/create-farmer-account', [Admin\UserController::class, 'createFarmerAccount'])->name('users.createFarmerAccount');

    // Settings
    Route::get('/settings',              [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/save',        [Admin\SettingController::class, 'save'])->name('settings.save');
    Route::get('/settings/get',          [Admin\SettingController::class, 'getSetting'])->name('settings.get');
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
    Route::get('/ajax/get-notifications',        [Collector\NotificationController::class, 'get'])->name('notifications.get');
    Route::post('/ajax/mark-notifications-read', [Collector\NotificationController::class, 'markRead'])->name('notifications.markRead');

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
    Route::post('/overdue/delete',       [Collector\OverdueController::class, 'destroy'])->name('overdue.destroy');

    // Receipts
    Route::get('/receipts', [Collector\ReceiptController::class, 'index'])->name('receipts.index');

    // Farmers
    Route::get('/farmers',                   [Collector\FarmerController::class, 'index'])->name('farmers.index');
    Route::post('/farmers/add',              [Collector\FarmerController::class, 'store'])->name('farmers.store');
    Route::post('/farmers/delete-pending',   [Collector\FarmerController::class, 'deletePending'])->name('farmers.deletePending');
    Route::post('/farmers/update-status',    [Collector\FarmerController::class, 'updateStatus'])->name('farmers.updateStatus');
    Route::post('/farmers/delete',           [Collector\FarmerController::class, 'destroy'])->name('farmers.destroy');

    // Profile
    Route::get('/profile',            [Collector\ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/update',    [Collector\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password',  [Collector\ProfileController::class, 'changePassword'])->name('profile.password');
});