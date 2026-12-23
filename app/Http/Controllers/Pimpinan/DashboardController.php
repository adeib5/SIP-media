<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Models\MediaProfile;
use App\Models\MonthlyReport;
use App\Models\Partnership;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $submissionCounts = Submission::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $partnershipCounts = Partnership::query()
            ->selectRaw('status_kerjasama, count(*) as aggregate')
            ->groupBy('status_kerjasama')
            ->pluck('aggregate', 'status_kerjasama')
            ->all();

        return response()->json([
            'data' => [
                'total_media_terdaftar' => MediaProfile::query()->count(),
                'pengajuan_per_status' => $this->knownCounts(
                    ['menunggu', 'revisi', 'diterima', 'ditolak'],
                    $submissionCounts,
                ),
                'kerja_sama_per_tahap' => $this->knownCounts(
                    ['pending', 'berjalan', 'selesai'],
                    $partnershipCounts,
                ),
            ],
        ]);
    }

    public function reports(): JsonResponse
    {
        $reports = MonthlyReport::query()
            ->with([
                'partnership.submission.mediaProfile',
                'partnership.submission.category',
                'agenda',
                'verifiedBy',
            ])
            ->latest()
            ->paginate(25);

        return response()->json($reports);
    }

    public function activityLogs(): JsonResponse
    {
        $activities = Activity::query()
            ->with('causer')
            ->latest('created_at')
            ->paginate(50);

        $activities->getCollection()->transform(
            fn (Activity $activity): array => [
                'id' => $activity->id,
                'log_name' => $activity->log_name,
                'description' => $activity->description,
                'subject_type' => $activity->subject_type,
                'subject_id' => $activity->subject_id,
                'causer' => $activity->causer instanceof User
                    ? $activity->causer->only(['id', 'name', 'email'])
                    : null,
                'properties' => $activity->properties,
                'created_at' => $activity->created_at,
            ],
        );

        return response()->json($activities);
    }

    /**
     * @param  list<string>  $statuses
     * @param  array<string, int|string>  $counts
     * @return array<string, int>
     */
    private function knownCounts(array $statuses, array $counts): array
    {
        $result = array_fill_keys($statuses, 0);

        foreach ($counts as $status => $count) {
            if (array_key_exists($status, $result)) {
                $result[$status] = (int) $count;
            }
        }

        return $result;
    }
}
