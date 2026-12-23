<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pendaftar\ResubmitSubmissionRequest;
use App\Http\Requests\Pendaftar\StoreSubmissionRequest;
use App\Models\Category;
use App\Models\MediaProfile;
use App\Models\RequirementMaster;
use App\Models\Submission;
use App\Models\SubmissionDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SubmissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request);
        $submissions = $profile->submissions()
            ->with(['category', 'documents.requirementMaster'])
            ->latest()
            ->paginate(20);

        $submissions->getCollection()->transform(
            fn (Submission $submission): array => $this->submissionPayload($submission),
        );

        return response()->json($submissions);
    }

    public function store(StoreSubmissionRequest $request): JsonResponse
    {
        $profile = $this->profileFor($request);
        $data = $request->validated();
        $category = Category::query()
            ->where('is_active', true)
            ->find($data['category_id']);

        if ($category === null) {
            throw ValidationException::withMessages([
                'category_id' => ['Kategori media tidak aktif atau tidak ditemukan.'],
            ]);
        }

        $files = $request->file('documents', []);
        $this->validateDocumentSet($files, $category->id);

        $duplicate = $profile->submissions()
            ->where('category_id', $category->id)
            ->where('tahun_anggaran', $data['tahun_anggaran'])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'category_id' => ['Pengajuan untuk kategori dan tahun anggaran ini sudah ada.'],
            ]);
        }

        $storedPaths = [];

        try {
            $submission = DB::transaction(function () use (
                $profile,
                $category,
                $data,
                $files,
                &$storedPaths,
            ): Submission {
                $submission = $profile->submissions()->create([
                    'nomor_registrasi' => 'SIPM-'.now()->format('Y').'-'.Str::ulid(),
                    'category_id' => $category->id,
                    'tahun_anggaran' => $data['tahun_anggaran'],
                    'status' => 'menunggu',
                    'submitted_at' => now(),
                ]);

                foreach ($files as $requirementId => $file) {
                    $path = $this->storeDocument($file, $submission->id);
                    $storedPaths[] = $path;

                    $submission->documents()->create([
                        'requirement_master_id' => (int) $requirementId,
                        'file_path' => $path,
                        'status_dokumen' => 'menunggu',
                    ]);
                }

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($submission)
                    ->withProperties(['attributes' => ['status' => 'menunggu']])
                    ->log('submission.created');

                return $submission->load(['category', 'documents.requirementMaster']);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Pengajuan berhasil dikirim.',
            'data' => $this->submissionPayload($submission),
        ], 201);
    }

    public function resubmit(ResubmitSubmissionRequest $request, int $id): JsonResponse
    {
        $profile = $this->profileFor($request);
        $submission = $profile->submissions()
            ->with(['category', 'documents.requirementMaster'])
            ->findOrFail($id);

        if ($submission->status !== 'revisi') {
            return response()->json([
                'message' => 'Pengajuan hanya dapat dikirim ulang saat berstatus revisi.',
            ], 409);
        }

        $files = $request->file('documents', []);
        $requirementIds = array_map('intval', array_keys($files));
        $documents = $submission->documents()
            ->whereIn('requirement_master_id', $requirementIds)
            ->get()
            ->keyBy('requirement_master_id');

        if ($documents->count() !== count($files)) {
            throw ValidationException::withMessages([
                'documents' => ['Dokumen hanya dapat diperbaiki untuk persyaratan pengajuan ini.'],
            ]);
        }

        $storedPaths = [];
        $oldPaths = [];

        try {
            $submission = DB::transaction(function () use (
                $submission,
                $documents,
                $files,
                &$storedPaths,
                &$oldPaths,
            ): Submission {
                foreach ($files as $requirementId => $file) {
                    /** @var SubmissionDocument $document */
                    $document = $documents->get((int) $requirementId);
                    $path = $this->storeDocument($file, $submission->id);
                    $storedPaths[] = $path;

                    if ($document->file_path !== null) {
                        $oldPaths[] = $document->file_path;
                    }

                    $document->update([
                        'file_path' => $path,
                        'status_dokumen' => 'menunggu',
                        'catatan_verifikator' => null,
                        'is_revised' => true,
                    ]);
                }

                $oldStatus = $submission->status;
                $submission->update([
                    'status' => 'menunggu',
                    'jumlah_revisi' => $submission->jumlah_revisi + 1,
                    'rekomendasi_verifikator' => null,
                    'submitted_at' => now(),
                    'verified_at' => null,
                ]);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($submission)
                    ->withProperties([
                        'old' => ['status' => $oldStatus],
                        'attributes' => ['status' => 'menunggu'],
                    ])
                    ->log('submission.resubmitted');

                return $submission->load(['category', 'documents.requirementMaster']);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }

        if ($oldPaths !== [] && ! Storage::disk('public')->delete($oldPaths)) {
            report(new RuntimeException('Failed to remove replaced submission documents.'));
        }

        return response()->json([
            'message' => 'Dokumen revisi berhasil dikirim ulang.',
            'data' => $this->submissionPayload($submission),
        ]);
    }

    /**
     * @param  array<int|string, UploadedFile>  $files
     */
    private function validateDocumentSet(array $files, int $categoryId): void
    {
        $requirements = RequirementMaster::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($categoryId): void {
                $query->whereNull('category_id')->orWhere('category_id', $categoryId);
            })
            ->get(['id', 'is_wajib']);

        $allowedIds = $requirements->pluck('id')->map(fn (int $id): string => (string) $id)->all();
        $uploadedIds = array_map('strval', array_keys($files));

        if (array_diff($uploadedIds, $allowedIds) !== []) {
            throw ValidationException::withMessages([
                'documents' => ['Terdapat persyaratan yang tidak berlaku untuk kategori ini.'],
            ]);
        }

        $requiredIds = $requirements
            ->where('is_wajib', true)
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();

        if (array_diff($requiredIds, $uploadedIds) !== []) {
            throw ValidationException::withMessages([
                'documents' => ['Semua dokumen persyaratan wajib harus diunggah.'],
            ]);
        }
    }

    private function storeDocument(UploadedFile $file, int $submissionId): string
    {
        $path = $file->store("submission_documents/{$submissionId}", 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Dokumen pengajuan gagal disimpan.');
        }

        return $path;
    }

    private function profileFor(Request $request): MediaProfile
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user->mediaProfile()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function submissionPayload(Submission $submission): array
    {
        return [
            'id' => $submission->id,
            'nomor_registrasi' => $submission->nomor_registrasi,
            'category' => $submission->category,
            'tahun_anggaran' => $submission->tahun_anggaran,
            'status' => $submission->status,
            'catatan_admin' => $submission->rekomendasi_verifikator,
            'jumlah_revisi' => $submission->jumlah_revisi,
            'submitted_at' => $submission->submitted_at,
            'documents' => $submission->documents->map(fn (SubmissionDocument $document): array => [
                'id' => $document->id,
                'requirement_master_id' => $document->requirement_master_id,
                'nama_dokumen' => $document->requirementMaster?->nama_dokumen,
                'file_path' => $document->file_path,
                'status_dokumen' => $document->status_dokumen,
                'catatan_verifikator' => $document->catatan_verifikator,
            ])->values(),
        ];
    }
}
