<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoliturTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_include_noindex_and_no_external_font_cdn(): void
    {
        $user = User::factory()->create();

        foreach ([
            $this->get('/'),
            $this->get('/login'),
            $this->actingAs($user)->get('/start'),
        ] as $response) {
            $response->assertOk();
            $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
            $response->assertDontSee('fonts.bunny.net', false);
        }
    }

    public function test_landing_page_links_authenticated_users_to_start(): void
    {
        $this->get('/')->assertOk()->assertSee('Anmelden');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('Zum Startbereich');
    }

    public function test_custom_german_404_and_403_error_pages_are_rendered(): void
    {
        $notFound = $this->get('/diese-seite-gibt-es-nicht');
        $notFound->assertNotFound();
        $notFound->assertSee('Seite nicht gefunden');
        $notFound->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $member = User::factory()->create(['is_admin' => false]);
        $forbidden = $this->actingAs($member)->get(route('admin.mitglieder.index'));
        $forbidden->assertForbidden();
        $forbidden->assertSee('Kein Zugriff');
    }

    public function test_pages_include_dark_mode_system_detection_and_toggle(): void
    {
        $user = User::factory()->create();

        foreach ([
            $this->get('/'),
            $this->get('/login'),
            $this->actingAs($user)->get('/start'),
        ] as $response) {
            $response->assertOk();
            $response->assertSee('prefers-color-scheme: dark', false);
            $response->assertSee('$store.theme.toggle()', false);
        }
    }
}
