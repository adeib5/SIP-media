<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Pilih Jenis Media Anda Sebelum Login')
            ->assertSee(route('media.portal', ['media' => 'online-siber']), false)
            ->assertDontSee('Portal Admin / Verifikator & Pimpinan');

        $this->get('/portal-admin')->assertNotFound();
    }

    public function test_landing_page_secondary_destinations_open_temporary_placeholder_pages(): void
    {
        foreach ([
            route('guide.show'),
            route('documents.show'),
        ] as $destination) {
            $this->get($destination)
                ->assertOk()
                ->assertSee('Halaman ini akan dilengkapi pada tahap pengembangan berikutnya.');
        }
    }
}
