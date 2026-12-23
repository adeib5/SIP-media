<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryDataRequest;
use App\Http\Requests\Admin\RequirementMasterDataRequest;
use App\Models\Category;
use App\Models\RequirementMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class MasterDataController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(Category::query()->orderBy('name')->paginate(50));
    }

    public function storeCategory(CategoryDataRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        activity()
            ->causedBy($request->user())
            ->performedOn($category)
            ->log('category.created');

        return response()->json([
            'message' => 'Kategori berhasil dibuat.',
            'data' => $category,
        ], 201);
    }

    public function updateCategory(CategoryDataRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        activity()
            ->causedBy($request->user())
            ->performedOn($category)
            ->log('category.updated');

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $category->refresh(),
        ]);
    }

    public function destroyCategory(Category $category): JsonResponse
    {
        if ($category->submissions()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena sudah digunakan pengajuan.',
            ], 409);
        }

        DB::transaction(function () use ($category): void {
            $category->delete();

            activity()
                ->causedBy(auth()->user())
                ->performedOn($category)
                ->log('category.deleted');
        });

        return response()->json(['message' => 'Kategori berhasil dihapus.']);
    }

    public function requirements(): JsonResponse
    {
        $requirements = RequirementMaster::query()
            ->with('category')
            ->orderBy('nama_dokumen')
            ->paginate(50);

        return response()->json($requirements);
    }

    public function storeRequirement(RequirementMasterDataRequest $request): JsonResponse
    {
        $requirement = RequirementMaster::create($request->validated());

        activity()
            ->causedBy($request->user())
            ->performedOn($requirement)
            ->log('requirement_master.created');

        return response()->json([
            'message' => 'Persyaratan berhasil dibuat.',
            'data' => $requirement->load('category'),
        ], 201);
    }

    public function updateRequirement(
        RequirementMasterDataRequest $request,
        RequirementMaster $requirementMaster,
    ): JsonResponse {
        $requirementMaster->update($request->validated());

        activity()
            ->causedBy($request->user())
            ->performedOn($requirementMaster)
            ->log('requirement_master.updated');

        return response()->json([
            'message' => 'Persyaratan berhasil diperbarui.',
            'data' => $requirementMaster->refresh()->load('category'),
        ]);
    }

    public function destroyRequirement(RequirementMaster $requirementMaster): JsonResponse
    {
        if ($requirementMaster->submissionDocuments()->exists()) {
            return response()->json([
                'message' => 'Persyaratan tidak dapat dihapus karena sudah digunakan pengajuan.',
            ], 409);
        }

        DB::transaction(function () use ($requirementMaster): void {
            $requirementMaster->delete();

            activity()
                ->causedBy(auth()->user())
                ->performedOn($requirementMaster)
                ->log('requirement_master.deleted');
        });

        return response()->json(['message' => 'Persyaratan berhasil dihapus.']);
    }
}
