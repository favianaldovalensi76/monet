<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonetController;
use App\Http\Controllers\LosReportController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BotSettingController;
use App\Http\Controllers\TelegramUserController;
use App\Http\Controllers\AreaTelegramMappingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;

// Authentication routes (manual, without register)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
});

// Root redirect
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
})->name('root.redirect');

// Routes that require authentication
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // User Management (admin only)
    Route::middleware(['role:admin'])->group(function () {
        Route::resource('users', UserController::class);
    });

    // Data Monnet (accessible by all authenticated users)
    Route::get('/monet-data', [MonetController::class, 'index'])->name('monet.index');
    Route::post('/monet-data/upload-csv', [MonetController::class, 'uploadCsv'])->name('monet.upload_csv');
    Route::get('/monet-data/filter', [MonetController::class, 'filterData'])->name('monet.filter');

    // Laporan Loss (accessible by all authenticated users)
    Route::get('/laporan-loss', [LosReportController::class, 'index'])->name('laporan_los.index');
    Route::get('/laporan-loss/export-excel', [LosReportController::class, 'exportExcel'])->name('laporan_los.export_excel');

    // Telegram Users Management (admin and helpdesk can access)
    Route::middleware(['role:admin,helpdesk'])->group(function () {
        Route::resource('telegram_users', TelegramUserController::class);
    });

    // Area Telegram Mapping Management (admin and helpdesk can access)
    Route::middleware(['role:admin,helpdesk'])->group(function () {
        Route::resource('area_telegram_mapping', AreaTelegramMappingController::class);
    });

    // Admin-only features
    Route::middleware(['role:admin,super_admin'])->group(function () {
        // Bot Settings - Updated route names to match views
        Route::get('/pengaturan-bot', [BotSettingController::class, 'index'])->name('pengaturan_bot');
        Route::post('/pengaturan-bot/update-token', [BotSettingController::class, 'updateToken'])->name('pengaturan_bot.update_token');
        Route::post('/pengaturan-bot/test-connection', [BotSettingController::class, 'testConnection'])->name('pengaturan_bot.test_connection');
        
        // Telegram Groups Management
        Route::post('/pengaturan-bot/telegram-groups', [BotSettingController::class, 'storeGroup'])->name('pengaturan_bot.store_group');
        Route::put('/pengaturan-bot/telegram-groups/{group}', [BotSettingController::class, 'updateGroup'])->name('pengaturan_bot.update_group');
        Route::delete('/pengaturan-bot/telegram-groups/{group}', [BotSettingController::class, 'destroyGroup'])->name('pengaturan_bot.destroy_group');
        
        // Log Aktivitas
        Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log_aktivitas');
    });

    // Profile (accessible by all authenticated users)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// API Routes for AJAX
Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/laporan-los/unreported', [LosReportController::class, 'getUnreportedReportsApi'])->name('api.laporan_los.get_unreported');
    Route::post('/laporan-los/{id}/update-alasan', [LosReportController::class, 'updateAlasanApi'])->name('api.laporan_los.update_alasan');
    Route::post('/laporan-los/kirim-bot', [LosReportController::class, 'kirimBotApi'])->name('api.laporan_los.kirim_bot');
    Route::get('/laporan-los/get-data-for-telegram', [LosReportController::class, 'getDataForTelegramApi'])->name('api.laporan_los.get_data_telegram');
    Route::post('/laporan-los/send-to-telegram', [LosReportController::class, 'sendBatchToTelegramApi'])->name('api.laporan_los.send_batch_telegram');
    Route::post('/laporan-los/send-to-multiple-telegram', [LosReportController::class, 'sendToMultipleTelegramApi'])->name('api.laporan_los.send_multiple_telegram');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartDataApi'])->name('api.dashboard.chart_data');
    
    // Telegram Users API (admin and helpdesk can access)
    Route::middleware(['role:admin,helpdesk'])->group(function () {
        Route::get('/telegram-users/active', [TelegramUserController::class, 'getActiveUsernamesApi'])->name('api.telegram_users.active');
        Route::post('/telegram-users/{telegramUser}/toggle-status', [TelegramUserController::class, 'toggleStatusApi'])->name('api.telegram_users.toggle_status');
        Route::get('/area-mapping/by-area', [AreaTelegramMappingController::class, 'getMappingByAreaApi'])->name('api.area_mapping.by_area');
        Route::post('/area-mapping/{areaTelegramMapping}/toggle-status', [AreaTelegramMappingController::class, 'toggleStatusApi'])->name('api.area_mapping.toggle_status');
    });
    
    // Bot Settings API (admin only)
    Route::middleware(['role:admin,super_admin'])->group(function () {
        Route::get('/telegram-groups', [BotSettingController::class, 'getTelegramGroupsApi'])->name('api.telegram_groups');
    });
});