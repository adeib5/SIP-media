<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_registration_creates_user_profile_and_pendaftar_role(): void
    {
        Role::findOrCreate('pendaftar', 'web');

        $response = $this->postJson(route('register'), [
            'name' => 'Media Contoh',
            'email' => 'media@example.com',
            'password' => 'media-password',
            'password_confirmation' => 'media-password',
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
            ->assertJsonPath('redirect', route('pendaftar.dashboard'));

        $user = User::where('email', 'media@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('pendaftar'));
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

    public function test_login_without_two_factor_returns_role_dashboard(): void
    {
        $user = $this->userWithRole('pimpinan');

        $this->postJson(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('two_factor_required', false)
            ->assertJsonPath('redirect', route('pimpinan.dashboard'));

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
}
