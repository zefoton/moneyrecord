<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminLogsController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\ChangelogController as AdminChangelogController;
use App\Http\Controllers\Admin\MobileChangelogController as AdminMobileChangelogController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\MailController as AdminMailController;
use App\Http\Controllers\Admin\SeoController as AdminSeoController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\BotProtectionController as AdminBotProtectionController;
use App\Http\Controllers\Admin\SystemController as AdminSystemController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationWebController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ManageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SharedBookController;
use App\Http\Controllers\Auth\PasswordResetOtpController;
use App\Http\Controllers\SafemodeController;
use App\Http\Middleware\EnforceSessionSlug;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\Admin\MobileAppSettingController;
use App\Http\Controllers\Admin\OpenSourceController as AdminOpenSourceController;
use App\Http\Controllers\Api\MobileApiController;
use App\Http\Controllers\MobileWebSessionController;
use App\Http\Controllers\DownloadController;
use App\Http\Middleware\AuthenticateMobileApi;
use App\Http\Middleware\EncryptMobileResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', LandingController::class)->name('landing');
Route::get('/download', [DownloadController::class, 'index'])->name('download');
Route::get('/download/apk', [DownloadController::class, 'downloadApk'])->name('download.apk');

// Uptime/probe endpoint. Replaces Laravel's built-in health page, which ships
// a Tailwind-CDN template (fonts.bunny + @tailwindcss/browser + inline style)
// that our nonce-only CSP blocks. This one is a branded, CSP-safe view.
Route::get('/up', fn () => response()->view('up', [], 200))->name('up');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots.text');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap.xml');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle.auth')->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle.auth')->name('register.store');
    Route::get('/register/otp', [AuthController::class, 'showRegisterOtp'])->name('register.otp');
    Route::post('/register/otp', [AuthController::class, 'verifyRegisterOtp'])
        ->middleware('throttle.auth')->name('register.otp.verify');
    Route::get('/register/sukses', [AuthController::class, 'registerSuccess'])->name('register.success');

    // Forgot password via OTP
    Route::get('/lupa-password', [PasswordResetOtpController::class, 'showRequestForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetOtpController::class, 'sendOtp'])
        ->middleware('throttle:20,1')->name('password.email');
    Route::get('/lupa-password/otp', [PasswordResetOtpController::class, 'showOtpForm'])->name('password.otp');
    Route::post('/lupa-password/otp', [PasswordResetOtpController::class, 'verifyOtp'])
        ->middleware('throttle:20,1')->name('password.otp.verify');
    Route::get('/lupa-password/reset', [PasswordResetOtpController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/lupa-password/reset', [PasswordResetOtpController::class, 'updatePassword'])
        ->middleware('throttle:20,1')->name('password.update');
});

// Safemode admin emergency routes (/adm_001)
Route::get('/adm_001', [SafemodeController::class, 'index'])->name('safemode.index');
Route::post('/adm_001/login', [SafemodeController::class, 'login'])
    ->middleware('throttle.auth')->name('safemode.login');
Route::post('/adm_001/disable', [SafemodeController::class, 'disable'])
    ->name('safemode.disable');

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
Route::get('/changelog', [LandingController::class, 'changelog'])->name('changelog');
Route::get('/mobile/changelog', [LandingController::class, 'mobileChangelog'])->name('mobile.changelog');

/*
|--------------------------------------------------------------------------
| Setup wizard for a brand-new account
|--------------------------------------------------------------------------
|
| RequiresOnboarding redirects an incomplete regular account here. Admins and
| the superadmin owner never reach these routes. Every screen is reachable
| directly Ã¢â‚¬â€ each one checks its own prerequisites and bounces backwards Ã¢â‚¬â€ so
| the wizard survives a refresh or a hand-typed URL.
|
*/
Route::middleware('auth')->prefix('setup')->group(function () {
    Route::get('/', [OnboardingController::class, 'index'])->name('setup.index');

    Route::get('/aset', [OnboardingController::class, 'asset'])->name('setup.asset');
    Route::post('/aset', [OnboardingController::class, 'storeAsset'])->name('setup.asset.store');

    Route::get('/kategori', [OnboardingController::class, 'categories'])->name('setup.categories');
    Route::post('/kategori', [OnboardingController::class, 'storeCategories'])->name('setup.categories.store');

    Route::get('/transaksi', [OnboardingController::class, 'transaction'])->name('setup.transaction');
    Route::post('/transaksi', [OnboardingController::class, 'storeTransaction'])->name('setup.transaction.store');
    Route::post('/transaksi/skip', [OnboardingController::class, 'skipTransaction'])->name('setup.transaction.skip');

    Route::get('/selesai', [OnboardingController::class, 'done'])->name('setup.done');
    Route::post('/selesai', [OnboardingController::class, 'finish'])->name('setup.finish');
});

/*
|--------------------------------------------------------------------------
| Authenticated app
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnforceSessionSlug::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ---- Notifikasi (Web) ----
    Route::post('/notifications/read', [NotificationWebController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationWebController::class, 'markAllRead'])->name('notifications.read-all');

    // ---- Feedback (Modul 4) ----
    Route::get('/masukan', [FeedbackController::class, 'create'])->name('feedback.create');
    Route::post('/masukan', [FeedbackController::class, 'store'])->name('feedback.store')->middleware('throttle:20,1');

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

    // ---- Debts & receivables (new) ----
    Route::get('/hutang-piutang', [DebtController::class, 'index'])->name('debts.index');
    Route::get('/hutang-piutang/tambah', [DebtController::class, 'create'])->name('debts.create');
    Route::post('/hutang-piutang', [DebtController::class, 'store'])->name('debts.store');
    Route::get('/hutang-piutang/{debt}', [DebtController::class, 'show'])->name('debts.show');
    Route::get('/hutang-piutang/{debt}/edit', [DebtController::class, 'edit'])->name('debts.edit');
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

    // ---- Catat Bersama (Collaborative Bookkeeping) ----
    Route::get('/catat-bersama', [SharedBookController::class, 'index'])->name('shared.index');
    Route::post('/catat-bersama', [SharedBookController::class, 'store'])->name('shared.store');
    Route::get('/catat-bersama/api/cari-user', [SharedBookController::class, 'searchUsers'])->name('shared.search-users');
    Route::get('/catat-bersama/{book}', [SharedBookController::class, 'show'])->name('shared.show');
    Route::get('/catat-bersama/{book}/transaksi', [SharedBookController::class, 'transactions'])->name('shared.transactions');
    Route::post('/catat-bersama/{book}/transaksi', [SharedBookController::class, 'storeTransaction'])->name('shared.transactions.store');
    Route::get('/catat-bersama/{book}/aset', [SharedBookController::class, 'assets'])->name('shared.assets');
    Route::post('/catat-bersama/{book}/aset', [SharedBookController::class, 'storeAsset'])->name('shared.assets.store');
    Route::get('/catat-bersama/{book}/analisis', [SharedBookController::class, 'analysis'])->name('shared.analysis');
    Route::get('/catat-bersama/{book}/anggota', [SharedBookController::class, 'members'])->name('shared.members');
    Route::post('/catat-bersama/{book}/anggota', [SharedBookController::class, 'addMember'])->name('shared.members.store');
    Route::delete('/catat-bersama/{book}/anggota/{member}', [SharedBookController::class, 'removeMember'])->name('shared.members.destroy');
    Route::get('/catat-bersama/{book}/pengaturan', [SharedBookController::class, 'settings'])->name('shared.settings');
    Route::put('/catat-bersama/{book}/pengaturan', [SharedBookController::class, 'updateSettings'])->name('shared.settings.update');
    Route::delete('/catat-bersama/{book}', [SharedBookController::class, 'destroy'])->name('shared.destroy');
    Route::post('/catat-bersama/{book}/keluar', [SharedBookController::class, 'leave'])->name('shared.leave');
    Route::post('/catat-bersama/undangan/{invitation}/setujui', [SharedBookController::class, 'acceptInvitation'])->name('shared.invitation.accept');
    Route::post('/catat-bersama/undangan/{invitation}/tolak', [SharedBookController::class, 'rejectInvitation'])->name('shared.invitation.reject');
    Route::post('/catat-bersama/{book}/permintaan-saldo', [SharedBookController::class, 'storeFundRequest'])->name('shared.fund-requests.store');
    Route::post('/catat-bersama/{book}/permintaan-saldo/{fundRequest}/setujui', [SharedBookController::class, 'acceptFundRequest'])->name('shared.fund-requests.accept');
    Route::post('/catat-bersama/{book}/permintaan-saldo/{fundRequest}/tolak', [SharedBookController::class, 'rejectFundRequest'])->name('shared.fund-requests.reject');
    Route::delete('/catat-bersama/{book}/permintaan-saldo/{fundRequest}', [SharedBookController::class, 'cancelFundRequest'])->name('shared.fund-requests.cancel');

    // ---- Profile & settings ----
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/anggaran', [SettingsController::class, 'updateBudget'])->name('settings.budget');
    Route::put('/pengaturan/mata-uang', [SettingsController::class, 'saveCurrency'])->name('settings.currency');

    Route::get('/pengaturan/ai', [SettingsController::class, 'ai'])->name('settings.ai');
    Route::put('/pengaturan/ai', [SettingsController::class, 'saveAi'])->name('settings.ai.save');
    Route::post('/pengaturan/ai/models', [SettingsController::class, 'loadModels'])->name('settings.ai.models')->middleware('throttle:30,1');
    Route::post('/pengaturan/ai/test', [SettingsController::class, 'testAi'])->name('settings.ai.test')->middleware('throttle:30,1');

    Route::get('/pengaturan/telegram', [SettingsController::class, 'telegram'])->name('settings.telegram');
    Route::put('/pengaturan/telegram', [SettingsController::class, 'saveTelegram'])->name('settings.telegram.save');
    Route::post('/pengaturan/telegram/test', [SettingsController::class, 'testTelegram'])->name('settings.telegram.test')->middleware('throttle:30,1');
});

// ---- Admin panel ----
// `role:` is the single gate: role:admin = staff, role:superadmin = owner.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('logs', [AdminLogsController::class, 'index'])->name('logs.index');

        Route::get('artikel', [AdminArticleController::class, 'index'])->name('articles.index');
        Route::get('artikel/tambah', [AdminArticleController::class, 'create'])->name('articles.create');
        Route::post('artikel', [AdminArticleController::class, 'store'])->name('articles.store')->middleware('throttle:60,1');
        Route::get('artikel/{article}/edit', [AdminArticleController::class, 'edit'])->name('articles.edit');
        Route::put('artikel/{article}', [AdminArticleController::class, 'update'])->name('articles.update')->middleware('throttle:60,1');
        Route::delete('artikel/{article}', [AdminArticleController::class, 'destroy'])->name('articles.destroy')->middleware('throttle:60,1');

        Route::get('donasi', [AdminDonationController::class, 'index'])->name('donasi.index');
        Route::put('donasi', [AdminDonationController::class, 'store'])->name('donasi.store')->middleware('throttle:60,1');

        Route::get('changelog', [AdminChangelogController::class, 'index'])->name('changelog.index');
        Route::get('changelog/tambah', [AdminChangelogController::class, 'create'])->name('changelog.create');
        Route::post('changelog', [AdminChangelogController::class, 'store'])->name('changelog.store')->middleware('throttle:60,1');
        Route::get('changelog/{changelog}/edit', [AdminChangelogController::class, 'edit'])->name('changelog.edit');
        Route::put('changelog/{changelog}', [AdminChangelogController::class, 'update'])->name('changelog.update')->middleware('throttle:60,1');
        Route::delete('changelog/{changelog}', [AdminChangelogController::class, 'destroy'])->name('changelog.destroy')->middleware('throttle:60,1');

        Route::get('mobile-changelog', [AdminMobileChangelogController::class, 'index'])->name('mobile-changelog.index');
        Route::get('mobile-changelog/tambah', [AdminMobileChangelogController::class, 'create'])->name('mobile-changelog.create');
        Route::post('mobile-changelog', [AdminMobileChangelogController::class, 'store'])->name('mobile-changelog.store')->middleware('throttle:60,1');
        Route::get('mobile-changelog/{mobileChangelog}/edit', [AdminMobileChangelogController::class, 'edit'])->name('mobile-changelog.edit');
        Route::put('mobile-changelog/{mobileChangelog}', [AdminMobileChangelogController::class, 'update'])->name('mobile-changelog.update')->middleware('throttle:60,1');
        Route::delete('mobile-changelog/{mobileChangelog}', [AdminMobileChangelogController::class, 'destroy'])->name('mobile-changelog.destroy')->middleware('throttle:60,1');

        Route::get('pengumuman', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('pengumuman/tambah', [AdminAnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('pengumuman', [AdminAnnouncementController::class, 'store'])->name('announcements.store')->middleware('throttle:60,1');
        Route::get('pengumuman/{announcement}/edit', [AdminAnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('pengumuman/{announcement}', [AdminAnnouncementController::class, 'update'])->name('announcements.update')->middleware('throttle:60,1');
        Route::delete('pengumuman/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy')->middleware('throttle:60,1');

        Route::get('masukan', [AdminFeedbackController::class, 'index'])->name('feedback.index');
        Route::get('masukan/{feedback}', [AdminFeedbackController::class, 'show'])->name('feedback.show');
        Route::put('masukan/{feedback}/selesai', [AdminFeedbackController::class, 'markDone'])->name('feedback.done')->middleware('throttle:30,1');
        Route::put('masukan/{feedback}/buka', [AdminFeedbackController::class, 'reopen'])->name('feedback.reopen')->middleware('throttle:30,1');
        Route::put('masukan/{feedback}/balas', [AdminFeedbackController::class, 'reply'])->name('feedback.reply')->middleware('throttle:30,1');
        Route::get('masukan/{feedback}/gambar', [AdminFeedbackController::class, 'screenshot'])->name('feedback.screenshot');

        Route::get('pengguna', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('pengguna', [AdminUserController::class, 'store'])->name('users.store')->middleware('throttle:60,1');
        Route::put('pengguna/{user}', [AdminUserController::class, 'update'])->name('users.update')->middleware('throttle:60,1');
        Route::put('pengguna/{user}/peran', [AdminUserController::class, 'updateRole'])->name('users.role')->middleware('throttle:30,1');
        Route::post('pengguna/{user}/suspen', [AdminUserController::class, 'suspend'])
            ->name('users.suspend')->middleware('throttle:30,1');
        Route::post('pengguna/{user}/batalkan-suspen', [AdminUserController::class, 'unsuspend'])
            ->name('users.unsuspend')->middleware('throttle:30,1');
        Route::post('pengguna/{user}/ban', [AdminUserController::class, 'ban'])
            ->name('users.ban')->middleware('throttle:30,1');
        Route::post('pengguna/{user}/batalkan-ban', [AdminUserController::class, 'unban'])
            ->name('users.unban')->middleware('throttle:30,1');
        Route::post('pengguna/{user}/logout', [AdminUserController::class, 'forceLogout'])
            ->name('users.logout')->middleware('throttle:60,1');
        Route::post('pengguna/{user}/reset-password', [AdminUserController::class, 'resetPassword'])
            ->name('users.reset-password')->middleware('throttle:30,1');
        Route::post('pengguna/{user}/impersonate', [AdminUserController::class, 'impersonate'])
            ->name('users.impersonate')->middleware('throttle:30,1');
        Route::get('pengguna/{user}/transaksi', [AdminUserController::class, 'userTransactions'])
            ->name('users.transactions');
        Route::delete('pengguna/{user}', [AdminUserController::class, 'destroy'])
            ->name('users.destroy')->middleware('throttle:30,1');

        // ---- Modul 7 (Bagian 3): Email Server ----
        Route::prefix('email')->name('email.')->group(function () {
            Route::get('/', [AdminMailController::class, 'index'])->name('index');
            Route::put('config', [AdminMailController::class, 'config'])
                ->name('config')->middleware('throttle:60,1');
            Route::post('test', [AdminMailController::class, 'testSend'])
                ->name('test')->middleware('throttle:15,1');
        });

        // ---- Modul 7 (Bagian 4): SEO & Meta ----
        Route::get('seo', [AdminSeoController::class, 'index'])->name('seo.index');
        Route::put('seo', [AdminSeoController::class, 'store'])
            ->name('seo.store')->middleware('throttle:60,1');

        // ---- BAGIAN 5 + Modul 5 (FASE 8/9): Analitik pengunjung & statistik ----
        // Aggregates over visits/attributions Ã¢â‚¬â€ readable by any admin. The
        // tracking toggle below is the master kill-switch (1.10.9).
        Route::prefix('analitik')->name('analitik.')->group(function () {
            Route::get('/', [AdminAnalyticsController::class, 'index'])->name('index');
            Route::put('pengaturan', [AdminAnalyticsController::class, 'updateSettings'])
                ->name('settings')->middleware('throttle:60,1');
        });

        // ---- Modul 6: System & Developer Tools (superadmin-only) ----
        // Log files and queue payloads contain sensitive context, so the whole
        // Modul sits behind role:superadmin Ã¢â‚¬â€ a staff admin sees the metrics on
        // the panel dashboard but never the raw internals.
        Route::prefix('sistem')->name('sistem.')->middleware('role:superadmin')->group(function () {
            Route::get('/', [AdminSystemController::class, 'index'])->name('index');

            Route::get('log', [AdminSystemController::class, 'log'])->name('logs');
            Route::get('log/{file}', [AdminSystemController::class, 'logView'])->name('logs.view');
            Route::delete('log/{file}', [AdminSystemController::class, 'logDelete'])
                ->name('logs.destroy')->middleware('throttle:30,1');

            Route::get('antrean', [AdminSystemController::class, 'queue'])->name('queue');
            Route::post('antrean/gagal/coba', [AdminSystemController::class, 'queueRetryAll'])
                ->name('queue.retry')->middleware('throttle:30,1');
            Route::post('antrean/gagal/{id}/coba', [AdminSystemController::class, 'queueRetry'])
                ->name('queue.retry-one')->middleware('throttle:30,1');
            Route::delete('antrean/gagal/{id}', [AdminSystemController::class, 'queueForget'])
                ->name('queue.forget')->middleware('throttle:30,1');
            Route::delete('antrean/gagal', [AdminSystemController::class, 'queuePurge'])
                ->name('queue.purge')->middleware('throttle:30,1');

            Route::post('backup', [AdminSystemController::class, 'backupNow'])
                ->name('backup.run')->middleware('throttle:10,1');
            Route::get('backup/{file}/download', [AdminSystemController::class, 'backupDownload'])
                ->name('backup.download')->middleware('throttle:60,1');
            Route::post('backup/{file}/restore', [AdminSystemController::class, 'backupRestore'])
                ->name('backup.restore')->middleware('throttle:10,1');
            Route::post('backup/upload-restore', [AdminSystemController::class, 'backupUploadRestore'])
                ->name('backup.upload_restore')->middleware('throttle:10,1');
            Route::delete('backup/{file}', [AdminSystemController::class, 'backupDelete'])
                ->name('backup.destroy')->middleware('throttle:30,1');
            Route::put('backup/config', [AdminSystemController::class, 'backupConfig'])
                ->name('backup.config')->middleware('throttle:60,1');

            Route::post('cache', [AdminSystemController::class, 'clearCache'])
                ->name('cache.clear')->middleware('throttle:30,1');
            Route::post('pemeliharaan', [AdminSystemController::class, 'maintenance'])
                ->name('maintenance')->middleware('throttle:30,1');

            // ---- Bot Protection (Cloudflare Turnstile) ----
            Route::prefix('bot-protection')->name('bot-protection.')->group(function () {
                Route::get('/', [AdminBotProtectionController::class, 'index'])->name('index');
                Route::put('/', [AdminBotProtectionController::class, 'update'])->name('update')->middleware('throttle:30,1');
                Route::post('test', [AdminBotProtectionController::class, 'test'])->name('test')->middleware('throttle:30,1');
            });
        });

        // ---- Pengaturan Open Source & GitHub ----
        Route::prefix('opensource')->name('opensource.')->group(function () {
            Route::get('/', [AdminOpenSourceController::class, 'index'])->name('index');
            Route::put('/', [AdminOpenSourceController::class, 'update'])->name('update')->middleware('throttle:30,1');
        });

        // ---- Pengaturan Aplikasi Mobile (Android) ----
        Route::prefix('mobile')->name('mobile.')->group(function () {
            Route::get('/', [MobileAppSettingController::class, 'index'])->name('index');
            Route::put('/', [MobileAppSettingController::class, 'update'])->name('update')->middleware('throttle:30,1');
            Route::post('upload-apk', [MobileAppSettingController::class, 'uploadApk'])->name('upload-apk')->middleware('throttle:30,1');
            Route::post('scan-local-apk', [MobileAppSettingController::class, 'scanLocalApks'])->name('scan-local-apk')->middleware('throttle:30,1');
            Route::post('apk/{release}/aktifkan', [MobileAppSettingController::class, 'activateRelease'])->name('apk.activate')->middleware('throttle:30,1');
            Route::get('apk/{release}/download', [MobileAppSettingController::class, 'downloadRelease'])->name('apk.download');
            Route::delete('apk/{release}', [MobileAppSettingController::class, 'destroyRelease'])->name('apk.destroy')->middleware('throttle:30,1');
        });
    });

// ---- Impersonation exit (Modul 2) ----
// Deliberately outside the role:admin prefix: while impersonating, the
// active role is the target user's, so that gate would answer 404 and the
// superadmin could never get back to the panel.
Route::post('/impersonate/stop', [AdminUserController::class, 'stopImpersonation'])
    ->name('impersonate.stop')->middleware('auth');

// ---- AI assistant (JSON) ----
Route::middleware('auth')->group(function () {
    Route::post('/api/ai/chat', [AiController::class, 'chat'])->name('api.ai.chat');
    Route::post('/api/ai/reset', [AiController::class, 'reset'])->name('api.ai.reset');
    Route::post('/api/ai/scan-struk', [AiController::class, 'scanReceipt'])->name('api.ai.scan');
});

/*
|--------------------------------------------------------------------------
| Mobile Android REST API (/api/mobile-v1)
|--------------------------------------------------------------------------
| Endpoint khusus aplikasi mobile Android Money Record.
| Dilindungi autentikasi JWT, role guard (user biasa saja), dan force update check.
*/
// ---- Discovery / Handshake Endpoint ----
Route::match(['GET', 'OPTIONS'], '/api/mobile', [MobileApiController::class, 'discovery'])->middleware(EncryptMobileResponse::class)->name('api.mobile.discovery');

$mobileRoutes = function () {
    // Status & handshake (cek force update / min version)
    Route::get('/status', [MobileApiController::class, 'status'])->name('status');

    // Register akun baru via mobile
    Route::post('/auth/register', [MobileApiController::class, 'register'])
        ->middleware('throttle:15,1')->name('auth.register');

    // Login (user & admin disamarkan)
    Route::post('/auth/login', [MobileApiController::class, 'login'])
        ->middleware('throttle:15,1')->name('auth.login');

    // Endpoint terproteksi JWT & role:user
    Route::middleware(AuthenticateMobileApi::class)->group(function () {
        Route::get('/auth/me', [MobileApiController::class, 'me'])->name('auth.me');
        Route::post('/auth/web-session', [MobileApiController::class, 'createWebSession'])->name('auth.web-session');
        Route::get('/dashboard', [MobileApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/analysis', [MobileApiController::class, 'analysis'])->name('analysis');
        Route::get('/transactions', [MobileApiController::class, 'transactions'])->name('transactions.index');
        Route::post('/transactions', [MobileApiController::class, 'storeTransaction'])->name('transactions.store');
        Route::put('/transactions/{transaction}', [MobileApiController::class, 'updateTransaction'])->name('transactions.update');
        Route::delete('/transactions/{transaction}', [MobileApiController::class, 'destroyTransaction'])->name('transactions.destroy');
        Route::get('/assets', [MobileApiController::class, 'assets'])->name('assets.index');
        Route::post('/assets', [MobileApiController::class, 'storeAsset'])->name('assets.store');
        Route::put('/assets/{asset}', [MobileApiController::class, 'updateAsset'])->name('assets.update');
        Route::delete('/assets/{asset}', [MobileApiController::class, 'destroyAsset'])->name('assets.destroy');
        Route::get('/categories', [MobileApiController::class, 'categories'])->name('categories.index');
        Route::post('/categories', [MobileApiController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [MobileApiController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [MobileApiController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/debts', [MobileApiController::class, 'debts'])->name('debts.index');
        Route::post('/debts', [MobileApiController::class, 'storeDebt'])->name('debts.store');
        Route::post('/debts/{debt}/pay', [MobileApiController::class, 'payDebt'])->name('debts.pay');

        Route::get('/users/search', [MobileApiController::class, 'searchUsers'])->name('users.search');
        Route::get('/shared-books', [MobileApiController::class, 'sharedBooks'])->name('shared-books.index');
        Route::post('/shared-books', [MobileApiController::class, 'storeSharedBook'])->name('shared-books.store');
        Route::get('/shared-books/{book}', [MobileApiController::class, 'showSharedBook'])->name('shared-books.show');
        Route::put('/shared-books/{book}', [MobileApiController::class, 'updateSharedBook'])->name('shared-books.update');
        Route::delete('/shared-books/{book}', [MobileApiController::class, 'destroySharedBook'])->name('shared-books.destroy');
        Route::post('/shared-books/{book}/leave', [MobileApiController::class, 'leaveSharedBook'])->name('shared-books.leave');
        Route::get('/shared-books/{book}/transactions', [MobileApiController::class, 'sharedBookTransactions'])->name('shared-books.transactions.index');
        Route::get('/shared-books/{book}/analysis', [MobileApiController::class, 'sharedBookAnalysis'])->name('shared-books.analysis');
        Route::post('/shared-books/{book}/members', [MobileApiController::class, 'addSharedBookMember'])->name('shared-books.members.store');
        Route::delete('/shared-books/{book}/members/{memberUser}', [MobileApiController::class, 'removeSharedBookMember'])->name('shared-books.members.destroy');
        Route::post('/shared-books/{book}/transactions', [MobileApiController::class, 'storeSharedBookTransaction'])->name('shared-books.transactions.store');
        Route::post('/shared-books/{book}/fund-requests', [MobileApiController::class, 'storeFundRequest'])->name('shared-books.fund-requests.store');
        Route::post('/shared-books/{book}/fund-requests/{fundRequest}/accept', [MobileApiController::class, 'acceptFundRequest'])->name('shared-books.fund-requests.accept');
        Route::post('/shared-books/{book}/fund-requests/{fundRequest}/reject', [MobileApiController::class, 'rejectFundRequest'])->name('shared-books.fund-requests.reject');
        Route::delete('/shared-books/{book}/fund-requests/{fundRequest}', [MobileApiController::class, 'cancelFundRequest'])->name('shared-books.fund-requests.cancel');
        Route::get('/invitations', [MobileApiController::class, 'invitations'])->name('invitations.index');
        Route::get('/notifications', [MobileApiController::class, 'notifications'])->name('notifications.index');
        Route::post('/notifications/read', [MobileApiController::class, 'markNotificationRead'])->name('notifications.read.mobile');
        Route::post('/notifications/read-all', [MobileApiController::class, 'markAllNotificationsRead'])->name('notifications.read-all.mobile');
        Route::post('/invitations/{invitation}/accept', [MobileApiController::class, 'acceptInvitation'])->name('invitations.accept');
        Route::post('/invitations/{invitation}/reject', [MobileApiController::class, 'rejectInvitation'])->name('invitations.reject');

        Route::get('/ai/status', [MobileApiController::class, 'aiStatus'])->name('ai.status');
        Route::get('/ai/messages', [MobileApiController::class, 'aiMessages'])->name('ai.messages');
        Route::post('/ai/chat', [MobileApiController::class, 'aiChat'])->name('ai.chat');
        Route::post('/ai/clear', [MobileApiController::class, 'aiClear'])->name('ai.clear');
        Route::get('/feedback', [MobileApiController::class, 'feedbackIndex'])->name('feedback.index');
        Route::post('/feedback', [MobileApiController::class, 'feedbackStore'])->name('feedback.store');
    });
};

Route::prefix('api/mobile/v1')->as('api.mobile.')->middleware(EncryptMobileResponse::class)->group($mobileRoutes);
Route::prefix('api/mobile-v1')->as('api.mobile.legacy.')->middleware(EncryptMobileResponse::class)->group($mobileRoutes);

// ---- Mobile-to-Web Session Bridge (/mrmobsess_{token}/{path?}) ----
Route::get('/mrmobsess_{token}/{path?}', [App\Http\Controllers\MobileWebSessionController::class, 'consumeSession'])
    ->where('path', '.*')
    ->name('mobile.web-session.consume');