<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Category;
use App\Models\MediaProfile;
use App\Models\MonthlyReport;
use App\Models\Partnership;
use App\Models\RequirementMaster;
use App\Models\Submission;
use App\Models\SubmissionDocument;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class PortalPageController extends Controller
{
    public function dashboard(Request $request): View
    {
        $data = $this->pageData($request);
        $portal = $data['portal'];
        $category = Category::query()
            ->where('slug', $portal['category_slug'])
            ->where('is_active', true)
            ->first();
        $submission = $category === null
            ? null
            : $data['submissions']->firstWhere('category_id', $category->id);
        $commonMasters = RequirementMaster::query()
            ->whereNull('category_id')
            ->where('is_active', true)
            ->get();
        $specificMasters = $category?->requirementMasters()
            ->where('is_active', true)
            ->get() ?? collect();
        $commonRequirements = $this->requirementsWithMasters(
            config('media_portals.common_requirements'),
            $commonMasters,
        );
        $specificRequirements = $this->requirementsWithMasters(
            $portal['requirements'],
            $specificMasters,
        );
        $documents = $submission?->documents->keyBy('requirement_master_id') ?? collect();

        $data['latestSubmission'] = $submission;
        $data['dashboardRequirements'] = array_map(
            function (array $requirement) use ($documents): array {
                $document = $requirement['requirement_master_id'] === null
                    ? null
                    : $documents->get($requirement['requirement_master_id']);
                $status = $this->dashboardRequirementStatus($requirement, $document);

                return [
                    ...$requirement,
                    'document' => $document,
                    'status_label' => $status['label'],
                    'status_class' => $status['class'],
                    'status_detail' => $status['detail'],
                ];
            },
            $specificRequirements,
        );

        $requiredRequirements = collect([...$commonRequirements, ...$specificRequirements])
            ->filter(fn (array $requirement): bool => ! $requirement['optional']);
        $data['dashboardRequiredDocumentCount'] = $requiredRequirements->count();
        $data['dashboardUploadedRequiredDocumentCount'] = $requiredRequirements
            ->filter(function (array $requirement) use ($documents): bool {
                $masterId = $requirement['requirement_master_id'];
                $document = $masterId === null ? null : $documents->get($masterId);

                return $document instanceof SubmissionDocument && $document->file_path !== null;
            })
            ->count();
        $data['dashboardValidDocumentCount'] = collect($data['dashboardRequirements'])
            ->filter(fn (array $requirement): bool => $requirement['status_label'] === 'Valid · Terkunci')
            ->count();

        $partnership = $submission?->partnership;
        $deadlineDate = $submission?->status === 'revisi'
            ? $submission->batas_revisi
            : ($partnership?->status_kerjasama === 'berjalan' ? $partnership->tgl_selesai : null);
        $data['dashboardDeadlineDate'] = $deadlineDate;
        $data['dashboardDeadlineDays'] = $deadlineDate === null
            ? null
            : today()->diffInDays($deadlineDate, false);
        $data['dashboardDeadlineLabel'] = $submission?->status === 'revisi'
            ? 'Batas revisi'
            : ($deadlineDate === null ? null : 'Masa kerja sama berakhir');
        $data['dashboardMonthlyReportCount'] = $partnership?->monthlyReports()
            ->where('bulan', now()->month)
            ->where('tahun', now()->year)
            ->count() ?? 0;

        return view('pendaftar.dashboard', $data);
    }

    public function companyProfile(Request $request): View
    {
        return view('pendaftar.company-profile', $this->pageData($request));
    }

    public function submissions(Request $request): View
    {
        $data = $this->pageData($request);
        $portal = $data['portal'];
        $category = Category::query()
            ->where('slug', $portal['category_slug'])
            ->where('is_active', true)
            ->first();
        $commonMasters = RequirementMaster::query()
            ->whereNull('category_id')
            ->where('is_active', true)
            ->get();
        $specificMasters = $category?->requirementMasters()
            ->where('is_active', true)
            ->get() ?? collect();
        $commonRequirements = $this->requirementsWithMasters(
            config('media_portals.common_requirements'),
            $commonMasters,
        );
        $specificRequirements = $this->requirementsWithMasters(
            $portal['requirements'],
            $specificMasters,
        );

        $data['submissionCategory'] = $category;
        $data['commonRequirements'] = $commonRequirements;
        $data['specificRequirements'] = $specificRequirements;
        $data['submissionWizardReady'] = $category !== null
            && collect([...$commonRequirements, ...$specificRequirements])
                ->every(fn (array $requirement): bool => $requirement['requirement_master_id'] !== null);
        $profile = $data['profile'];
        $currentYearSubmission = ($profile !== null && $category !== null)
            ? $data['submissions']
                ->where('category_id', $category->id)
                ->where('tahun_anggaran', now()->year)
                ->first()
            : null;
        $data['hasCurrentYearSubmission'] = $currentYearSubmission !== null;

        if ($currentYearSubmission !== null) {
            $data['latestSubmission'] = $currentYearSubmission;

            return view('pendaftar.confirmation', $data);
        }

        return view('pendaftar.submissions', $data);
    }

    public function confirmation(Request $request): View
    {
        return view('pendaftar.confirmation', $this->pageData($request));
    }

    public function repairs(Request $request): View
    {
        return view('pendaftar.repairs', $this->pageData($request));
    }

    public function agenda(Request $request): View
    {
        $data = $this->pageData($request);
        $profile = $data['profile'];

        $data['partnerships'] = $profile === null
            ? collect()
            : Partnership::query()
                ->with(['submission.category'])
                ->where('status_kerjasama', 'berjalan')
                ->whereHas('submission', fn ($query) => $query
                    ->where('media_profile_id', $profile->id)
                    ->where('status', 'diterima'))
                ->latest()
                ->get();
        $data['agendas'] = Agenda::query()
            ->where('tanggal_kegiatan', '>=', now()->startOfDay())
            ->orderBy('tanggal_kegiatan')
            ->limit(10)
            ->get();
        $data['reports'] = $profile === null
            ? collect()
            : MonthlyReport::query()
                ->with(['agenda', 'partnership.submission.category'])
                ->whereHas('partnership.submission', fn ($query) => $query->where('media_profile_id', $profile->id))
                ->latest()
                ->limit(20)
                ->get();

        return view('pendaftar.agenda', $data);
    }

    public function notifications(Request $request): View
    {
        $data = $this->pageData($request);
        $user = $data['user'];
        $unreadBeforeOpen = $data['activityCount'];
        $lastSeenId = (int) Cache::get($this->notificationsSeenKey($user), 0);
        $data['activities'] = $this->activitiesFor($user);
        $data['unreadBeforeOpen'] = $unreadBeforeOpen;
        $data['lastSeenId'] = $lastSeenId;
        $data['notificationPrefs'] = Cache::get($this->notificationPrefsKey($user), [
            'email' => true,
            'whatsapp' => true,
            'reminder_h2' => true,
        ]);

        $latestActivityId = $this->latestActivityIdFor($user);
        if ($latestActivityId > 0) {
            Cache::forever($this->notificationsSeenKey($user), $latestActivityId);
        }

        $data['activityCount'] = 0;

        return view('pendaftar.notifications', $data);
    }

    public function saveNotificationPreferences(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        Cache::forever($this->notificationPrefsKey($user), [
            'email' => $request->boolean('email'),
            'whatsapp' => $request->boolean('whatsapp'),
            'reminder_h2' => $request->boolean('reminder_h2'),
        ]);

        return back()->with('status', 'Preferensi notifikasi berhasil disimpan.');
    }

    public function faq(Request $request): View
    {
        $data = $this->pageData($request);
        $data['portalSummaries'] = config('media_portals.portals');

        return view('pendaftar.faq', $data);
    }

    public function account(Request $request): View
    {
        $data = $this->pageData($request);
        $user = $data['user'];

        $activeSessionRows = config('session.driver') === 'database'
            ? DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
            : collect();

        $data['activeSessionCount'] = max(1, $activeSessionRows->count());
        $data['currentSession'] = $activeSessionRows->firstWhere('id', $request->session()->getId())
            ?? $activeSessionRows->first();
        $data['activities'] = $this->activitiesFor($user);

        $totpHint = null;
        if (filled($user->google2fa_secret)) {
            $secret = (string) $user->google2fa_secret;
            $totpHint = 'SIPM-'.mb_strtoupper(substr($secret, 0, 4)).'-••••-'.mb_strtoupper(substr($secret, -4));
        }
        $data['totpHint'] = $totpHint;

        return view('pendaftar.account', $data);
    }

    public function resetOwnTwoFactor(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user->google2fa_secret = null;
        $user->google2fa_enabled = false;
        $user->save();
        $request->session()->forget('2fa_verified');

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->log('profile.2fa_reset');

        return redirect()->route('2fa.setup')->with('status', '2FA direset. Silakan pindai QR baru.');
    }

    public function updateAccount(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user->name = $validated['name'];
            $user->email = mb_strtolower(trim($validated['email']));

            if (filled($validated['password'] ?? null)) {
                $user->password = $validated['password'];
            }

            $user->save();

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'email_changed' => $user->wasChanged('email'),
                    'password_changed' => filled($validated['password'] ?? null),
                ])
                ->log('profile.updated');
        });

        return back()->with('status', 'Perubahan profil akun berhasil disimpan.');
    }

    /**
     * @return array{
     *     user: User,
     *     profile: ?MediaProfile,
     *     submissions: Collection<int, Submission>,
     *     latestSubmission: ?Submission,
     *     activityCount: int,
     *     portalSlug: string,
     *     portal: array<string, mixed>
     * }
     */
    private function pageData(Request $request): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $profile = $user->mediaProfile()->first();
        $submissions = $profile === null
            ? collect()
            : $profile->submissions()
                ->with(['category', 'documents.requirementMaster', 'partnership'])
                ->latest()
                ->get();
        $portals = config('media_portals.portals');
        $selectedPortalSlug = $request->session()->get('selected_media_portal');

        if (! is_string($selectedPortalSlug) || ! isset($portals[$selectedPortalSlug])) {
            $submissionCategorySlug = $submissions->first()?->category?->slug;
            $selectedPortalSlug = collect($portals)->search(
                fn (array $portal): bool => $portal['category_slug'] === $submissionCategorySlug,
            );

            if (! is_string($selectedPortalSlug)) {
                $selectedPortalSlug = 'online-siber';
            }
        }

        return [
            'user' => $user,
            'profile' => $profile,
            'submissions' => $submissions,
            'latestSubmission' => $submissions->first(),
            'activityCount' => $this->activityCountFor($user),
            'portalSlug' => $selectedPortalSlug,
            'portal' => $portals[$selectedPortalSlug],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $configuredRequirements
     * @param  Collection<int, RequirementMaster>  $masters
     * @return list<array<string, mixed>>
     */
    private function requirementsWithMasters(array $configuredRequirements, Collection $masters): array
    {
        $requirements = [];
        $matchedMasterIds = [];

        foreach ($configuredRequirements as $configuredRequirement) {
            $master = $masters->firstWhere('nama_dokumen', $configuredRequirement['title']);

            if ($master !== null) {
                $matchedMasterIds[] = $master->id;
            }

            $requirements[] = [
                ...$configuredRequirement,
                'requirement_master_id' => $master?->id,
                'optional' => $master === null
                    ? ($configuredRequirement['optional'] ?? false)
                    : ! $master->is_wajib,
                'can_be_not_applicable' => $master?->bisa_tidak_berlaku ?? false,
            ];
        }

        foreach ($masters as $master) {
            if (in_array($master->id, $matchedMasterIds, true)) {
                continue;
            }

            $requirements[] = [
                'code' => '',
                'title' => $master->nama_dokumen,
                'description' => 'Persyaratan dokumen tambahan.',
                'requirement_master_id' => $master->id,
                'optional' => ! $master->is_wajib,
                'can_be_not_applicable' => $master->bisa_tidak_berlaku,
            ];
        }

        return $requirements;
    }

    /**
     * @param  array<string, mixed>  $requirement
     * @return array{label: string, class: string, detail: string}
     */
    private function dashboardRequirementStatus(
        array $requirement,
        ?SubmissionDocument $document,
    ): array {
        if ($requirement['requirement_master_id'] === null) {
            return [
                'label' => 'Belum dikonfigurasi',
                'class' => 'member-status-neutral',
                'detail' => 'Persyaratan belum terhubung ke master dokumen.',
            ];
        }

        if ($document === null) {
            return [
                'label' => 'Belum diunggah',
                'class' => 'member-status-warning',
                'detail' => $requirement['description'],
            ];
        }

        if ($document->status_dokumen === 'valid') {
            return [
                'label' => 'Valid · Terkunci',
                'class' => 'member-status-success',
                'detail' => $document->alasan_tidak_berlaku !== null
                    ? 'Alasan tidak berlaku telah diverifikasi.'
                    : 'Berkas telah diverifikasi.',
            ];
        }

        if ($document->status_dokumen === 'revisi') {
            return [
                'label' => 'Perlu diperbaiki',
                'class' => 'member-status-warning',
                'detail' => $document->catatan_verifikator ?? 'Silakan tinjau catatan verifikator.',
            ];
        }

        if ($document->alasan_tidak_berlaku !== null) {
            return [
                'label' => 'Tidak Berlaku · Menunggu verifikasi',
                'class' => 'member-status-neutral',
                'detail' => 'Alasan: '.$document->alasan_tidak_berlaku,
            ];
        }

        if ($document->file_path !== null) {
            return [
                'label' => 'Menunggu verifikasi',
                'class' => 'member-status-neutral',
                'detail' => 'Berkas tersimpan dan menunggu pemeriksaan.',
            ];
        }

        return [
            'label' => 'Belum diunggah',
            'class' => 'member-status-warning',
            'detail' => $requirement['description'],
        ];
    }

    /**
     * @return Collection<int, Activity>
     */
    private function activitiesFor(User $user): Collection
    {
        return Activity::query()
            ->where('causer_type', $user::class)
            ->where('causer_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();
    }

    private function activityCountFor(User $user): int
    {
        $lastSeenId = (int) Cache::get($this->notificationsSeenKey($user), 0);

        return Activity::query()
            ->where('causer_type', $user::class)
            ->where('causer_id', $user->id)
            ->when($lastSeenId > 0, fn ($query) => $query->where('id', '>', $lastSeenId))
            ->count();
    }

    private function latestActivityIdFor(User $user): int
    {
        return (int) Activity::query()
            ->where('causer_type', $user::class)
            ->where('causer_id', $user->id)
            ->max('id');
    }

    private function notificationsSeenKey(User $user): string
    {
        return "pendaftar:{$user->id}:notifications_last_seen_id";
    }

    private function notificationPrefsKey(User $user): string
    {
        return "pendaftar:{$user->id}:notification_prefs";
    }
}
