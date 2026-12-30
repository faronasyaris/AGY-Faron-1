<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtVaultController;
use App\Http\Controllers\PrivateReceiptController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VoiceController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated Routes (any status)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account/status', [AuthController::class, 'accountStatus'])->name('account.status');
    Route::get('/account/change-password', [AuthController::class, 'showChangePassword'])->name('account.change-password');
    Route::post('/account/change-password', [AuthController::class, 'changePassword'])->name('account.change-password.post');
});

// Active & Password-Changed User Routes
Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/account/preferences', [AuthController::class, 'updatePreferences'])->name('account.preferences');

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    // Wallets
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::patch('/wallets/{wallet}', [WalletController::class, 'update'])->name('wallets.update');
    Route::delete('/wallets/{wallet}', [WalletController::class, 'destroy'])->name('wallets.destroy');
    Route::post('/wallets/{wallet}/initial-balance', [WalletController::class, 'updateInitialBalance'])->name('wallets.initial-balance');
    Route::post('/wallets/transfer', [WalletController::class, 'transfer'])->name('wallets.transfer');

    // Voice NLP
    Route::post('/voice/parse', [VoiceController::class, 'parse'])->name('voice.parse');
    Route::post('/voice/commit', [VoiceController::class, 'commit'])->name('voice.commit');

    // Analytics, Budgets & Savings Goals
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export', [AnalyticsController::class, 'exportCsv'])->name('analytics.export');
    Route::post('/budgets', [AnalyticsController::class, 'storeBudget'])->name('budgets.store');
    Route::post('/goals', [AnalyticsController::class, 'storeGoal'])->name('goals.store');
    Route::post('/goals/{goal}/contribute', [AnalyticsController::class, 'contributeGoal'])->name('goals.contribute');

    // Private Receipts
    Route::get('/receipts/{type}/{id}', [PrivateReceiptController::class, 'show'])->name('receipts.show');

    // Debt Vault Lock & Unlock
    Route::get('/debts/lock', [DebtVaultController::class, 'showLock'])->name('debts.lock');
    Route::post('/debts/unlock', [DebtVaultController::class, 'unlock'])->name('debts.unlock');
    Route::post('/debts/lock-now', [DebtVaultController::class, 'lockNow'])->name('debts.lock-now');
    Route::post('/debts/reset-vault-password', [DebtVaultController::class, 'resetVaultPassword'])->name('debts.reset-password');

    // Debt Vault Protected Routes
    Route::middleware('vault.unlocked')->group(function () {
        Route::get('/debts', [DebtVaultController::class, 'index'])->name('debts.index');
        Route::post('/debts', [DebtVaultController::class, 'store'])->name('debts.store');
        Route::post('/debts/{debt}/pay', [DebtVaultController::class, 'pay'])->name('debts.pay');
    });

    // Zero-Leakage Admin Panel
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/approve', [AdminUserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/settings/approval', [AdminUserController::class, 'toggleApprovalSetting'])->name('settings.approval');
    });
});
