<?php

namespace Tests\Feature;

use App\Mail\RegistrationEmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_registration_creates_user_profile_and_pendaftar_role(): void
    {
        Role::findOrCreate('pendaftar', 'web');
        $otp = $this->sendRegistrationOtp('media@example.com');

        $response = $this->postJson(route('register'), [
            'name' => 'Media Contoh',
            'email' => 'media@example.com',
            'email_otp' => $otp,
            'password' => 'media-password',
            'password_confirmation' => 'media-password',
            'media' => 'online-siber',
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh Online',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.email', 'media@example.com')
            ->assertJsonPath('user.roles.0', 'pendaftar')
            ->assertJsonPath('two_factor_setup_required', true)
            ->assertJsonPath('redirect', route('2fa.setup'))
            ->assertSessionHas('selected_media_portal', 'online-siber');

        $user = User::where('email', 'media@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('pendaftar'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('online-siber', session('selected_media_portal'));
        $this->assertDatabaseHas('media_profiles', [
            'user_id' => $user->id,
            'nama_media' => 'Media Contoh Online',
        ]);
    }

    public function test_login_with_invalid_credentials_is_rejected(): void
    {
        $this->postJson(route('login.submit'), [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_guest_accessing_a_protected_portal_page_is_redirected_to_login(): void
    {
        $this->get(route('pendaftar.account.page'))
            ->assertRedirect(route('login'));
    }

    public function test_registration_requires_email_otp_verification(): void
    {
        $this->postJson(route('register'), [
            'name' => 'Media Contoh',
            'email' => 'media@example.com',
            'password' => 'media-password',
            'password_confirmation' => 'media-password',
            'media' => 'online-siber',
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh Online',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email_otp');

        $this->assertDatabaseMissing('users', ['email' => 'media@example.com']);
    }

    public function test_registration_succeeds_without_email_otp_when_disabled_for_local_testing(): void
    {
        config(['auth.registration_email_otp_required' => false]);
        Role::findOrCreate('pendaftar', 'web');

        $response = $this->postJson(route('register'), [
            'name' => 'Media Contoh',
            'email' => 'media@example.com',
            'password' => 'media-password',
            'password_confirmation' => 'media-password',
            'media' => 'online-siber',
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh Online',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.roles.0', 'pendaftar')
            ->assertJsonPath('redirect', route('2fa.setup'))
            ->assertSessionHas('selected_media_portal', 'online-siber');

        $this->assertDatabaseHas('users', [
            'email' => 'media@example.com',
            'email_verified_at' => null,
        ]);
    }

    public function test_login_and_registration_pages_render_for_the_selected_portal(): void
    {
        $this->get(route('login', ['media' => 'online-siber']))
            ->assertOk()
            ->assertSee('Masuk ke SIP MEDIA')
            ->assertSee('Media Online / Siber');

        $this->get(route('register.page', ['media' => 'online-siber']))
            ->assertOk()
            ->assertSee('Buat Akun Media Partner')
            ->assertSee('Nama direktur / pimpinan')
            ->assertSee('Alamat perusahaan')
            ->assertSee('Nomor ini hanya untuk kontak PIC; verifikasi akun menggunakan OTP email.')
            ->assertSee('Kirim OTP email')
            ->assertSee('name="email_otp"', false)
            ->assertDontSee('OTP WhatsApp');
    }

    public function test_registration_page_hides_email_otp_controls_when_disabled(): void
    {
        config(['auth.registration_email_otp_required' => false]);

        $this->get(route('register.page', ['media' => 'online-siber']))
            ->assertOk()
            ->assertDontSee('Kirim OTP email')
            ->assertDontSee('name="email_otp"')
            ->assertSee('Verifikasi email dilewati sementara untuk pengujian lokal.');
    }

    public function test_authenticated_user_visiting_login_or_registration_is_redirected_to_two_factor_flow(): void
    {
        $user = $this->userWithRole('pendaftar');

        $this->actingAs($user)
            ->get(route('login', ['media' => 'online-siber']))
            ->assertRedirect(route('2fa.setup'));

        $this->get(route('register.page', ['media' => 'online-siber']))
            ->assertRedirect(route('2fa.setup'));
    }

    public function test_registration_email_otp_fails_honestly_without_configured_mailer(): void
    {
        config(['mail.default' => 'log']);

        $this->postJson(route('register.email-otp'), ['email' => 'media@example.com'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Email belum dikonfigurasi untuk pengiriman. Atur MAIL_MAILER ke SMTP dan lengkapi pengaturan mail di .env.');
    }

    public function test_login_without_two_factor_requires_setup(): void
    {
        $user = $this->userWithRole('pimpinan');

        $this->postJson(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertAccepted()
            ->assertJsonPath('two_factor_setup_required', true)
            ->assertJsonPath('redirect', route('2fa.setup'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_two_factor_requires_otp_verification(): void
    {
        $user = $this->userWithRole('admin', [
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'google2fa_enabled' => true,
        ]);

        $this->withSession(['2fa_verified' => true])
            ->postJson(route('login.submit'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertAccepted()
            ->assertJsonPath('two_factor_required', true)
            ->assertJsonPath('redirect', route('2fa.verify'))
            ->assertSessionHas('2fa_verified', false);

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_clears_authentication_and_two_factor_session(): void
    {
        $user = $this->userWithRole('pendaftar');

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->postJson(route('logout'))
            ->assertOk()
            ->assertSessionMissing('2fa_verified');

        $this->assertGuest();
    }

    public function test_browser_logout_returns_to_the_public_homepage(): void
    {
        $user = $this->userWithRole('pendaftar');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(string $role, array $attributes = []): User
    {
        $roleModel = Role::findOrCreate($role, 'web');
        $user = User::factory()->create([
            'email' => "{$role}@example.com",
            'password' => 'password',
            ...$attributes,
        ]);

        $user->assignRole($roleModel);

        return $user;
    }

    private function sendRegistrationOtp(string $email): string
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();

        $this->postJson(route('register.email-otp'), ['email' => $email])
            ->assertOk()
            ->assertJsonPath('message', 'Kode OTP telah dikirim ke email. Kode berlaku selama 10 menit.');

        $code = null;
        Mail::assertSent(RegistrationEmailOtp::class, function (RegistrationEmailOtp $mail) use (&$code, $email): bool {
            $code = $mail->code;

            return $mail->hasTo($email);
        });

        $this->assertIsString($code);

        return $code;
    }
}
