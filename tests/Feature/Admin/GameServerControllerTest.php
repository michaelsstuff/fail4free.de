<?php

namespace Tests\Feature\Admin;

use App\Models\GameServer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GameServerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_are_forbidden(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get(route('admin.server.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_create_a_server_with_an_encrypted_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.server.store'), [
            'name' => 'Survival',
            'game' => 'Minecraft',
            'host' => 'mc.example.com',
            'port' => 25565,
            'password' => 'geheim',
            'is_active' => '1',
        ]);

        $response->assertRedirect();

        $server = GameServer::firstOrFail();
        $this->assertSame('Survival', $server->name);
        $this->assertSame('geheim', $server->password);
        $this->assertTrue($server->is_active);

        $rawPassword = DB::table('game_servers')->value('password');
        $this->assertNotSame('geheim', $rawPassword);
    }

    public function test_admin_can_deactivate_a_server(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $server = GameServer::create(['name' => 'S', 'game' => 'G', 'host' => 'h', 'is_active' => true]);

        $response = $this->actingAs($admin)->patch(route('admin.server.update', $server), [
            'name' => 'S',
            'game' => 'G',
            'host' => 'h',
        ]);

        $response->assertRedirect();
        $this->assertFalse($server->fresh()->is_active);
    }

    public function test_admin_can_delete_a_server(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $server = GameServer::create(['name' => 'S', 'game' => 'G', 'host' => 'h']);

        $response = $this->actingAs($admin)->delete(route('admin.server.destroy', $server));

        $response->assertRedirect();
        $this->assertDatabaseMissing('game_servers', ['id' => $server->id]);
    }
}
