<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FALaravel\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_enabled_user_must_verify_otp_before_opening_dashboard(): void
    {
        $user = $this->twoFactorAdmin();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('2fa.verify'));
    }

    public function test_user_without_two_factor_must_finish_setup_before_opening_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('2fa.setup'));
    }

    public function test_new_user_can_view_two_factor_setup_and_qr_code(): void
    {
        $user = User::factory()->create([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
        ]);
        $user->assignRole(Role::findOrCreate('pendaftar', 'web'));

        $response = $this->actingAs($user)
            ->get(route('2fa.setup'));

        $response
            ->assertOk()
            ->assertSee('Aktivasi Google Authenticator')
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('Kunci ini dapat menghasilkan kode login.');

        $matched = preg_match('/<img class="auth-qr-code" src="([^"]+)"/', $response->getContent(), $matches);
        $this->assertSame(1, $matched);
        $qrCodeSrc = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        $dataUriPrefix = 'data:image/svg+xml;base64,';
        $this->assertStringStartsWith($dataUriPrefix, $qrCodeSrc);

        $qrCodeSvg = base64_decode(substr($qrCodeSrc, strlen($dataUriPrefix)), true);
        $this->assertIsString($qrCodeSvg);
        $this->assertStringContainsString('<svg', $qrCodeSvg);
    }

    public function test_verified_admin_can_open_role_protected_dashboard(): void
    {
        $user = $this->twoFactorAdmin();

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertExactJson(['dashboard' => 'admin']);
    }

    public function test_admin_is_redirected_to_dashboard_after_login_from_a_media_portal(): void
    {
        $user = $this->twoFactorAdmin();
        $code = app(Google2FA::class)->getCurrentOtp($user->google2fa_secret);

        $this->actingAs($user)
            ->withSession(['selected_media_portal' => 'online-siber'])
            ->post(route('2fa.verify.submit'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('2fa_verified', true);
    }

    public function test_pimpinan_is_redirected_to_dashboard_after_login_from_a_media_portal(): void
    {
        $user = User::factory()->create([
            'email' => 'pimpinan@example.com',
            'password' => 'password',
            'google2fa_secret' => app(Google2FA::class)->generateSecretKey(),
            'google2fa_enabled' => true,
        ]);
        $user->assignRole(Role::findOrCreate('pimpinan', 'web'));
        $code = app(Google2FA::class)->getCurrentOtp($user->google2fa_secret);

        $this->actingAs($user)
            ->withSession(['selected_media_portal' => 'media-cetak'])
            ->post(route('2fa.verify.submit'), ['code' => $code])
            ->assertRedirect(route('pimpinan.dashboard'))
            ->assertSessionHas('2fa_verified', true);
    }

    public function test_json_otp_verification_returns_dashboard_url(): void
    {
        $user = $this->twoFactorAdmin();
        $code = app(Google2FA::class)->getCurrentOtp($user->google2fa_secret);

        $this->actingAs($user)
            ->postJson(route('2fa.verify.submit'), ['code' => $code])
            ->assertOk()
            ->assertJsonPath('redirect', route('admin.dashboard'))
            ->assertSessionHas('2fa_verified', true);
    }

    public function test_two_factor_secret_is_encrypted_in_database(): void
    {
        $secret = 'JBSWY3DPEHPK3PXP';
        $user = $this->twoFactorAdmin($secret);

        $this->assertSame($secret, $user->fresh()->google2fa_secret);
        $this->assertNotSame($secret, $user->getRawOriginal('google2fa_secret'));
    }

    public function test_google_authenticator_qr_code_is_generated_as_svg(): void
    {
        $svg = app(Google2FA::class)->getQRCodeInline(
            'SIP MEDIA',
            'admin@example.com',
            'JBSWY3DPEHPK3PXP',
        );

        $this->assertStringContainsString('<svg', $svg);
    }

    public function test_user_can_disable_two_factor_with_current_password(): void
    {
        $user = $this->twoFactorAdmin();

        $this->actingAs($user)
            ->delete(route('2fa.disable'), ['current_password' => 'password'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('2fa_verified');

        $this->assertNull($user->fresh()->google2fa_secret);
        $this->assertFalse($user->fresh()->google2fa_enabled);
    }

    private function twoFactorAdmin(?string $secret = null): User
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'google2fa_secret' => $secret ?? app(Google2FA::class)->generateSecretKey(),
            'google2fa_enabled' => true,
        ]);

        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }
}
