<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MediaProfile;
use App\Models\RequirementMaster;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FALaravel\Google2FA;
use Spatie\Activitylog\Models\Activity as ActivityLog;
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

    public function test_verified_pendaftar_can_open_all_online_siber_portal_pages(): void
    {
        $this->seed(MasterDataSeeder::class);

        $pendaftar = $this->userWithRole('pendaftar');
        MediaProfile::create([
            'user_id' => $pendaftar->id,
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);

        foreach ([
            'pendaftar.dashboard',
            'pendaftar.profile.page',
            'pendaftar.submissions.page',
            'pendaftar.submissions.confirmation',
            'pendaftar.repairs.page',
            'pendaftar.agenda.page',
            'pendaftar.notifications.page',
            'pendaftar.faq.page',
            'pendaftar.account.page',
        ] as $routeName) {
            $this->actingAs($pendaftar)
                ->withSession(['2fa_verified' => true])
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_member_sidebar_groups_navigation_and_shows_live_counts(): void
    {
        $pendaftar = $this->userWithRole('pendaftar');
        MediaProfile::create([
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

        $this->submit($pendaftar, $category, $requirement, now()->year);
        $revision = $this->submit($pendaftar, $category, $requirement, now()->year + 1);
        $revision->update(['status' => 'revisi']);

        $activityCount = ActivityLog::query()
            ->where('causer_type', $pendaftar::class)
            ->where('causer_id', $pendaftar->id)
            ->count();

        $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true])
            ->get(route('pendaftar.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'UTAMA',
                'Dashboard',
                'Profil Perusahaan',
                'Pengajuan Kerjasama',
                'Perbaikan & Riwayat',
                'MITRA AKTIF',
                'Agenda & Bukti Tayang',
                'Notifikasi',
                'BANTUAN',
                'FAQ & Bantuan',
            ])
            ->assertSee('<span class="member-nav-count">2</span>', false)
            ->assertSee('<span class="member-nav-count">1</span>', false)
            ->assertSee('<span class="member-nav-count">'.$activityCount.'</span>', false)
            ->assertSee('<div class="member-user-mini">', false)
            ->assertDontSee('<a class="member-user-mini" href=', false)
            ->assertSee('Google Auth 2FA Aktif');
    }

    public function test_member_portal_content_matches_each_selected_media_type(): void
    {
        $this->seed(MasterDataSeeder::class);

        $pendaftar = $this->userWithRole('pendaftar');
        MediaProfile::create([
            'user_id' => $pendaftar->id,
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);

        foreach (config('media_portals.portals') as $slug => $portal) {
            $session = [
                '2fa_verified' => true,
                'selected_media_portal' => $slug,
            ];

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.dashboard'))
                ->assertOk()
                ->assertSee($slug === 'streaming' ? 'Dashboard Streaming' : 'Dashboard '.$portal['name'])
                ->assertSee('Checklist Persyaratan Khusus — '.$portal['name'])
                ->assertSee('Belum diunggah');

            $profileResponse = $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.profile.page'))
                ->assertOk()
                ->assertSee($portal['qualification'][2]['value']);

            if ($slug === 'streaming') {
                $profileResponse
                    ->assertSee('Ringkasan Kanal & Performa Live')
                    ->assertSee('Media Streaming')
                    ->assertSee('Media Contoh')
                    ->assertSee('Subscriber / Pengikut')
                    ->assertSee('Belum diisi');
            } else {
                $profileResponse
                    ->assertSee($portal['qualification'][1]['value'])
                    ->assertSee('Data kategori terikat');
            }

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.submissions.page'))
                ->assertOk()
                ->assertSee('Persyaratan Khusus — '.$portal['name'])
                ->assertSee($portal['requirements'][0]['title']);

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.agenda.page'))
                ->assertOk()
                ->assertSee($portal['qualification'][2]['value']);

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.faq.page'))
                ->assertOk()
                ->assertSee('Apa persyaratan khusus '.$portal['name'].' di Diskominfo Kota Bandar Lampung?')
                ->assertSee('Semua Topik')
                ->assertSee('Akun & 2FA')
                ->assertSee('Syarat Khusus')
                ->assertSee('Revisi & MOU')
                ->assertSee('Ringkasan Kriteria 5 Kategori Media')
                ->assertSee('Helpdesk Diskominfo Kota Bandar Lampung');
        }
    }

    public function test_submission_wizard_accepts_configured_documents_for_each_media_portal(): void
    {
        Storage::fake('public');
        $this->seed(MasterDataSeeder::class);

        $pendaftar = $this->userWithRole('pendaftar');
        MediaProfile::create([
            'user_id' => $pendaftar->id,
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);

        foreach (config('media_portals.portals') as $portalSlug => $portal) {
            $session = [
                '2fa_verified' => true,
                'selected_media_portal' => $portalSlug,
            ];
            $category = Category::query()
                ->where('slug', $portal['category_slug'])
                ->firstOrFail();

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.submissions.page'))
                ->assertOk()
                ->assertSee('Pilih Kategori')
                ->assertSee('Persyaratan Umum')
                ->assertSee('Persyaratan Khusus — '.$portal['name'])
                ->assertSee($portal['requirements'][0]['title']);

            $requirements = RequirementMaster::query()
                ->where('is_active', true)
                ->where(function ($query) use ($category): void {
                    $query->whereNull('category_id')
                        ->orWhere('category_id', $category->id);
                })
                ->get();
            $requiredRequirements = $requirements->where('is_wajib', true);
            $documents = [];

            foreach ($requiredRequirements as $requirement) {
                $documents[$requirement->id] = UploadedFile::fake()->create(
                    "requirement-{$requirement->id}.pdf",
                    100,
                    'application/pdf',
                );
            }

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->post(route('pendaftar.submissions.store'), [
                    'category_id' => $category->id,
                    'tahun_anggaran' => now()->year,
                    'documents' => $documents,
                ], ['Accept' => 'application/json'])
                ->assertCreated()
                ->assertJsonPath('data.category.slug', $category->slug);

            $this->actingAs($pendaftar)
                ->withSession($session)
                ->get(route('pendaftar.dashboard'))
                ->assertOk()
                ->assertSee('Checklist Persyaratan Khusus — '.$portal['name'])
                ->assertSee('Menunggu verifikasi')
                ->assertSee('Berkas tersimpan dan menunggu pemeriksaan.');
        }

        $this->assertDatabaseCount('submissions', count(config('media_portals.portals')));
    }

    public function test_optional_requirement_can_be_marked_not_applicable_with_a_reason(): void
    {
        Storage::fake('public');
        $this->seed(MasterDataSeeder::class);

        $pendaftar = $this->userWithRole('pendaftar');
        MediaProfile::create([
            'user_id' => $pendaftar->id,
            'nama_perusahaan' => 'PT Media Contoh',
            'nama_media' => 'Media Contoh',
            'alamat' => 'Bandar Lampung',
            'nama_direktur' => 'Direktur Contoh',
            'nama_pic' => 'PIC Contoh',
            'kontak_pic' => '081234567890',
        ]);
        $category = Category::query()->where('slug', 'media-cetak')->firstOrFail();
        $requirements = RequirementMaster::query()
            ->where('is_active', true)
            ->where(function ($query) use ($category): void {
                $query->whereNull('category_id')
                    ->orWhere('category_id', $category->id);
            })
            ->get();
        $requiredRequirements = $requirements->where('is_wajib', true);
        $optionalRequirement = $requirements->first(
            fn (RequirementMaster $requirement): bool => ! $requirement->is_wajib
                && $requirement->bisa_tidak_berlaku,
        );
        $this->assertInstanceOf(RequirementMaster::class, $optionalRequirement);
        $documents = [];

        foreach ($requiredRequirements as $requirement) {
            $documents[$requirement->id] = UploadedFile::fake()->create(
                "requirement-{$requirement->id}.pdf",
                100,
                'application/pdf',
            );
        }

        $session = ['2fa_verified' => true, 'selected_media_portal' => 'media-cetak'];
        $this->actingAs($pendaftar)
            ->withSession($session)
            ->post(route('pendaftar.submissions.store'), [
                'category_id' => $category->id,
                'tahun_anggaran' => now()->year,
                'documents' => $documents,
                'not_applicable' => [$optionalRequirement->id => '1'],
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("not_applicable_reasons.{$optionalRequirement->id}");

        $requiredToOmit = $requiredRequirements->first();
        $documentsWithoutRequired = array_diff_key($documents, [$requiredToOmit->id => true]);
        $this->actingAs($pendaftar)
            ->withSession($session)
            ->post(route('pendaftar.submissions.store'), [
                'category_id' => $category->id,
                'tahun_anggaran' => now()->year,
                'documents' => $documentsWithoutRequired,
                'not_applicable' => [$requiredToOmit->id => '1'],
                'not_applicable_reasons' => [$requiredToOmit->id => 'Persyaratan ini tidak digunakan.'],
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('not_applicable');

        $response = $this->actingAs($pendaftar)
            ->withSession($session)
            ->post(route('pendaftar.submissions.store'), [
                'category_id' => $category->id,
                'tahun_anggaran' => now()->year,
                'documents' => $documents,
                'not_applicable' => [$optionalRequirement->id => '1'],
                'not_applicable_reasons' => [$optionalRequirement->id => 'Dokumen ini tidak relevan untuk penerbit kami.'],
            ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $this->assertSame(
            'Dokumen ini tidak relevan untuk penerbit kami.',
            collect($response->json('data.documents'))
                ->firstWhere('requirement_master_id', $optionalRequirement->id)['alasan_tidak_berlaku'],
        );
        $this->assertDatabaseHas('submission_documents', [
            'submission_id' => $response->json('data.id'),
            'requirement_master_id' => $optionalRequirement->id,
            'file_path' => null,
            'alasan_tidak_berlaku' => 'Dokumen ini tidak relevan untuk penerbit kami.',
        ]);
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
        $this->assertDatabaseHas('submission_documents', [
            'submission_id' => $submission->id,
            'requirement_master_id' => $requirement->id,
            'status_dokumen' => 'valid',
            'verified_by' => $admin->id,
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

        $this->actingAs($pendaftar)
            ->withSession(['2fa_verified' => true, 'selected_media_portal' => 'online-siber'])
            ->get(route('pendaftar.dashboard'))
            ->assertOk()
            ->assertSee('Mitra Aktif')
            ->assertSee('Kelola Bukti Tayang');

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
