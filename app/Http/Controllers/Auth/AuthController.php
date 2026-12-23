<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterMediaRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterMediaRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $user->assignRole('pendaftar');
            $user->mediaProfile()->create([
                'nama_perusahaan' => $data['nama_perusahaan'],
                'nama_media' => $data['nama_media'],
                'alamat' => $data['alamat'],
                'nama_direktur' => $data['nama_direktur'],
                'nama_pic' => $data['nama_pic'],
                'kontak_pic' => $data['kontak_pic'],
                'nib' => $data['nib'] ?? null,
                'kbli' => $data['kbli'] ?? null,
                'npwp' => $data['npwp'] ?? null,
                'website_url' => $data['website_url'] ?? null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('2fa_verified');

        return response()->json([
            'message' => 'Pendaftaran media berhasil.',
            'user' => $this->userPayload($user),
            'redirect' => route('pendaftar.dashboard'),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password tidak sesuai.'],
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('2fa_verified');
        $user = $this->authenticatedUser($request);
        $dashboardRoute = $this->dashboardRouteFor($user);

        if ($dashboardRoute === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Akun tidak memiliki role SIP MEDIA yang valid.',
            ], 403);
        }

        if ($user->google2fa_enabled) {
            $request->session()->put('2fa_verified', false);

            return response()->json([
                'message' => 'Masukkan kode OTP untuk melanjutkan.',
                'two_factor_required' => true,
                'user' => $this->userPayload($user),
                'redirect' => route('2fa.verify'),
            ], 202);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'two_factor_required' => false,
            'user' => $this->userPayload($user),
            'redirect' => route($dashboardRoute),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->forget('2fa_verified');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * @return array{id: int, name: string, email: string, roles: list<string>}
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->all(),
        ];
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 500, 'Akun autentikasi tidak dapat dimuat.');

        return $user;
    }

    private function dashboardRouteFor(User $user): ?string
    {
        if ($user->hasRole('admin')) {
            return 'admin.dashboard';
        }

        if ($user->hasRole('pimpinan')) {
            return 'pimpinan.dashboard';
        }

        if ($user->hasRole('pendaftar')) {
            return 'pendaftar.dashboard';
        }

        return null;
    }
}
