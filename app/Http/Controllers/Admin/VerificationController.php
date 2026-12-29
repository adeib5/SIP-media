<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifySubmissionRequest;
use App\Models\Partnership;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['sometimes', 'nullable', 'in:draf,menunggu,revisi,diterima,ditolak'],
        ]);

        $submissions = Submission::query()
            ->with(['mediaProfile', 'category', 'documents.requirementMaster', 'partnership'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(25);

        $submissions->getCollection()->transform(
            fn (Submission $submission): array => [
                'id' => $submission->id,
                'nomor_registrasi' => $submission->nomor_registrasi,
                'media' => $submission->mediaProfile,
                'category' => $submission->category,
                'tahun_anggaran' => $submission->tahun_anggaran,
                'status' => $submission->status,
                'catatan_admin' => $submission->rekomendasi_verifikator,
                'documents' => $submission->documents,
                'partnership' => $submission->partnership,
                'submitted_at' => $submission->submitted_at,
                'verified_at' => $submission->verified_at,
            ],
        );

        return response()->json($submissions);
    }

    public function verify(VerifySubmissionRequest $request, Submission $submission): JsonResponse
    {
        if ($submission->status !== 'menunggu') {
            return response()->json([
                'message' => 'Hanya pengajuan berstatus menunggu yang dapat diverifikasi.',
            ], 409);
        }

        $data = $request->validated();
        $oldStatus = $submission->status;

        DB::transaction(function () use ($request, $submission, $data, $oldStatus): void {
            $submission->status = $data['status'];
            $submission->rekomendasi_verifikator = $data['catatan_admin'] ?? null;
            $submission->verified_at = now();

            if ($data['status'] === 'diterima') {
                $submission->approved_by = $request->user()->getAuthIdentifier();
                $submission->approved_at = now();
                $submission->documents()->update([
                    'status_dokumen' => 'valid',
                    'verified_by' => $request->user()->getAuthIdentifier(),
                ]);
            } else {
                $submission->approved_by = null;
                $submission->approved_at = null;
            }

            $submission->save();

            if ($data['status'] === 'diterima') {
                Partnership::firstOrCreate(
                    ['submission_id' => $submission->id],
                    ['status_kerjasama' => 'pending'],
                );
            }

            activity()
                ->causedBy($request->user())
                ->performedOn($submission)
                ->withProperties([
                    'old' => ['status' => $oldStatus],
                    'attributes' => [
                        'status' => $submission->status,
                        'catatan_admin' => $submission->rekomendasi_verifikator,
                    ],
                ])
                ->log('submission.verified');
        });

        return response()->json([
            'message' => 'Status pengajuan berhasil diperbarui.',
            'data' => [
                'id' => $submission->id,
                'status' => $submission->status,
                'catatan_admin' => $submission->rekomendasi_verifikator,
                'partnership' => $submission->fresh('partnership')->partnership,
            ],
        ]);
    }
}
