<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterMediaRequest;
use App\Http\Requests\Auth\SendRegistrationEmailOtpRequest;
use App\Mail\RegistrationEmailOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function sendRegistrationEmailOtp(SendRegistrationEmailOtpRequest $request): JsonResponse
    {
        if ($this->mailDeliveryIsUnavailable()) {
            return response()->json([
                'message' => 'Email belum dikonfigurasi untuk pengiriman. Atur MAIL_MAILER ke SMTP dan lengkapi pengaturan mail di .env.',
            ], 503);
        }

        $email = mb_strtolower($request->validated('email'));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Mail::to($email)->send(new RegistrationEmailOtp($code));

        Cache::put(
            $this->registrationOtpKey($email),
            Hash::make($code),
            now()->addMinutes(10),
        );
        Cache::put($this->registrationOtpAttemptsKey($email), 0, now()->addMinutes(10));

        return response()->json([
            'message' => 'Kode OTP telah dikirim ke email. Kode berlaku selama 10 menit.',
        ]);
    }

    public function register(RegisterMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $emailOtpRequired = (bool) config('auth.registration_email_otp_required');
        $otpKey = $this->registrationOtpKey($data['email']);
        $otpAttemptsKey = $this->registrationOtpAttemptsKey($data['email']);

        if ($emailOtpRequired) {
            $otpHash = Cache::get($otpKey);

            if (! is_string($otpHash)) {
                throw ValidationException::withMessages([
                    'email_otp' => ['Minta kode OTP email terlebih dahulu.'],
                ]);
            }

            $attempts = Cache::increment($otpAttemptsKey);

            if (! is_int($attempts) || $attempts > 5) {
                Cache::forget($otpKey);
                Cache::forget($otpAttemptsKey);

                throw ValidationException::withMessages([
                    'email_otp' => ['Batas percobaan OTP tercapai. Minta kode baru.'],
                ]);
            }

            if (! Hash::check($data['email_otp'], $otpHash)) {
                throw ValidationException::withMessages([
                    'email_otp' => ['Kode OTP email tidak valid.'],
                ]);
            }
        }

        $user = DB::transaction(function () use ($data, $emailOtpRequired): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            if ($emailOtpRequired) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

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

        Cache::forget($otpKey);
        Cache::forget($otpAttemptsKey);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('2fa_verified');
        $request->session()->put('selected_media_portal', $data['media']);

        return response()->json([
            'message' => 'Pendaftaran media berhasil.',
            'user' => $this->userPayload($user),
            'two_factor_setup_required' => true,
            'redirect' => route('2fa.setup'),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $singleSession = (bool) ($data['single_session'] ?? false);

        if ($singleSession && config('session.driver') !== 'database') {
            throw ValidationException::withMessages([
                'single_session' => ['Kunci sesi tunggal memerlukan penyimpanan sesi database.'],
            ]);
        }

        if (! Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
        ])) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password tidak sesuai.'],
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('2fa_verified');
        if (isset($data['media'])) {
            $request->session()->put('selected_media_portal', $data['media']);
        }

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

        if ($singleSession) {
            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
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
            'message' => 'Aktifkan Google Authenticator untuk melanjutkan.',
            'two_factor_setup_required' => true,
            'user' => $this->userPayload($user),
            'redirect' => route('2fa.setup'),
        ], 202);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->forget('2fa_verified');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (! $request->expectsJson()) {
            return redirect()->route('home');
        }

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

    private function registrationOtpKey(string $email): string
    {
        return 'media-registration-email-otp:'.hash('sha256', mb_strtolower($email));
    }

    private function registrationOtpAttemptsKey(string $email): string
    {
        return $this->registrationOtpKey($email).':attempts';
    }

    private function mailDeliveryIsUnavailable(): bool
    {
        $defaultMailer = config('mail.mailers.'.config('mail.default'), []);
        $transports = [$defaultMailer['transport'] ?? null];

        foreach ($defaultMailer['mailers'] ?? [] as $mailer) {
            $transports[] = config("mail.mailers.{$mailer}.transport");
        }

        return count(array_intersect($transports, ['log', 'array'])) > 0;
    }
}
