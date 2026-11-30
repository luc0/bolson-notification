<?php

namespace App\Domains\Members\Models;

use App\Domains\Members\Support\MemberAlias;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

/**
 * A member signs in with a passkey (huella), with phone and password, or both.
 * Members who signed up with a passkey have neither phone nor password: they're anonymous,
 * identified by a generated alias in `name` (MemberAlias), shown only in the profile.
 */
// Outside App\Models Laravel can't guess the factory name.
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::creating(fn (User $user) => $user->name ??= MemberAlias::generate());
    }

    /**
     * Finds a member by phone (as registered), alias or id: anonymous members have no phone.
     */
    public static function findByReference(string $reference): ?self
    {
        return self::where('phone', $reference)->orWhere('name', $reference)->first()
            ?? (ctype_digit($reference) ? self::find((int) $reference) : null);
    }

    public function isAdmin(): bool
    {
        return in_array($this->phone, config('app.admin_phones'), true);
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    public function canSignInWithPassword(): bool
    {
        return $this->phone !== null && $this->hasPassword();
    }

    /**
     * Without phone and password, the last passkey is the only way in: deleting it would lose the account.
     */
    public function canDeletePasskeys(): bool
    {
        return $this->canSignInWithPassword() || $this->passkeys()->count() > 1;
    }

    /**
     * How commands refer to the member: alias, id and phone if there is one. Not for the app's UI.
     */
    public function reference(): string
    {
        return trim("{$this->name} (#{$this->id}) {$this->phone}");
    }

    /**
     * Shown by the authenticator (keychain, password manager); the system shows the site apart.
     */
    public function getPasskeyDisplayName(): string
    {
        return $this->name;
    }

    public function getPasskeyUsername(): string
    {
        return $this->name;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_seen_at' => 'datetime',
        ];
    }
}
