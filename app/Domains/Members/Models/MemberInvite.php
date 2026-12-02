<?php

namespace App\Domains\Members\Models;

use App\Domains\Members\Support\MemberAlias;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Single-use link an admin sends to sign someone up (members:invite, ADR-007).
 * The alias is chosen when the invite is created, so the admin knows who will get it,
 * and it becomes the member's username. Only a hash of the token is stored.
 */
class MemberInvite extends Model
{
    protected $fillable = [
        'alias',
        'token',
        'expires_at',
        'used_at',
        'user_id',
    ];

    /**
     * @return array{0: self, 1: string} The invite and the plain token for the link (only known now).
     */
    public static function issue(): array
    {
        $token = Str::random(40);

        // Not one promised to another invite either.
        do {
            $alias = MemberAlias::generate();
        } while (self::where('alias', $alias)->exists());

        $invite = self::create([
            'alias' => $alias,
            'token' => self::hash($token),
            'expires_at' => now()->addDays(config('members.invite_days')),
        ]);

        return [$invite, $token];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('used_at')->where('expires_at', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeWithToken(Builder $query, string $token): void
    {
        $query->where('token', self::hash($token));
    }

    public static function findUsable(string $token): ?self
    {
        return self::usable()->withToken($token)->first();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
