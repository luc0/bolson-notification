<?php

namespace App\Domains\Members\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

/**
 * A member signs in with a passkey (huella), with phone and password, or both.
 * Members who signed up with a passkey have neither phone nor password.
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

    /**
     * Finds a member by phone, as registered, or by id (members with a passkey may have no phone).
     */
    public static function findByPhoneOrId(string $phoneOrId): ?self
    {
        return self::where('phone', $phoneOrId)->first()
            ?? (ctype_digit($phoneOrId) ? self::find((int) $phoneOrId) : null);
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
     * How the member is shown in the app and in commands: the phone, or "Cuenta #id" without one.
     */
    public function displayName(): string
    {
        return $this->phone ?? "Cuenta #{$this->id}";
    }

    /**
     * Shown by the authenticator (keychain, password manager) for the passkeys added from the profile.
     */
    public function getPasskeyDisplayName(): string
    {
        return config('app.name').' – '.$this->displayName();
    }

    public function getPasskeyUsername(): string
    {
        return $this->displayName();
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
