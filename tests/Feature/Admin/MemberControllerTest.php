<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_are_forbidden(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get(route('admin.mitglieder.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_promote_a_member(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $response = $this->actingAs($admin)->patch(route('admin.mitglieder.update', $member), [
            'is_admin' => '1',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertTrue($member->fresh()->is_admin);
    }

    public function test_admin_can_deactivate_a_member(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $response = $this->actingAs($admin)->patch(route('admin.mitglieder.update', $member), [
            'is_active' => '0',
        ]);

        $response->assertRedirect();
        $this->assertFalse($member->fresh()->is_active);
    }

    public function test_admin_cannot_edit_themselves(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        $response = $this->actingAs($admin)->patch(route('admin.mitglieder.update', $admin), [
            'is_admin' => '0',
            'is_active' => '0',
        ]);

        $response->assertRedirect();
        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_deactivated_users_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false, 'password' => 'password']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_deactivated_users_with_active_session_are_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $response = $this->actingAs($user)->get(route('start'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
