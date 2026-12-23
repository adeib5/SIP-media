<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePartnershipStatusRequest;
use App\Models\Partnership;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PartnershipController extends Controller
{
    public function index(): JsonResponse
    {
        $partnerships = Partnership::query()
            ->with(['submission.mediaProfile', 'submission.category'])
            ->latest()
            ->paginate(25);

        return response()->json($partnerships);
    }

    public function updateStatus(
        UpdatePartnershipStatusRequest $request,
        Partnership $partnership,
    ): JsonResponse {
        $nextStatus = [
            'pending' => 'berjalan',
            'berjalan' => 'selesai',
        ][$partnership->status_kerjasama] ?? null;
        $requestedStatus = $request->validated('status_kerjasama');

        if ($requestedStatus !== $nextStatus) {
            return response()->json([
                'message' => 'Tahapan kerja sama hanya dapat maju satu tahap.',
                'status_kerjasama_sekarang' => $partnership->status_kerjasama,
                'status_kerjasama_berikutnya' => $nextStatus,
            ], 409);
        }

        $oldStatus = $partnership->status_kerjasama;

        DB::transaction(function () use ($request, $partnership, $requestedStatus, $oldStatus): void {
            $partnership->status_kerjasama = $requestedStatus;
            $partnership->catatan_status = $request->validated('catatan_status');

            if ($requestedStatus === 'berjalan') {
                $partnership->tgl_mulai = today();
            }

            if ($requestedStatus === 'selesai') {
                $partnership->tgl_selesai = today();
            }

            $partnership->save();

            activity()
                ->causedBy($request->user())
                ->performedOn($partnership)
                ->withProperties([
                    'old' => ['status_kerjasama' => $oldStatus],
                    'attributes' => ['status_kerjasama' => $requestedStatus],
                ])
                ->log('partnership.status_changed');
        });

        return response()->json([
            'message' => 'Status kerja sama berhasil diperbarui.',
            'data' => $partnership->refresh()->load('submission'),
        ]);
    }
}
