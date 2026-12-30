<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Category;
use App\Models\MonthlyReport;
use App\Models\Partnership;
use App\Models\RequirementMaster;
use App\Models\Submission;
use App\Models\SubmissionDocument;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPageController extends Controller
{
    public function dashboard(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['dashboard' => 'admin']);
        }

        $data = $this->sharedData($request);
        $selectedYear = $data['selectedYear'];

        $categories = Category::query()->orderBy('id')->get();
        $submissionsQuery = Submission::query()->where('tahun_anggaran', $selectedYear);
        $totalSubmissions = (clone $submissionsQuery)->count();
        $weeklyCount = (clone $submissionsQuery)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $pendingQueueCount = (clone $submissionsQuery)
            ->whereIn('status', ['menunggu', 'draf'])
            ->count();
        $revisedResubmittedCount = (clone $submissionsQuery)
            ->where('status', 'menunggu')
            ->where('jumlah_revisi', '>', 0)
            ->count();

        $inRevisionCount = (clone $submissionsQuery)
            ->where('status', 'revisi')
            ->count();
        $nearDeadlineCount = (clone $submissionsQuery)
            ->where('status', 'revisi')
            ->whereNotNull('batas_revisi')
            ->where('batas_revisi', '<=', now()->addDays(3)->toDateString())
            ->count();

        $readyForLeaderCount = (clone $submissionsQuery)
            ->where('status', 'menunggu')
            ->whereNotNull('rekomendasi_verifikator')
            ->where('rekomendasi_verifikator', '!=', '')
            ->count();

        $distribution = $categories->map(function (Category $category) use ($selectedYear, $totalSubmissions): array {
            $categorySubmissions = Submission::query()
                ->where('category_id', $category->id)
                ->where('tahun_anggaran', $selectedYear);

            $count = (clone $categorySubmissions)->count();
            $validCount = (clone $categorySubmissions)
                ->whereIn('status', ['diterima'])
                ->count();
            $revisiCount = (clone $categorySubmissions)
                ->where('status', 'revisi')
                ->count();
            $activePartnerCount = Partnership::query()
                ->where('status_kerjasama', 'berjalan')
                ->whereHas('submission', fn ($q) => $q
                    ->where('category_id', $category->id)
                    ->where('tahun_anggaran', $selectedYear))
                ->count();

            $meta = $this->categoryMeta($category->slug, $category->name);

            return [
                'id' => $category->id,
                'name' => $category->name,
                'short_name' => $meta['short'],
                'color_key' => $meta['key'],
                'slug' => $category->slug,
                'count' => $count,
                'percent' => $totalSubmissions > 0 ? (int) round(($count / $totalSubmissions) * 100) : 0,
                'valid_count' => $validCount,
                'revisi_count' => $revisiCount,
                'active_partners' => $activePartnerCount,
            ];
        });

        $prioritySubmissions = Submission::query()
            ->with(['mediaProfile', 'category', 'partnership'])
            ->where('tahun_anggaran', $selectedYear)
            ->orderByRaw("CASE status WHEN 'revisi' THEN 1 WHEN 'menunggu' THEN 2 WHEN 'diterima' THEN 3 WHEN 'draf' THEN 4 ELSE 5 END")
            ->orderByRaw('CASE WHEN batas_revisi IS NULL THEN 1 ELSE 0 END')
            ->orderBy('batas_revisi')
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(function (Submission $submission): array {
                $badge = $this->priorityBadge($submission);
                $meta = $this->categoryMeta($submission->category?->slug ?? '', $submission->category?->name ?? 'Media');

                $detailParts = [$submission->nomor_registrasi, $meta['short']];
                if ($submission->jumlah_revisi > 0) {
                    $detailParts[] = 'Rev. #'.$submission->jumlah_revisi;
                } elseif ($submission->submitted_at !== null) {
                    $detailParts[] = $submission->submitted_at->format('d M');
                }

                return [
                    'id' => $submission->id,
                    'company' => $submission->mediaProfile?->nama_perusahaan ?? 'Media Partner',
                    'meta_line' => implode(' · ', $detailParts),
                    'badge_label' => $badge['label'],
                    'badge_class' => $badge['class'],
                    'url' => $submission->partnership?->status_kerjasama === 'pending'
                        ? route('admin.mou', ['partnership' => $submission->partnership->id])
                        : route('admin.review', ['submission' => $submission->id]),
                ];
            });

        return view('admin.dashboard', [
            ...$data,
            'totalSubmissions' => $totalSubmissions,
            'weeklyCount' => $weeklyCount,
            'pendingQueueCount' => $pendingQueueCount,
            'revisedResubmittedCount' => $revisedResubmittedCount,
            'inRevisionCount' => $inRevisionCount,
            'nearDeadlineCount' => $nearDeadlineCount,
            'readyForLeaderCount' => $readyForLeaderCount,
            'distribution' => $distribution,
            'prioritySubmissions' => $prioritySubmissions,
        ]);
    }

    public function queue(Request $request): View
    {
        $data = $this->sharedData($request);
        $selectedYear = $data['selectedYear'];
        $search = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $categories = Category::query()->orderBy('id')->get();
        $tabCounts = $categories->map(function (Category $category) use ($selectedYear): array {
            $meta = $this->categoryMeta($category->slug, $category->name);

            return [
                'slug' => $category->slug,
                'label' => $meta['short'],
                'count' => Submission::query()
                    ->where('tahun_anggaran', $selectedYear)
                    ->where('category_id', $category->id)
                    ->count(),
            ];
        });

        $baseQuery = $this->filteredSubmissionsQuery($selectedYear, $search, $categorySlug, $statusFilter);
        $submissions = $baseQuery->paginate(12)->withQueryString();

        $allCount = Submission::query()->where('tahun_anggaran', $selectedYear)->count();
        $revisedCount = Submission::query()
            ->where('tahun_anggaran', $selectedYear)
            ->where('status', 'menunggu')
            ->where('jumlah_revisi', '>', 0)
            ->count();
        $pendingMouCount = Partnership::query()
            ->where('status_kerjasama', 'pending')
            ->whereHas('submission', fn ($q) => $q->where('tahun_anggaran', $selectedYear))
            ->count();

        $availableYears = Submission::query()
            ->select('tahun_anggaran')
            ->distinct()
            ->orderByDesc('tahun_anggaran')
            ->pluck('tahun_anggaran')
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('admin.queue', [
            ...$data,
            'categories' => $categories,
            'tabCounts' => $tabCounts,
            'submissions' => $submissions,
            'allCount' => $allCount,
            'revisedCount' => $revisedCount,
            'pendingMouCount' => $pendingMouCount,
            'availableYears' => $availableYears,
            'search' => $search,
            'categorySlug' => $categorySlug,
            'statusFilter' => $statusFilter,
            'categoryMetaResolver' => fn (?Category $c): array => $this->categoryMeta($c?->slug ?? '', $c?->name ?? 'Media'),
            'statusBadgeResolver' => fn (Submission $s): array => $this->queueStatusBadge($s),
        ]);
    }

    public function exportQueue(Request $request): StreamedResponse
    {
        $selectedYear = (int) $request->query('year', now()->year);
        $search = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $rows = $this->filteredSubmissionsQuery($selectedYear, $search, $categorySlug, $statusFilter)->get();
        $filename = 'rekap-pengajuan-sip-media-'.$selectedYear.'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['No Registrasi', 'Perusahaan', 'Nama Media', 'Kategori', 'Tanggal Ajuan', 'Jumlah Revisi', 'Status', 'Status Kerjasama']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->nomor_registrasi,
                    $row->mediaProfile?->nama_perusahaan ?? '-',
                    $row->mediaProfile?->nama_media ?? '-',
                    $row->category?->name ?? '-',
                    $row->submitted_at?->format('Y-m-d') ?? '-',
                    $row->jumlah_revisi,
                    $row->status,
                    $row->partnership?->status_kerjasama ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function review(Request $request, ?Submission $submission = null): View
    {
        $data = $this->sharedData($request);
        $allSubmissions = Submission::query()
            ->with(['mediaProfile', 'category'])
            ->latest('updated_at')
            ->limit(30)
            ->get();

        if ($submission === null) {
            $submission = Submission::query()
                ->with(['mediaProfile', 'category', 'documents.requirementMaster', 'partnership'])
                ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'revisi' THEN 2 WHEN 'diterima' THEN 3 ELSE 4 END")
                ->latest('updated_at')
                ->first();
        } else {
            $submission->load(['mediaProfile', 'category', 'documents.requirementMaster', 'partnership']);
        }

        $selectedDocument = null;
        $timeline = collect();
        $validCount = 0;
        $recheckCount = 0;

        if ($submission !== null) {
            $docId = $request->query('doc');
            $selectedDocument = is_numeric($docId)
                ? $submission->documents->firstWhere('id', (int) $docId)
                : ($submission->documents->firstWhere('is_revised', true)
                    ?? $submission->documents->firstWhere('status_dokumen', 'revisi')
                    ?? $submission->documents->first());

            $validCount = $submission->documents->where('status_dokumen', 'valid')->count();
            $recheckCount = $submission->documents->whereIn('status_dokumen', ['revisi', 'menunggu'])->count();

            $timeline = Activity::query()
                ->with('causer')
                ->where('subject_type', Submission::class)
                ->where('subject_id', $submission->id)
                ->latest()
                ->limit(15)
                ->get();
        }

        return view('admin.review', [
            ...$data,
            'allSubmissions' => $allSubmissions,
            'submission' => $submission,
            'selectedDocument' => $selectedDocument,
            'validCount' => $validCount,
            'recheckCount' => $recheckCount,
            'timeline' => $timeline,
            'activeRightTab' => $request->query('panel', 'preview') === 'timeline' ? 'timeline' : 'preview',
            'categoryMetaResolver' => fn (?Category $c): array => $this->categoryMeta($c?->slug ?? '', $c?->name ?? 'Media'),
        ]);
    }

    public function updateDocument(
        Request $request,
        Submission $submission,
        SubmissionDocument $document,
    ): RedirectResponse {
        abort_unless($document->submission_id === $submission->id, 404);

        $validated = $request->validate([
            'status_dokumen' => ['required', 'in:menunggu,valid,revisi'],
            'catatan_verifikator' => ['nullable', 'string', 'max:2000'],
            'batas_revisi' => ['nullable', 'date'],
        ]);

        if ($validated['status_dokumen'] === 'revisi' && blank($validated['catatan_verifikator'] ?? null)) {
            return back()->withErrors([
                'catatan_verifikator' => 'Catatan verifikator wajib diisi jika dokumen perlu perbaikan.',
            ])->withInput();
        }

        DB::transaction(function () use ($request, $submission, $document, $validated): void {
            $document->status_dokumen = $validated['status_dokumen'];
            $document->catatan_verifikator = $validated['catatan_verifikator'] ?? null;
            $document->verified_by = $request->user()->getAuthIdentifier();
            if ($validated['status_dokumen'] === 'valid') {
                $document->is_revised = false;
            }
            $document->save();

            if (! empty($validated['batas_revisi'])) {
                $submission->batas_revisi = $validated['batas_revisi'];
                $submission->save();
            }

            activity()
                ->causedBy($request->user())
                ->performedOn($submission)
                ->withProperties([
                    'document_id' => $document->id,
                    'status_dokumen' => $document->status_dokumen,
                ])
                ->log('submission_document.checked');
        });

        $orderedDocs = $submission->documents()
            ->with('requirementMaster')
            ->get()
            ->sortBy(fn (SubmissionDocument $doc): string => (
                (($doc->requirementMaster?->tipe ?? 'umum') === 'umum' || $doc->requirementMaster?->category_id === null)
                    ? '0-'
                    : '1-'
            ).str_pad((string) $doc->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $currentIndex = $orderedDocs->search(fn (SubmissionDocument $doc): bool => $doc->id === $document->id);
        $nextDoc = ($currentIndex !== false) ? $orderedDocs->get($currentIndex + 1) : null;

        $targetDocId = $nextDoc?->id ?? $document->id;
        $statusMessage = $nextDoc !== null
            ? 'Status dokumen berhasil disimpan. Berlanjut ke dokumen berikutnya.'
            : 'Status dokumen berhasil disimpan. Ini adalah dokumen terakhir pada daftar.';

        return redirect()
            ->route('admin.review', ['submission' => $submission->id, 'doc' => $targetDocId])
            ->with('status', $statusMessage);
    }

    public function submitRecommendation(Request $request, Submission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:revisi,recommend'],
            'rekomendasi_verifikator' => ['nullable', 'string', 'max:3000'],
            'batas_revisi' => ['nullable', 'date'],
        ]);

        if (blank($validated['rekomendasi_verifikator'] ?? null)) {
            return back()->withErrors([
                'rekomendasi_verifikator' => 'Isi catatan teknis / rekomendasi sebelum mengirim.',
            ])->withInput();
        }

        DB::transaction(function () use ($request, $submission, $validated): void {
            $submission->rekomendasi_verifikator = $validated['rekomendasi_verifikator'];
            $submission->verified_at = now();

            if ($validated['action'] === 'revisi') {
                $submission->status = 'revisi';
                $submission->jumlah_revisi = (int) $submission->jumlah_revisi + 1;
                if (! empty($validated['batas_revisi'])) {
                    $submission->batas_revisi = $validated['batas_revisi'];
                } elseif ($submission->batas_revisi === null) {
                    $submission->batas_revisi = now()->addDays(7);
                }
            } else {
                $submission->status = 'menunggu';
            }

            $submission->save();

            activity()
                ->causedBy($request->user())
                ->performedOn($submission)
                ->withProperties([
                    'action' => $validated['action'],
                    'status' => $submission->status,
                    'rekomendasi_verifikator' => $submission->rekomendasi_verifikator,
                ])
                ->log($validated['action'] === 'revisi' ? 'submission.returned_for_revision' : 'submission.recommended_to_leader');
        });

        $message = $validated['action'] === 'revisi'
            ? 'Pengajuan dikembalikan kepada pendaftar untuk perbaikan.'
            : 'Rekomendasi teknis berhasil dikirim ke Pimpinan untuk keputusan akhir.';

        return redirect()
            ->route('admin.review', ['submission' => $submission->id])
            ->with('status', $message);
    }

    public function previewDocumentFile(Submission $submission, SubmissionDocument $document): BinaryFileResponse
    {
        abort_unless($document->submission_id === $submission->id, 404);
        abort_if(empty($document->file_path), 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($document->file_path)) {
                return response()->file(Storage::disk($disk)->path($document->file_path));
            }
        }

        abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan.');
    }

    public function mou(Request $request, ?Partnership $partnership = null): View
    {
        $data = $this->sharedData($request);
        $categories = Category::query()->orderBy('id')->get();
        $requirements = RequirementMaster::query()
            ->with('category')
            ->orderByDesc('versi')
            ->orderBy('nama_dokumen')
            ->get();

        $pendingPartnerships = Partnership::query()
            ->with(['submission.mediaProfile', 'submission.category'])
            ->where('status_kerjasama', 'pending')
            ->latest()
            ->get();

        $activePartnerships = Partnership::query()
            ->with(['submission.mediaProfile', 'submission.category'])
            ->where('status_kerjasama', 'berjalan')
            ->latest()
            ->get();

        if ($partnership === null) {
            $partnership = $pendingPartnerships->first() ?? $activePartnerships->first();
        } else {
            $partnership->load(['submission.mediaProfile', 'submission.category']);
        }

        return view('admin.mou', [
            ...$data,
            'categories' => $categories,
            'requirements' => $requirements,
            'pendingPartnerships' => $pendingPartnerships,
            'activePartnerships' => $activePartnerships,
            'selectedPartnership' => $partnership,
            'categoryMetaResolver' => fn (?Category $c): array => $this->categoryMeta($c?->slug ?? '', $c?->name ?? 'Media'),
        ]);
    }

    public function activateMou(Request $request, Partnership $partnership): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_mou' => ['required', 'string', 'max:255'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'file_mou' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $partnership, $validated): void {
            $partnership->nomor_mou = $validated['nomor_mou'];
            $partnership->tgl_mulai = $validated['tgl_mulai'];
            $partnership->tgl_selesai = $validated['tgl_selesai'];
            $partnership->status_kerjasama = 'berjalan';

            if ($request->hasFile('file_mou')) {
                $partnership->file_mou = $request->file('file_mou')->store('mou', 'local');
            }

            $partnership->save();

            activity()
                ->causedBy($request->user())
                ->performedOn($partnership)
                ->withProperties([
                    'nomor_mou' => $partnership->nomor_mou,
                    'status_kerjasama' => 'berjalan',
                ])
                ->log('partnership.mou_activated');
        });

        return redirect()
            ->route('admin.mou', ['partnership' => $partnership->id])
            ->with('status', 'MOU berhasil disimpan dan status mitra diaktifkan (Berjalan).');
    }

    public function storeCategoryWeb(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')],
            'target_berita_bulanan' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = filled($validated['slug'] ?? null)
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'target_berita_bulanan' => $validated['target_berita_bulanan'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        activity()->causedBy($request->user())->performedOn($category)->log('category.created');

        return back()->with('status', 'Kategori media baru berhasil ditambahkan.');
    }

    public function storeRequirementWeb(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'tipe' => ['required', 'in:umum,khusus'],
            'versi' => ['nullable', 'integer', 'min:1'],
            'is_wajib' => ['nullable', 'boolean'],
            'bisa_tidak_berlaku' => ['nullable', 'boolean'],
        ]);

        $requirement = RequirementMaster::create([
            'nama_dokumen' => $validated['nama_dokumen'],
            'category_id' => $validated['category_id'] ?? null,
            'tipe' => $validated['tipe'],
            'versi' => (int) ($validated['versi'] ?? 1),
            'is_wajib' => (bool) ($validated['is_wajib'] ?? true),
            'bisa_tidak_berlaku' => (bool) ($validated['bisa_tidak_berlaku'] ?? false),
            'is_active' => true,
        ]);

        activity()->causedBy($request->user())->performedOn($requirement)->log('requirement_master.created');

        return back()->with('status', 'Master persyaratan baru berhasil ditambahkan.');
    }

    public function agendasPage(Request $request): View
    {
        $data = $this->sharedData($request);
        $categories = Category::query()->orderBy('id')->get();
        $agendas = Agenda::query()->orderByDesc('tanggal_kegiatan')->limit(10)->get();

        $month = (int) $request->query('month', now()->month);
        $year = $data['selectedYear'];

        $reportsQuery = MonthlyReport::query()
            ->with(['partnership.submission.mediaProfile', 'partnership.submission.category', 'agenda'])
            ->latest();

        $reports = (clone $reportsQuery)->paginate(15)->withQueryString();
        $totalReports = (clone $reportsQuery)->count();
        $verifiedReports = (clone $reportsQuery)->where('status', 'valid')->count();
        $progressPercent = $totalReports > 0 ? (int) round(($verifiedReports / $totalReports) * 100) : 0;

        $monthLabel = \Carbon\Carbon::create($year, max(1, min(12, $month)), 1)->locale('id')->translatedFormat('F Y');

        return view('admin.agendas', [
            ...$data,
            'categories' => $categories,
            'agendas' => $agendas,
            'reports' => $reports,
            'totalReports' => $totalReports,
            'verifiedReports' => $verifiedReports,
            'progressPercent' => $progressPercent,
            'monthLabel' => $monthLabel,
            'categoryMetaResolver' => fn (?Category $c): array => $this->categoryMeta($c?->slug ?? '', $c?->name ?? 'Media'),
        ]);
    }

    public function storeAgendaWeb(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'tanggal_kegiatan' => ['required', 'date'],
            'lokasi' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'status_agenda' => ['nullable', 'string', 'max:100'],
            'target_categories' => ['nullable', 'array'],
            'target_categories.*' => ['string', 'max:100'],
        ]);

        $descriptionParts = [];
        if (filled($validated['deskripsi'] ?? null)) {
            $descriptionParts[] = trim((string) $validated['deskripsi']);
        }
        if (! empty($validated['target_categories'])) {
            $descriptionParts[] = 'Target Kategori: '.implode(', ', $validated['target_categories']);
        }
        if (filled($validated['status_agenda'] ?? null)) {
            $descriptionParts[] = 'Status: '.$validated['status_agenda'];
        }

        $agenda = Agenda::create([
            'judul' => $validated['judul'],
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'],
            'lokasi' => $validated['lokasi'],
            'deskripsi' => implode("\n\n", $descriptionParts) ?: null,
            'created_by' => $request->user()->getAuthIdentifier(),
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($agenda)
            ->log('agenda.published');

        return back()->with('status', 'Agenda Pemkot berhasil dipublikasikan dan siap dilihat mitra aktif.');
    }

    public function verifyMonthlyReport(Request $request, MonthlyReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,valid,ditolak'],
            'catatan_evaluasi' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $report, $validated): void {
            $report->status = $validated['status'];
            if (array_key_exists('catatan_evaluasi', $validated)) {
                $report->catatan_evaluasi = $validated['catatan_evaluasi'];
            }
            $report->verified_by = $request->user()->getAuthIdentifier();
            $report->save();

            activity()
                ->causedBy($request->user())
                ->performedOn($report)
                ->withProperties(['status' => $report->status])
                ->log('monthly_report.verified');
        });

        $label = match ($validated['status']) {
            'valid' => 'Bukti tayang disahkan (Valid).',
            'ditolak' => 'Bukti tayang ditolak dan ditandai untuk dikirim ulang.',
            default => 'Status bukti tayang diperbarui ke Menunggu.',
        };

        return back()->with('status', $label);
    }

    public function reportsPage(Request $request): View
    {
        $data = $this->sharedData($request);
        $year = $data['selectedYear'];
        $month = (int) $request->query('month', now()->month);
        $categorySlug = trim((string) $request->query('category', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $categories = Category::query()->orderBy('id')->get();
        $monthLabel = \Carbon\Carbon::create($year, max(1, min(12, $month)), 1)->locale('id')->translatedFormat('F Y');

        $totalSubmissions = Submission::query()->where('tahun_anggaran', $year)->count();
        $acceptedCount = Submission::query()->where('tahun_anggaran', $year)->where('status', 'diterima')->count();

        $previewRows = $categories->map(function (Category $category) use ($year, $month): array {
            $subs = Submission::query()
                ->where('category_id', $category->id)
                ->where('tahun_anggaran', $year);

            $daftar = (clone $subs)->count();
            $memenuhi = (clone $subs)->where('status', 'diterima')->count();
            $revisi = (clone $subs)->where('status', 'revisi')->count();
            $mouAktif = Partnership::query()
                ->where('status_kerjasama', 'berjalan')
                ->whereHas('submission', fn ($q) => $q
                    ->where('category_id', $category->id)
                    ->where('tahun_anggaran', $year))
                ->count();

            $targetTotal = $mouAktif * max(1, (int) $category->target_berita_bulanan);
            $actualReports = MonthlyReport::query()
                ->where('tahun', $year)
                ->where('bulan', $month)
                ->where('status', 'valid')
                ->whereHas('partnership.submission', fn ($q) => $q->where('category_id', $category->id))
                ->count();
            $compliance = $targetTotal > 0 ? min(100, (int) round(($actualReports / $targetTotal) * 100)) : 0;
            $meta = $this->categoryMeta($category->slug, $category->name);

            return [
                'name' => $category->name,
                'short' => $meta['short'],
                'key' => $meta['key'],
                'daftar' => $daftar,
                'memenuhi' => $memenuhi,
                'revisi' => $revisi,
                'mou_aktif' => $mouAktif,
                'actual_reports' => $actualReports,
                'target_reports' => $targetTotal,
                'compliance' => $compliance,
            ];
        });

        $totals = [
            'daftar' => $previewRows->sum('daftar'),
            'memenuhi' => $previewRows->sum('memenuhi'),
            'revisi' => $previewRows->sum('revisi'),
            'mou_aktif' => $previewRows->sum('mou_aktif'),
            'actual_reports' => $previewRows->sum('actual_reports'),
            'target_reports' => $previewRows->sum('target_reports'),
        ];
        $totals['compliance'] = $totals['target_reports'] > 0
            ? min(100, (int) round(($totals['actual_reports'] / $totals['target_reports']) * 100))
            : 0;

        $exportLogs = Activity::query()
            ->with('causer')
            ->where('description', 'like', 'report.exported.%')
            ->latest()
            ->limit(6)
            ->get();

        $availableYears = Submission::query()
            ->select('tahun_anggaran')
            ->distinct()
            ->pluck('tahun_anggaran')
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('admin.reports', [
            ...$data,
            'categories' => $categories,
            'month' => $month,
            'monthLabel' => $monthLabel,
            'categorySlug' => $categorySlug,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'availableYears' => $availableYears,
            'totalSubmissions' => $totalSubmissions,
            'acceptedCount' => $acceptedCount,
            'previewRows' => $previewRows,
            'totals' => $totals,
            'exportLogs' => $exportLogs,
        ]);
    }

    public function exportReport(Request $request, string $type): StreamedResponse
    {
        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);
        $filename = match ($type) {
            'terverifikasi' => "Media_Terverifikasi_TA{$year}.csv",
            'bukti_tayang' => "Bukti_Tayang_{$year}_{$month}.csv",
            'mou' => "Daftar_Mitra_MOU_{$year}.csv",
            default => "Rekap_Verifikasi_TA{$year}.csv",
        };

        activity()
            ->causedBy($request->user())
            ->withProperties([
                'filename' => $filename,
                'format' => 'XLSX/CSV',
                'year' => $year,
                'month' => $month,
            ])
            ->log('report.exported.'.$type);

        return response()->streamDownload(function () use ($type, $year, $month): void {
            $out = fopen('php://output', 'wb');

            if ($type === 'bukti_tayang') {
                fputcsv($out, ['Perusahaan', 'Media', 'Kategori', 'Periode', 'Judul Berita', 'Link', 'Status']);
                $rows = MonthlyReport::query()
                    ->with(['partnership.submission.mediaProfile', 'partnership.submission.category'])
                    ->where('tahun', $year)
                    ->where('bulan', $month)
                    ->get();
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->partnership?->submission?->mediaProfile?->nama_perusahaan ?? '-',
                        $row->partnership?->submission?->mediaProfile?->nama_media ?? '-',
                        $row->partnership?->submission?->category?->name ?? '-',
                        "{$row->bulan}/{$row->tahun}",
                        $row->judul_berita ?? '-',
                        $row->link_berita ?? '-',
                        $row->status ?? '-',
                    ]);
                }
            } elseif ($type === 'mou') {
                fputcsv($out, ['No MOU', 'Perusahaan', 'Media', 'Kategori', 'Mulai', 'Selesai', 'Status']);
                $rows = Partnership::query()
                    ->with(['submission.mediaProfile', 'submission.category'])
                    ->get();
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->nomor_mou ?? '-',
                        $row->submission?->mediaProfile?->nama_perusahaan ?? '-',
                        $row->submission?->mediaProfile?->nama_media ?? '-',
                        $row->submission?->category?->name ?? '-',
                        $row->tgl_mulai?->format('Y-m-d') ?? '-',
                        $row->tgl_selesai?->format('Y-m-d') ?? '-',
                        $row->status_kerjasama,
                    ]);
                }
            } else {
                fputcsv($out, ['No Registrasi', 'Perusahaan', 'Media', 'Kategori', 'Status', 'Tgl Ajuan', 'Rekomendasi']);
                $rows = Submission::query()
                    ->with(['mediaProfile', 'category'])
                    ->where('tahun_anggaran', $year)
                    ->when($type === 'terverifikasi', fn ($q) => $q->where('status', 'diterima'))
                    ->get();
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->nomor_registrasi,
                        $row->mediaProfile?->nama_perusahaan ?? '-',
                        $row->mediaProfile?->nama_media ?? '-',
                        $row->category?->name ?? '-',
                        $row->status,
                        $row->submitted_at?->format('Y-m-d') ?? '-',
                        $row->rekomendasi_verifikator ?? '-',
                    ]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function masterDataPage(Request $request): View
    {
        $data = $this->sharedData($request);
        $categories = Category::query()->orderBy('id')->get();
        $selectedCategorySlug = trim((string) $request->query('category', ''));
        $selectedCategory = $selectedCategorySlug !== ''
            ? $categories->firstWhere('slug', $selectedCategorySlug)
            : $categories->first();

        $categoryCards = $categories->map(function (Category $cat): array {
            $meta = $this->categoryMeta($cat->slug, $cat->name);
            $reqCount = RequirementMaster::query()
                ->where(fn ($q) => $q->where('category_id', $cat->id)->orWhereNull('category_id'))
                ->count();

            return [
                'model' => $cat,
                'meta' => $meta,
                'req_count' => $reqCount,
            ];
        });

        $requirements = RequirementMaster::query()
            ->with('category')
            ->when($selectedCategory !== null, fn ($q) => $q
                ->where(fn ($sub) => $sub
                    ->whereNull('category_id')
                    ->orWhere('category_id', $selectedCategory->id)))
            ->orderByRaw("CASE tipe WHEN 'umum' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $editingReqId = $request->query('req');
        $editingRequirement = is_numeric($editingReqId)
            ? $requirements->firstWhere('id', (int) $editingReqId)
            : $requirements->first();

        return view('admin.master-data', [
            ...$data,
            'categories' => $categories,
            'categoryCards' => $categoryCards,
            'selectedCategory' => $selectedCategory,
            'requirements' => $requirements,
            'editingRequirement' => $editingRequirement,
            'categoryMetaResolver' => fn (?Category $c): array => $this->categoryMeta($c?->slug ?? '', $c?->name ?? 'Umum'),
        ]);
    }

    public function updateRequirementWeb(
        Request $request,
        RequirementMaster $requirementMaster,
    ): RedirectResponse {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'tipe' => ['required', 'in:umum,khusus'],
            'is_wajib' => ['nullable', 'boolean'],
            'bisa_tidak_berlaku' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $requirementMaster->only(['category_id', 'nama_dokumen', 'tipe', 'is_wajib', 'bisa_tidak_berlaku', 'is_active', 'versi']);

        DB::transaction(function () use ($request, $requirementMaster, $validated, $oldValues): void {
            $requirementMaster->category_id = $validated['tipe'] === 'umum' ? null : ($validated['category_id'] ?? null);
            $requirementMaster->nama_dokumen = $validated['nama_dokumen'];
            $requirementMaster->tipe = $validated['tipe'];
            $requirementMaster->is_wajib = $request->boolean('is_wajib');
            $requirementMaster->bisa_tidak_berlaku = $request->boolean('bisa_tidak_berlaku');
            $requirementMaster->is_active = $request->boolean('is_active');
            $requirementMaster->versi = (int) ($requirementMaster->versi ?? 1) + 1;
            $requirementMaster->save();

            activity()
                ->causedBy($request->user())
                ->performedOn($requirementMaster)
                ->withProperties([
                    'old' => $oldValues,
                    'attributes' => $requirementMaster->only(['category_id', 'nama_dokumen', 'tipe', 'is_wajib', 'bisa_tidak_berlaku', 'is_active', 'versi']),
                ])
                ->log('requirement_master.updated');
        });

        return back()->with('status', 'Perubahan master persyaratan disimpan (versi naik menjadi v'.$requirementMaster->versi.').');
    }

    public function usersPage(Request $request): View
    {
        $data = $this->sharedData($request);
        $roleFilter = trim((string) $request->query('role', ''));

        $allCount = User::query()->count();
        $active2faCount = User::query()->where('google2fa_enabled', true)->count();
        $pending2faCount = max(0, $allCount - $active2faCount);
        $pendaftarCount = User::role('pendaftar')->count();
        $adminCount = User::role('admin')->count();
        $pimpinanCount = User::role('pimpinan')->count();

        $users = User::query()
            ->with(['roles', 'mediaProfile'])
            ->when(in_array($roleFilter, ['admin', 'pimpinan', 'pendaftar'], true), fn ($q) => $q->role($roleFilter))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $selectedUserId = $request->query('user');
        $editingUser = is_numeric($selectedUserId)
            ? User::query()->with(['roles', 'mediaProfile'])->find((int) $selectedUserId)
            : $users->first();

        return view('admin.users', [
            ...$data,
            'users' => $users,
            'roleFilter' => $roleFilter,
            'allCount' => $allCount,
            'active2faCount' => $active2faCount,
            'pending2faCount' => $pending2faCount,
            'pendaftarCount' => $pendaftarCount,
            'adminCount' => $adminCount,
            'pimpinanCount' => $pimpinanCount,
            'editingUser' => $editingUser,
        ]);
    }

    public function storeUserWeb(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,pimpinan,pendaftar'],
        ]);

        $newUser = DB::transaction(function () use ($request, $validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => mb_strtolower(trim($validated['email'])),
                'password' => $validated['password'],
            ]);
            $user->assignRole($validated['role']);

            activity()
                ->causedBy($request->user())
                ->performedOn($user)
                ->withProperties(['role' => $validated['role']])
                ->log('user.created');

            return $user;
        });

        return redirect()
            ->route('admin.users.page', ['user' => $newUser->id])
            ->with('status', 'Akun individual baru berhasil dibuat.');
    }

    public function updateUserWeb(Request $request, User $targetUser): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($targetUser->id)],
            'role' => ['required', 'in:admin,pimpinan,pendaftar'],
        ]);

        DB::transaction(function () use ($request, $targetUser, $validated): void {
            $targetUser->update([
                'name' => $validated['name'],
                'email' => mb_strtolower(trim($validated['email'])),
            ]);
            $targetUser->syncRoles([$validated['role']]);

            activity()
                ->causedBy($request->user())
                ->performedOn($targetUser)
                ->withProperties(['role' => $validated['role']])
                ->log('user.updated');
        });

        return back()->with('status', 'Data akun individual berhasil diperbarui.');
    }

    public function resetUserTwoFactor(Request $request, User $targetUser): RedirectResponse
    {
        DB::transaction(function () use ($request, $targetUser): void {
            $targetUser->google2fa_secret = null;
            $targetUser->google2fa_enabled = false;
            $targetUser->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $targetUser->id)->delete();
            }

            activity()
                ->causedBy($request->user())
                ->performedOn($targetUser)
                ->log('user.2fa_reset');
        });

        return back()->with('status', '2FA Google Authenticator & sesi aktif untuk akun '.$targetUser->name.' telah direset.');
    }

    public function profilePage(Request $request): View
    {
        $data = $this->sharedData($request);
        $user = $data['user'];

        $activeSessions = config('session.driver') === 'database'
            ? DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
            : collect();

        $currentSession = $activeSessions->firstWhere('id', $request->session()->getId())
            ?? $activeSessions->first();

        $securityLogs = Activity::query()
            ->where(fn ($q) => $q
                ->where('causer_type', $user::class)
                ->where('causer_id', $user->id))
            ->latest()
            ->limit(6)
            ->get();

        $totpHint = null;
        if (filled($user->google2fa_secret)) {
            $secret = (string) $user->google2fa_secret;
            $totpHint = 'SIPM-'.mb_strtoupper(substr($secret, 0, 4)).'-••••-'.mb_strtoupper(substr($secret, -4));
        }

        return view('admin.profile', [
            ...$data,
            'activeSessionCount' => max(1, $activeSessions->count()),
            'currentSession' => $currentSession,
            'securityLogs' => $securityLogs,
            'totpHint' => $totpHint,
            'roleLabel' => ucfirst($user->getRoleNames()->first() ?? 'admin'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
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

    public function resetOwnTwoFactor(Request $request): RedirectResponse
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

    public function notificationsPage(Request $request): View
    {
        $data = $this->sharedData($request);
        $user = $data['user'];
        $activities = Activity::query()->with('causer')->latest()->limit(30)->get();
        $maxId = (int) Activity::query()->max('id');

        if ($maxId > 0) {
            Cache::forever($this->notificationsSeenKey($user), $maxId);
        }

        return view('admin.notifications', [
            ...$data,
            'unreadNotificationCount' => 0,
            'activities' => $activities,
        ]);
    }

    /**
     * @return array{user: User, selectedYear: int, unreadNotificationCount: int}
     */
    private function sharedData(Request $request): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $lastSeenId = (int) Cache::get($this->notificationsSeenKey($user), 0);
        $unreadCount = Activity::query()
            ->when($lastSeenId > 0, fn ($q) => $q->where('id', '>', $lastSeenId))
            ->count();

        return [
            'user' => $user,
            'selectedYear' => (int) $request->query('year', now()->year),
            'unreadNotificationCount' => $unreadCount,
        ];
    }

    private function notificationsSeenKey(User $user): string
    {
        return "admin:{$user->id}:notifications_last_seen_id";
    }

    private function filteredSubmissionsQuery(int $year, string $search, string $categorySlug, string $statusFilter)
    {
        return Submission::query()
            ->with(['mediaProfile', 'category', 'documents', 'partnership'])
            ->where('tahun_anggaran', $year)
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('nomor_registrasi', 'like', $like)
                        ->orWhereHas('mediaProfile', fn ($m) => $m
                            ->where('nama_perusahaan', 'like', $like)
                            ->orWhere('nama_media', 'like', $like));
                });
            })
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when($statusFilter !== '', function ($q) use ($statusFilter): void {
                match ($statusFilter) {
                    'sudah_diperbaiki' => $q->where('status', 'menunggu')->where('jumlah_revisi', '>', 0),
                    'pending_mou' => $q->whereHas('partnership', fn ($p) => $p->where('status_kerjasama', 'pending')),
                    'mitra_aktif' => $q->whereHas('partnership', fn ($p) => $p->where('status_kerjasama', 'berjalan')),
                    'siap_telaah' => $q->where('status', 'menunggu')->whereNotNull('rekomendasi_verifikator'),
                    default => $q->where('status', $statusFilter),
                };
            })
            ->latest('updated_at');
    }

    /**
     * @return array{key: string, short: string}
     */
    private function categoryMeta(string $slug, string $fallbackName): array
    {
        return match (true) {
            str_contains($slug, 'online') || str_contains($slug, 'siber') => ['key' => 'online', 'short' => 'Online / Siber'],
            str_contains($slug, 'cetak') => ['key' => 'cetak', 'short' => 'Media Cetak'],
            str_contains($slug, 'televisi') || str_contains($slug, 'tv') => ['key' => 'televisi', 'short' => 'Televisi'],
            str_contains($slug, 'streaming') => ['key' => 'streaming', 'short' => 'Streaming'],
            str_contains($slug, 'produksi') || str_contains($slug, 'khusus') => ['key' => 'produksi', 'short' => 'Produksi Khusus'],
            default => ['key' => 'online', 'short' => $fallbackName],
        };
    }

    /**
     * @return array{label: string, class: string}
     */
    private function priorityBadge(Submission $submission): array
    {
        if ($submission->partnership?->status_kerjasama === 'pending') {
            return ['label' => 'Menunggu MOU', 'class' => 'admin-pill-warning'];
        }

        if ($submission->status === 'revisi') {
            if ($submission->batas_revisi !== null) {
                $days = (int) today()->diffInDays($submission->batas_revisi, false);
                $label = $days >= 0 ? "Tenggat {$days} Hari" : 'Terlambat '.abs($days).' Hari';

                return ['label' => $label, 'class' => 'admin-pill-danger'];
            }

            return ['label' => 'Perlu Perbaikan', 'class' => 'admin-pill-warning'];
        }

        if ($submission->status === 'menunggu' && filled($submission->rekomendasi_verifikator)) {
            return ['label' => '✓ Siap Telaah', 'class' => 'admin-pill-success'];
        }

        if ($submission->status === 'menunggu' && $submission->jumlah_revisi > 0) {
            return ['label' => '✓ Sudah Diperbaiki', 'class' => 'admin-pill-success'];
        }

        if ($submission->status === 'diterima') {
            return ['label' => '✓ Disetujui', 'class' => 'admin-pill-success'];
        }

        return ['label' => 'Baru Diajukan', 'class' => 'admin-pill-info'];
    }

    /**
     * @return array{label: string, class: string, action: string, url: string}
     */
    private function queueStatusBadge(Submission $submission): array
    {
        if ($submission->partnership?->status_kerjasama === 'berjalan') {
            return [
                'label' => 'Mitra Aktif',
                'class' => 'admin-pill-success',
                'action' => 'Detail',
                'url' => route('admin.mou', ['partnership' => $submission->partnership->id]),
            ];
        }

        if ($submission->partnership?->status_kerjasama === 'pending') {
            return [
                'label' => 'Pending MOU',
                'class' => 'admin-pill-warning',
                'action' => 'Input MOU',
                'url' => route('admin.mou', ['partnership' => $submission->partnership->id]),
            ];
        }

        if ($submission->status === 'menunggu' && filled($submission->rekomendasi_verifikator)) {
            return [
                'label' => '✓ Siap Telaah Pimpinan',
                'class' => 'admin-pill-success',
                'action' => 'Ringkasan',
                'url' => route('admin.review', ['submission' => $submission->id]),
            ];
        }

        if ($submission->status === 'menunggu' && $submission->jumlah_revisi > 0) {
            return [
                'label' => '✓ Sudah Diperbaiki',
                'class' => 'admin-pill-success',
                'action' => 'Periksa',
                'url' => route('admin.review', ['submission' => $submission->id]),
            ];
        }

        if ($submission->status === 'revisi') {
            return [
                'label' => 'Perlu Perbaikan',
                'class' => 'admin-pill-warning',
                'action' => 'Pantau',
                'url' => route('admin.review', ['submission' => $submission->id]),
            ];
        }

        if ($submission->status === 'ditolak') {
            return [
                'label' => 'Ditolak',
                'class' => 'admin-pill-danger',
                'action' => 'Detail',
                'url' => route('admin.review', ['submission' => $submission->id]),
            ];
        }

        return [
            'label' => 'Pemeriksaan Adm.',
            'class' => 'admin-pill-info',
            'action' => 'Periksa',
            'url' => route('admin.review', ['submission' => $submission->id]),
        ];
    }
}
