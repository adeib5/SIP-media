<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MediaProfile;
use App\Models\RequirementMaster;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FALaravel\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_middleware_restricts_each_role_to_its_own_module(): void
    {
        $pendaftar = $this->userWithRole('pendaftar');
        $admin = $this->userWithRole('admin');
        $pimpinan = $this->userWithRole('pimpinan');

        $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('admin.submissions.index'))
            ->assertForbidden();

        $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('pimpinan.summary'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('pendaftar.submissions.index'))
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('admin.submissions.index'))
            ->assertForbidden();
    }

    public function test_submission_revision_and_rejection_require_notes_and_acceptance_creates_partnership(): void
    {
        Storage::fake('public');

        $pendaftar = $this->userWithRole('pendaftar');
        $admin = $this->userWithRole('admin');
        $pimpinan = $this->userWithRole('pimpinan');
        $profile = MediaProfile::create([
            'user_id' => $pendaftar->id,
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);
        $category = Category::create([
            'name' => 'Media Online',
            'slug' => 'media-online',
            'target_berita_bulanan' => 0,
            'is_active' => true,
        ]);
        $requirement = RequirementMaster::create([
            'nama_dokumen' => 'NIB',
            'tipe' => 'umum',
            'is_wajib' => true,
            'is_active' => true,
        ]);

        $submission = $this->submit($pendaftar, $category, $requirement, 2026);

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.submissions.verify', $submission), [
                'status' => 'revisi',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_admin');

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.submissions.verify', $submission), [
                'status' => 'revisi',
                'catatan_admin' => 'Mohon unggah ulang dokumen NIB.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'revisi');

        $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->post('/pendaftar/submissions/'.$submission->id.'/resubmit', [
                'documents' => [
                    $requirement->id => UploadedFile::fake()->create('nib-revisi.pdf', 100, 'application/pdf'),
                ],
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status', 'menunggu');

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.submissions.verify', $submission), [
                'status' => 'diterima',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'diterima')
            ->assertJsonPath('data.partnership.status_kerjasama', 'pending');

        $this->assertDatabaseHas('partnerships', [
            'submission_id' => $submission->id,
            'status_kerjasama' => 'pending',
        ]);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'submission.verified',
            'subject_id' => $submission->id,
        ]);
        Storage::disk('public')->assertExists($submission->fresh()->documents()->first()->file_path);

        $partnership = $submission->fresh()->partnership;

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.partnerships.status', $partnership), [
                'status_kerjasama' => 'selesai',
            ])
            ->assertStatus(409);

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.partnerships.status', $partnership), [
                'status_kerjasama' => 'berjalan',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_kerjasama', 'berjalan');

        $reportResponse = $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->postJson(route('pendaftar.monthly-reports.store'), [
                'partnership_id' => $partnership->id,
                'bulan' => 12,
                'tahun' => 2026,
                'judul_berita' => 'Kegiatan Media Contoh',
                'link_berita' => 'https://example.com/berita',
            ]);

        $reportResponse->assertCreated();

        $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->postJson(route('pendaftar.monthly-reports.store'), [
                'partnership_id' => $partnership->id,
                'bulan' => 12,
                'tahun' => 2026,
            ])
            ->assertStatus(409);

        $this->actingAs($pimpinan)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('pimpinan.summary'))
            ->assertOk()
            ->assertJsonPath('data.total_media_terdaftar', 1)
            ->assertJsonPath('data.kerja_sama_per_tahap.berjalan', 1);

        $this->actingAs($pimpinan)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('pimpinan.reports'))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($pimpinan)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('pimpinan.activity-logs'))
            ->assertOk()
            ->assertJsonFragment(['description' => 'submission.verified']);

        $rejectedSubmission = $this->submit($pendaftar, $category, $requirement, 2027);

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.submissions.verify', $rejectedSubmission), [
                'status' => 'ditolak',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_admin');

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('admin.submissions.verify', $rejectedSubmission), [
                'status' => 'ditolak',
                'catatan_admin' => 'Dokumen tidak memenuhi persyaratan.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'ditolak')
            ->assertJsonPath('data.catatan_admin', 'Dokumen tidak memenuhi persyaratan.');
    }

    public function test_admin_can_manage_master_data_and_agendas(): void
    {
        $admin = $this->userWithRole('admin');

        $categoryResponse = $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->postJson(route('admin.categories.store'), [
                'name' => 'Media Cetak',
                'slug' => 'media-cetak',
            ])
            ->assertCreated();

        $categoryId = $categoryResponse->json('data.id');

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->putJson(route('admin.categories.update', $categoryId), [
                'name' => 'Media Cetak Nasional',
                'slug' => 'media-cetak-nasional',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Media Cetak Nasional');

        $requirementResponse = $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->postJson(route('admin.requirements.store'), [
                'category_id' => $categoryId,
                'nama_dokumen' => 'NIB',
                'tipe' => 'umum',
                'is_wajib' => true,
                'is_active' => true,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->deleteJson(route('admin.requirements.destroy', $requirementResponse->json('data.id')))
            ->assertOk();

        $agendaResponse = $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->postJson(route('admin.agendas.store'), [
                'judul' => 'Sosialisasi SIP MEDIA',
                'deskripsi' => 'Agenda sosialisasi media.',
                'lokasi' => 'Bandar Lampung',
                'tanggal_kegiatan' => '2026-12-24 09:00:00',
            ])
            ->assertCreated();

        $agendaId = $agendaResponse->json('data.id');

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('admin.agendas.show', $agendaId))
            ->assertOk()
            ->assertJsonPath('data.judul', 'Sosialisasi SIP MEDIA');

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->deleteJson(route('admin.agendas.destroy', $agendaId))
            ->assertOk();

        $this->actingAs($admin)
            ->withSession(['2fa_verified' => true])
            ->deleteJson(route('admin.categories.destroy', $categoryId))
            ->assertOk();
    }

    public function test_media_profile_endpoint_only_updates_profile_fields(): void
    {
        $user = $this->userWithRole('pendaftar');
        $profile = MediaProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Lama',
            'nama_media' => 'Media Lama',
            'alamat' => 'Alamat Lama',
            'nama_direktur' => 'Direktur Lama',
            'nama_pic' => 'PIC Lama',
            'kontak_pic' => '081111111111',
        ]);

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->getJson(route('pendaftar.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.nama_media', 'Media Lama');

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->patchJson(route('pendaftar.profile.update'), [
                'nama_media' => 'Media Baru',
                'user_id' => 999,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_media', 'Media Baru');

        $this->assertSame($user->id, $profile->fresh()->user_id);
    }

    private function submit(
        User $pendaftar,
        Category $category,
        RequirementMaster $requirement,
        int $year,
    ): Submission {
        $response = $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->post('/pendaftar/submissions', [
                'category_id' => $category->id,
                'tahun_anggaran' => $year,
                'documents' => [
                    $requirement->id => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
                ],
            ], ['Accept' => 'application/json']);

        $response->assertCreated();

        return Submission::query()
            ->where('media_profile_id', $pendaftar->mediaProfile()->value('id'))
            ->where('category_id', $category->id)
            ->where('tahun_anggaran', $year)
            ->firstOrFail();
    }

    private function userWithRole(string $role): User
    {
        $roleModel = Role::findOrCreate($role, 'web');
        $user = User::factory()->create([
            'email' => "{$role}@example.com",
            'password' => 'password',
            'google2fa_secret' => app(Google2FA::class)->generateSecretKey(),
            'google2fa_enabled' => true,
        ]);
        $user->assignRole($roleModel);

        return $user;
    }
}
