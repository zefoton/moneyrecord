<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ManageController;
use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', LandingController::class)->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle.auth')->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle.auth')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Public documentation
|--------------------------------------------------------------------------
*/
Route::get('/help', [HelpController::class, 'index'])->name('help.index');
Route::get('/help/{slug}', [HelpController::class, 'show'])->name('help.show');

Route::get('/syarat-ketentuan', [LandingController::class, 'terms'])->name('legal.terms');
Route::get('/kebijakan-privasi', [LandingController::class, 'privacy'])->name('legal.privacy');
Route::get('/hubungi-kontak', [LandingController::class, 'contact'])->name('legal.contact');

/*
|--------------------------------------------------------------------------
| PWA
|--------------------------------------------------------------------------
*/
Route::get('/manifest.json', [LandingController::class, 'manifest'])->name('manifest');
Route::get('/sw.js', [LandingController::class, 'serviceWorker'])->name('sw');

/*
|--------------------------------------------------------------------------
| Authenticated app
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ---- Transactions ----
    Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transaksi/tambah', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transaksi', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transaksi/{trx}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transaksi/{trx}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transaksi/{trx}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    // ---- History & analysis ----
    Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
    Route::get('/riwayat/export/csv', [HistoryController::class, 'exportCsv'])->name('history.export.csv');
    Route::get('/riwayat/export/pdf', [HistoryController::class, 'exportPdf'])->name('history.export.pdf');
    Route::get('/analisis', AnalisisController::class)->name('analisis');

    // ---- Assets ----
    Route::get('/aset', [AssetController::class, 'index'])->name('assets.index');
    Route::post('/aset', [AssetController::class, 'store'])->name('assets.store');
    Route::put('/aset/{asset}', [AssetController::class, 'update'])->name('assets.update');
    Route::delete('/aset/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
    Route::post('/aset/terpilih', [AssetController::class, 'saveSelected'])->name('assets.selected');
    Route::post('/aset/urutan', [AssetController::class, 'reorder'])->name('assets.reorder');

    // ---- Categories ----
    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // ---- Debts & receivables (new) ----
    Route::get('/hutang-piutang', [DebtController::class, 'index'])->name('debts.index');
    Route::get('/hutang-piutang/tambah', [DebtController::class, 'create'])->name('debts.create');
    Route::post('/hutang-piutang', [DebtController::class, 'store'])->name('debts.store');
    Route::get('/hutang-piutang/{debt}', [DebtController::class, 'show'])->name('debts.show');
    Route::put('/hutang-piutang/{debt}', [DebtController::class, 'update'])->name('debts.update');
    Route::delete('/hutang-piutang/{debt}', [DebtController::class, 'destroy'])->name('debts.destroy');
    Route::post('/hutang-piutang/{debt}/bayar', [DebtController::class, 'pay'])->name('debts.pay');
    Route::delete('/hutang-piutang/{debt}/batal', [DebtController::class, 'cancel'])->name('debts.cancel');
    Route::delete('/hutang-piutang/bayar/{payment}', [DebtController::class, 'deletePayment'])->name('debts.payment.destroy');

    // ---- Categories (full CRUD UI) ----
    Route::get('/kategori', [ManageController::class, 'categories'])->name('categories.index');
    Route::post('/kategori', [ManageController::class, 'storeCategory'])->name('categories.store');
    Route::put('/kategori/{category}', [ManageController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/kategori/{category}', [ManageController::class, 'destroyCategory'])->name('categories.destroy');

    // ---- Contacts ----
    Route::get('/kontak', [ManageController::class, 'contacts'])->name('contacts.index');
    Route::post('/kontak', [ContactController::class, 'store'])->name('contacts.store');
    Route::put('/kontak/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/kontak/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    // ---- Profile & settings ----
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/anggaran', [SettingsController::class, 'updateBudget'])->name('settings.budget');

    Route::get('/pengaturan/ai', [SettingsController::class, 'ai'])->name('settings.ai');
    Route::put('/pengaturan/ai', [SettingsController::class, 'saveAi'])->name('settings.ai.save');
    Route::post('/pengaturan/ai/models', [SettingsController::class, 'loadModels'])->name('settings.ai.models');
    Route::post('/pengaturan/ai/test', [SettingsController::class, 'testAi'])->name('settings.ai.test');

    Route::get('/pengaturan/telegram', [SettingsController::class, 'telegram'])->name('settings.telegram');
    Route::put('/pengaturan/telegram', [SettingsController::class, 'saveTelegram'])->name('settings.telegram.save');
    Route::post('/pengaturan/telegram/test', [SettingsController::class, 'testTelegram'])->name('settings.telegram.test');

    // ---- Admin panel ----
    // `role:` is the single gate: role:admin = staff, role:superadmin = owner.
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('artikel', [AdminArticleController::class, 'index'])->name('articles.index');
        Route::get('artikel/tambah', [AdminArticleController::class, 'create'])->name('articles.create');
        Route::post('artikel', [AdminArticleController::class, 'store'])->name('articles.store');
        Route::get('artikel/{article}/edit', [AdminArticleController::class, 'edit'])->name('articles.edit');
        Route::put('artikel/{article}', [AdminArticleController::class, 'update'])->name('articles.update');
        Route::delete('artikel/{article}', [AdminArticleController::class, 'destroy'])->name('articles.destroy');

        Route::get('pengguna', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('pengguna', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('pengguna/{user}/peran', [AdminUserController::class, 'updateRole'])->name('users.role');
        Route::post('pengguna/{user}/status', [AdminUserController::class, 'toggleSuspension'])->name('users.suspend');
        Route::delete('pengguna/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    });

    // ---- AI assistant (JSON) ----
    Route::post('/api/ai/chat', [AiController::class, 'chat'])->name('api.ai.chat');
    Route::post('/api/ai/reset', [AiController::class, 'reset'])->name('api.ai.reset');
    Route::post('/api/ai/scan-struk', [AiController::class, 'scanReceipt'])->name('api.ai.scan');
});
