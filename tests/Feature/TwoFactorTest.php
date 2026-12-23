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

    public function test_verified_admin_can_open_role_protected_dashboard(): void
    {
        $user = $this->twoFactorAdmin();

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertExactJson(['dashboard' => 'admin']);
    }

    public function test_valid_otp_verifies_session_and_redirects_by_role(): void
    {
        $user = $this->twoFactorAdmin();
        $code = app(Google2FA::class)->getCurrentOtp($user->google2fa_secret);

        $this->actingAs($user)
            ->post(route('2fa.verify.submit'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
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
