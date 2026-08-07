<?php

namespace Tests\Feature\Admin;

use App\Models\Link;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_are_forbidden(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get(route('admin.verbindungen.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_create_a_link(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.verbindungen.store'), [
            'type' => 'discord',
            'label' => 'Discord',
            'value' => 'https://discord.gg/example',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('links', ['label' => 'Discord', 'value' => 'https://discord.gg/example']);
    }

    public function test_admin_can_update_a_link(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $link = Link::create(['type' => 'teamspeak', 'label' => 'TS', 'value' => 'ts.example.com']);

        $response = $this->actingAs($admin)->patch(route('admin.verbindungen.update', $link), [
            'type' => 'teamspeak',
            'label' => 'TS aktualisiert',
            'value' => 'ts2.example.com',
        ]);

        $response->assertRedirect();
        $this->assertSame('TS aktualisiert', $link->fresh()->label);
    }

    public function test_admin_can_delete_a_link(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $link = Link::create(['type' => 'other', 'label' => 'Sonstiges', 'value' => 'x']);

        $response = $this->actingAs($admin)->delete(route('admin.verbindungen.destroy', $link));

        $response->assertRedirect();
        $this->assertDatabaseMissing('links', ['id' => $link->id]);
    }
}
