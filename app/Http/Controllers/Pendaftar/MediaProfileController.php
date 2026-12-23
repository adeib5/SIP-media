<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pendaftar\UpdateMediaProfileRequest;
use App\Models\MediaProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request);

        return response()->json(['data' => $profile]);
    }

    public function update(UpdateMediaProfileRequest $request): JsonResponse
    {
        $profile = $this->profileFor($request);
        $profile->update($request->validated());

        activity()
            ->causedBy($request->user())
            ->performedOn($profile)
            ->log('media_profile.updated');

        return response()->json([
            'message' => 'Profil media berhasil diperbarui.',
            'data' => $profile->refresh(),
        ]);
    }

    private function profileFor(Request $request): MediaProfile
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user->mediaProfile()->firstOrFail();
    }
}
