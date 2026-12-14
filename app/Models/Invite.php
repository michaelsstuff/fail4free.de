<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['email', 'token_hash', 'invited_by', 'expires_at', 'accepted_at'])]
class Invite extends Model
{
    use MassPrunable;

    /**
     * Unaccepted invites that expired over 30 days ago — keeps recently
     * expired ones around in the admin list so they can still be resent.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::whereNull('accepted_at')
            ->where('expires_at', '<=', now()->subDays(30));
    }
    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, $this>
     */
    public function invitedBy()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->isAccepted() && ! $this->isExpired();
    }

    /**
     * Create a new invite and return it alongside the plaintext token.
     * The plaintext token only ever exists here and in the sent mail —
     * only its hash is persisted.
     *
     * @return array{0: self, 1: string}
     */
    public static function issue(string $email, User $invitedBy, int $validDays = 14): array
    {
        $plainToken = Str::random(48);

        $invite = static::create([
            'email' => $email,
            'token_hash' => static::hashToken($plainToken),
            'invited_by' => $invitedBy->id,
            'expires_at' => now()->addDays($validDays),
        ]);

        return [$invite, $plainToken];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('token_hash', static::hashToken($token))->first();
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
