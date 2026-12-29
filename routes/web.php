<?php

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
        Route::get('/bantuan', [PortalPageController::class, 'faq'])->name('faq.page');
        Route::get('/akun', [PortalPageController::class, 'account'])->name('account.page');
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
        Route::get('/dashboard', fn () => response()->json(['dashboard' => 'admin']))
            ->name('dashboard');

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
