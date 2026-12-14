<?php

namespace Tests\Feature\Admin;

use App\Mail\InviteMail;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InviteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get(route('admin.einladungen.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admins_are_forbidden(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)->get(route('admin.einladungen.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_send_an_invite(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.einladungen.store'), [
            'email' => 'friend@example.com',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('invites', ['email' => 'friend@example.com', 'invited_by' => $admin->id]);
        Mail::assertSent(InviteMail::class);
    }

    public function test_admin_can_revoke_a_pending_invite(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite] = Invite::issue('friend@example.com', $admin);

        $response = $this->actingAs($admin)->delete(route('admin.einladungen.destroy', $invite));

        $response->assertRedirect();
        $this->assertDatabaseMissing('invites', ['id' => $invite->id]);
    }

    public function test_accepted_invite_cannot_be_revoked(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite] = Invite::issue('friend@example.com', $admin);
        $invite->update(['accepted_at' => now()]);

        $response = $this->actingAs($admin)->delete(route('admin.einladungen.destroy', $invite));

        $response->assertStatus(400);
        $this->assertDatabaseHas('invites', ['id' => $invite->id]);
    }

    public function test_admin_can_resend_a_pending_invite(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);
        [$invite] = Invite::issue('friend@example.com', $admin);

        $response = $this->actingAs($admin)->post(route('admin.einladungen.resend', $invite));

        $response->assertRedirect();
        $this->assertDatabaseMissing('invites', ['id' => $invite->id]);
        $this->assertDatabaseHas('invites', ['email' => 'friend@example.com']);
        Mail::assertSent(InviteMail::class);
    }

    public function test_prune_removes_only_long_expired_unaccepted_invites(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        [$oldExpired] = Invite::issue('old@example.com', $admin);
        $oldExpired->update(['expires_at' => now()->subDays(31)]);

        [$recentExpired] = Invite::issue('recent@example.com', $admin);
        $recentExpired->update(['expires_at' => now()->subDays(2)]);

        [$oldAccepted] = Invite::issue('accepted@example.com', $admin);
        $oldAccepted->update(['expires_at' => now()->subDays(60), 'accepted_at' => now()->subDays(65)]);

        [$open] = Invite::issue('open@example.com', $admin);

        $this->artisan('model:prune')->assertSuccessful();

        $this->assertDatabaseMissing('invites', ['id' => $oldExpired->id]);
        $this->assertDatabaseHas('invites', ['id' => $recentExpired->id]);
        $this->assertDatabaseHas('invites', ['id' => $oldAccepted->id]);
        $this->assertDatabaseHas('invites', ['id' => $open->id]);
    }
}
