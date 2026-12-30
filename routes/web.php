<?php

use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AgendaController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\PartnershipController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\MediaPortalController;
use App\Http\Controllers\Pendaftar\MediaProfileController;
use App\Http\Controllers\Pendaftar\MonthlyReportController;
use App\Http\Controllers\Pendaftar\PortalPageController;
use App\Http\Controllers\Pendaftar\SubmissionController;
use App\Http\Controllers\Pimpinan\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/portal/{media}', [MediaPortalController::class, 'show'])
    ->whereIn('media', array_keys(config('media_portals.portals')))
    ->name('media.portal');

Route::middleware('guest')->group(function () {
    Route::get('/login', function (Request $request) {
        $mediaSlug = $request->query('media');
        $portal = is_string($mediaSlug) ? config("media_portals.portals.{$mediaSlug}") : null;

        abort_if($mediaSlug !== null && $portal === null, 404);

        return view('auth.login', [
            'portal' => $portal,
            'mediaSlug' => $mediaSlug,
        ]);
    })->name('login');

    Route::get('/daftar/{media}', function (string $media) {
        $portal = config("media_portals.portals.{$media}");

        abort_if($portal === null, 404);

        return view('auth.register', [
            'portal' => $portal,
            'mediaSlug' => $media,
        ]);
    })->whereIn('media', array_keys(config('media_portals.portals')))->name('register.page');

    Route::post('/register/email-otp', [AuthController::class, 'sendRegistrationEmailOtp'])
        ->middleware('throttle:6,1')
        ->name('register.email-otp');

    Route::get('/lupa-password', fn () => view('pages.placeholder', [
        'title' => 'Lupa Kata Sandi',
        'description' => 'Pemulihan kata sandi akan dilengkapi pada tahap berikutnya.',
    ]))->name('password.placeholder');

    Route::get('/pemulihan-2fa', fn () => view('pages.placeholder', [
        'title' => 'Pemulihan Google Authenticator',
        'description' => 'Pemulihan 2FA memerlukan bantuan administrator SIP MEDIA.',
    ]))->name('2fa.recovery.placeholder');

    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.submit');
});

Route::view('/panduan-sop', 'pages.placeholder', [
    'title' => 'Panduan SOP & Alur 4 Fase',
    'description' => 'Panduan SOP dan tahapan kerja sama media.',
])->name('guide.show');

Route::view('/format-surat-mou', 'pages.placeholder', [
    'title' => 'Format Surat & MOU',
    'description' => 'Format surat dan dokumen MOU kerja sama media.',
])->name('documents.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/2fa/setup', [TwoFactorController::class, 'showSetup'])->name('2fa.setup');
    Route::post('/2fa/enable', [TwoFactorController::class, 'enable'])
        ->middleware('throttle:6,1')
        ->name('2fa.enable');
    Route::get('/2fa/verify', [TwoFactorController::class, 'showVerify'])->name('2fa.verify');
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])
        ->middleware('throttle:6,1')
        ->name('2fa.verify.submit');
    Route::delete('/2fa/disable', [TwoFactorController::class, 'disable'])->name('2fa.disable');
});

Route::middleware(['auth', '2fa.verified', 'role:pendaftar'])
    ->prefix('pendaftar')
    ->name('pendaftar.')
    ->group(function () {
        Route::get('/dashboard', [PortalPageController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil-perusahaan', [PortalPageController::class, 'companyProfile'])
            ->name('profile.page');
        Route::get('/pengajuan', [PortalPageController::class, 'submissions'])->name('submissions.page');
        Route::get('/pengajuan/konfirmasi', [PortalPageController::class, 'confirmation'])
            ->name('submissions.confirmation');
        Route::get('/perbaikan-riwayat', [PortalPageController::class, 'repairs'])
            ->name('repairs.page');
        Route::get('/agenda-bukti-tayang', [PortalPageController::class, 'agenda'])->name('agenda.page');
        Route::get('/notifikasi', [PortalPageController::class, 'notifications'])->name('notifications.page');
        Route::post('/notifikasi/preferensi', [PortalPageController::class, 'saveNotificationPreferences'])
            ->name('notifications.preferences');
        Route::get('/bantuan', [PortalPageController::class, 'faq'])->name('faq.page');
        Route::get('/akun', [PortalPageController::class, 'account'])->name('account.page');
        Route::put('/akun', [PortalPageController::class, 'updateAccount'])->name('account.update');
        Route::post('/akun/reset-2fa', [PortalPageController::class, 'resetOwnTwoFactor'])->name('account.reset2fa');
        Route::get('/profile', [MediaProfileController::class, 'show'])->name('profile.show');
        Route::patch('/profile', [MediaProfileController::class, 'update'])->name('profile.update');
        Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::post('/submissions', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::post('/submissions/{id}/resubmit', [SubmissionController::class, 'resubmit'])
            ->name('submissions.resubmit');
        Route::get('/monthly-reports', [MonthlyReportController::class, 'index'])
            ->name('monthly-reports.index');
        Route::post('/monthly-reports', [MonthlyReportController::class, 'store'])
            ->name('monthly-reports.store');
    });

Route::middleware(['auth', '2fa.verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminPageController::class, 'dashboard'])->name('dashboard');
        Route::get('/antrean-pengajuan', [AdminPageController::class, 'queue'])->name('queue');
        Route::get('/antrean-pengajuan/export', [AdminPageController::class, 'exportQueue'])->name('queue.export');
        Route::get('/pemeriksaan-dokumen/{submission?}', [AdminPageController::class, 'review'])->name('review');
        Route::patch('/pemeriksaan-dokumen/{submission}/dokumen/{document}', [AdminPageController::class, 'updateDocument'])
            ->name('review.document');
        Route::patch('/pemeriksaan-dokumen/{submission}/rekomendasi', [AdminPageController::class, 'submitRecommendation'])
            ->name('review.recommend');
        Route::get('/pemeriksaan-dokumen/{submission}/dokumen/{document}/file', [AdminPageController::class, 'previewDocumentFile'])
            ->name('review.file');
        Route::get('/aktivasi-mou/{partnership?}', [AdminPageController::class, 'mou'])->name('mou');
        Route::post('/aktivasi-mou/{partnership}/activate', [AdminPageController::class, 'activateMou'])
            ->name('mou.activate');
        Route::post('/aktivasi-mou/kategori', [AdminPageController::class, 'storeCategoryWeb'])
            ->name('mou.categories.store');
        Route::post('/aktivasi-mou/syarat', [AdminPageController::class, 'storeRequirementWeb'])
            ->name('mou.requirements.store');
        Route::get('/agenda-bukti-tayang', [AdminPageController::class, 'agendasPage'])->name('agendas.page');
        Route::post('/agenda-bukti-tayang', [AdminPageController::class, 'storeAgendaWeb'])->name('agendas.store.web');
        Route::patch('/agenda-bukti-tayang/laporan/{report}', [AdminPageController::class, 'verifyMonthlyReport'])
            ->name('reports.verify');
        Route::get('/laporan-ekspor', [AdminPageController::class, 'reportsPage'])->name('reports.page');
        Route::get('/laporan-ekspor/export/{type}', [AdminPageController::class, 'exportReport'])->name('reports.export');
        Route::get('/master-data', [AdminPageController::class, 'masterDataPage'])->name('master-data.page');
        Route::put('/master-data/syarat/{requirementMaster}', [AdminPageController::class, 'updateRequirementWeb'])
            ->name('master.requirements.update');
        Route::get('/akun-pengguna', [AdminPageController::class, 'usersPage'])->name('users.page');
        Route::post('/akun-pengguna', [AdminPageController::class, 'storeUserWeb'])->name('users.store');
        Route::put('/akun-pengguna/{targetUser}', [AdminPageController::class, 'updateUserWeb'])->name('users.update');
        Route::post('/akun-pengguna/{targetUser}/reset-2fa', [AdminPageController::class, 'resetUserTwoFactor'])
            ->name('users.reset2fa');
        Route::get('/profil', [AdminPageController::class, 'profilePage'])->name('profile.page');
        Route::put('/profil', [AdminPageController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profil/reset-2fa', [AdminPageController::class, 'resetOwnTwoFactor'])->name('profile.reset2fa');
        Route::get('/notifikasi', [AdminPageController::class, 'notificationsPage'])->name('notifications.page');

        Route::get('/categories', [MasterDataController::class, 'categories'])->name('categories.index');
        Route::post('/categories', [MasterDataController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [MasterDataController::class, 'updateCategory'])
            ->name('categories.update');
        Route::delete('/categories/{category}', [MasterDataController::class, 'destroyCategory'])
            ->name('categories.destroy');

        Route::get('/requirement-masters', [MasterDataController::class, 'requirements'])
            ->name('requirements.index');
        Route::post('/requirement-masters', [MasterDataController::class, 'storeRequirement'])
            ->name('requirements.store');
        Route::put('/requirement-masters/{requirementMaster}', [MasterDataController::class, 'updateRequirement'])
            ->name('requirements.update');
        Route::delete('/requirement-masters/{requirementMaster}', [MasterDataController::class, 'destroyRequirement'])
            ->name('requirements.destroy');

        Route::get('/submissions', [VerificationController::class, 'index'])->name('submissions.index');
        Route::patch('/submissions/{submission}/verify', [VerificationController::class, 'verify'])
            ->name('submissions.verify');

        Route::get('/partnerships', [PartnershipController::class, 'index'])->name('partnerships.index');
        Route::patch('/partnerships/{partnership}/status', [PartnershipController::class, 'updateStatus'])
            ->name('partnerships.status');

        Route::apiResource('agendas', AgendaController::class);
    });

Route::middleware(['auth', '2fa.verified', 'role:pimpinan'])
    ->prefix('pimpinan')
    ->name('pimpinan.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'summary'])->name('dashboard');
        Route::get('/summary', [DashboardController::class, 'summary'])->name('summary');
        Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');
        Route::get('/activity-logs', [DashboardController::class, 'activityLogs'])->name('activity-logs');
    });
