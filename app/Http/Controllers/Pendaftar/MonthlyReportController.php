<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pendaftar\StoreMonthlyReportRequest;
use App\Models\MediaProfile;
use App\Models\MonthlyReport;
use App\Models\Partnership;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MonthlyReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request);
        $reports = MonthlyReport::query()
            ->with(['partnership.submission.category', 'agenda'])
            ->whereHas('partnership.submission', fn ($query) => $query->where('media_profile_id', $profile->id))
            ->latest()
            ->paginate(20);

        return response()->json($reports);
    }

    public function store(StoreMonthlyReportRequest $request): JsonResponse
    {
        $profile = $this->profileFor($request);
        $data = $request->validated();

        $partnership = Partnership::query()
            ->where('status_kerjasama', 'berjalan')
            ->whereHas('submission', fn ($query) => $query->where('media_profile_id', $profile->id))
            ->findOrFail($data['partnership_id']);

        $duplicate = MonthlyReport::query()
            ->where('partnership_id', $partnership->id)
            ->where('bulan', $data['bulan'])
            ->where('tahun', $data['tahun'])
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Laporan untuk kerja sama dan periode ini sudah dikirim.',
            ], 409);
        }

        $storedPath = null;
        $file = $request->file('file_bukti');

        try {
            $report = DB::transaction(function () use (
                $data,
                $file,
                $partnership,
                &$storedPath,
            ): MonthlyReport {
                if ($file !== null) {
                    $storedPath = $file->store("monthly_reports/{$partnership->id}", 'public');

                    if (! is_string($storedPath)) {
                        throw new RuntimeException('Bukti laporan gagal disimpan.');
                    }
                }

                $report = MonthlyReport::create([
                    'partnership_id' => $partnership->id,
                    'agenda_id' => $data['agenda_id'] ?? null,
                    'bulan' => $data['bulan'],
                    'tahun' => $data['tahun'],
                    'judul_berita' => $data['judul_berita'] ?? null,
                    'link_berita' => $data['link_berita'] ?? null,
                    'file_bukti' => $storedPath,
                    'status' => 'pending',
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($report)
                    ->withProperties(['attributes' => ['status' => 'pending']])
                    ->log('monthly_report.created');

                return $report->load(['partnership', 'agenda']);
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Laporan bulanan berhasil dikirim.',
            'data' => $report,
        ], 201);
    }

    private function profileFor(Request $request): MediaProfile
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user->mediaProfile()->firstOrFail();
    }
}
