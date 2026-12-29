<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FALaravel\Google2FA;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly Google2FA $google2fa,
    ) {}

    public function showSetup(Request $request): View|RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user->google2fa_enabled) {
            if ($request->session()->get('2fa_verified') === true) {
                return $this->redirectToDashboard($user);
            }

            if ($user->google2fa_secret !== null) {
                return redirect()->route('2fa.verify');
            }

            abort(409, 'Status 2FA tidak valid. Nonaktifkan 2FA dengan konfirmasi password.');
        }

        if ($user->google2fa_secret === null) {
            $user->google2fa_secret = $this->google2fa->generateSecretKey();
            $user->save();
        }

        $secret = $user->google2fa_secret;
        $qrCode = $this->google2fa->getQRCodeInline('SIP MEDIA', $user->email, $secret);
        $qrCodeSrc = str_starts_with($qrCode, 'data:image/')
            ? $qrCode
            : 'data:image/svg+xml;base64,'.base64_encode($qrCode);

        return view('auth.two-factor.setup', compact('qrCodeSrc', 'secret'));
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        if ($user->google2fa_enabled) {
            return $request->session()->get('2fa_verified') === true
                ? $this->redirectToDashboard($user)
                : redirect()->route('2fa.verify');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $this->ensureValidCode($user, $validated['code']);

        $user->google2fa_enabled = true;
        $user->save();
        $request->session()->put('2fa_verified', true);

        return $this->redirectToDashboard($user);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        if (! $user->google2fa_enabled || $user->google2fa_secret === null) {
            return redirect()->route('2fa.setup');
        }

        if ($request->session()->get('2fa_verified') === true) {
            return $this->redirectToDashboard($user);
        }

        return view('auth.two-factor.verify', ['email' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);

        if (! $user->google2fa_enabled || $user->google2fa_secret === null) {
            return redirect()->route('2fa.setup');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $this->ensureValidCode($user, $validated['code']);
        $request->session()->put('2fa_verified', true);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Verifikasi Google Authenticator berhasil.',
                'redirect' => route($this->dashboardRouteName($user)),
            ]);
        }

        return $this->redirectToDashboard($user);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $this->authenticatedUser($request);
        $user->google2fa_secret = null;
        $user->google2fa_enabled = false;
        $user->save();

        $request->session()->forget('2fa_verified');

        return $this->redirectToDashboard($user);
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function ensureValidCode(User $user, string $code): void
    {
        if (
            $user->google2fa_secret === null
            || ! $this->google2fa->verifyKey($user->google2fa_secret, $code)
        ) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak valid. Silakan coba lagi.',
            ]);
        }
    }

    private function redirectToDashboard(User $user): RedirectResponse
    {
        return redirect()->route($this->dashboardRouteName($user));
    }

    private function dashboardRouteName(User $user): string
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

        abort(403, 'Pengguna tidak memiliki role SIP MEDIA yang valid.');
    }
}
