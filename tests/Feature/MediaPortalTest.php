<?php

namespace Tests\Feature;

use Tests\TestCase;

class MediaPortalTest extends TestCase
{
    public function test_each_media_portal_shows_its_own_requirements_and_mou_details(): void
    {
        $portals = config('media_portals.portals');

        foreach ($portals as $slug => $portal) {
            $response = $this->get(route('media.portal', ['media' => $slug]));

            $response
                ->assertOk()
                ->assertSee($portal['title'])
                ->assertSee($portal['mou']['title'])
                ->assertSee(count($portal['requirements']).' Dokumen')
                ->assertSee('Daftar Akun')
                ->assertSee(route('documents.show'), false)
                ->assertSee('Format Surat & MOU')
                ->assertSee('class="portal-back-button"', false)
                ->assertSee('aria-label="Kembali ke halaman utama"', false)
                ->assertDontSee('Ganti Jenis Media')
                ->assertDontSee('href="#general-requirements"')
                ->assertDontSee('href="#special-requirements"')
                ->assertDontSee('href="#mou"')
                ->assertDontSee('Masuk Portal '.$portal['name'])
                ->assertDontSee('Daftar Akun Baru');

            foreach ($portal['requirements'] as $requirement) {
                $response->assertSee($requirement['code']);
            }

            foreach (config('media_portals.common_requirements') as $requirement) {
                $response->assertSee($requirement['title']);
            }
        }
    }

    public function test_portal_auth_links_open_category_specific_forms(): void
    {
        $this->get(route('login.page', ['media' => 'streaming']))
            ->assertOk()
            ->assertSee('Masuk ke SIP MEDIA')
            ->assertSee('Media Streaming');

        $this->get(route('register.page', ['media' => 'media-cetak']))
            ->assertOk()
            ->assertSee('Buat Akun Media Partner')
            ->assertSee('Media Cetak');
    }

    public function test_unknown_media_portal_is_not_found(): void
    {
        $this->get('/portal/tidak-tersedia')->assertNotFound();
        $this->get('/daftar/tidak-tersedia')->assertNotFound();
        $this->get('/login?media[]=online-siber')->assertNotFound();
    }
}
