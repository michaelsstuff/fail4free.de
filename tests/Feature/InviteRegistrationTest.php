<?php

namespace Tests\Feature;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InviteRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_form_renders_for_a_usable_invite(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite, $token] = Invite::issue('friend@example.com', $admin);

        $response = $this->get(route('einladung.zeigen', $token));

        $response->assertOk();
        $response->assertSee('friend@example.com');
    }

    public function test_unknown_token_is_rejected(): void
    {
        $response = $this->get(route('einladung.zeigen', Str::random(48)));

        $response->assertNotFound();
    }

    public function test_expired_invite_is_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite, $token] = Invite::issue('friend@example.com', $admin);
        $invite->update(['expires_at' => now()->subDay()]);

        $response = $this->get(route('einladung.zeigen', $token));

        $response->assertNotFound();
    }

    public function test_user_can_register_via_invite_and_is_logged_in(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite, $token] = Invite::issue('friend@example.com', $admin);

        $response = $this->post(route('einladung.registrieren', $token), [
            'name' => 'Friend',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('start', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'friend@example.com')->firstOrFail();
        $this->assertSame('Friend', $user->name);
        $this->assertSame($admin->id, $user->invited_by);
        $this->assertFalse($user->is_admin);

        $this->assertNotNull($invite->fresh()->accepted_at);
    }

    public function test_accepted_invite_cannot_be_reused(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite, $token] = Invite::issue('friend@example.com', $admin);

        $this->post(route('einladung.registrieren', $token), [
            'name' => 'Friend',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->post('/logout');

        $response = $this->post(route('einladung.registrieren', $token), [
            'name' => 'Someone Else',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertNotFound();
        $this->assertSame(1, User::where('email', 'friend@example.com')->count());
    }

    public function test_registration_ignores_a_posted_email_and_uses_the_invited_address(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        [$invite, $token] = Invite::issue('friend@example.com', $admin);

        $this->post(route('einladung.registrieren', $token), [
            'name' => 'Friend',
            'email' => 'attacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'friend@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);
    }
}
