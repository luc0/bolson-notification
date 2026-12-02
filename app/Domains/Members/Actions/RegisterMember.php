<?php

namespace App\Domains\Members\Actions;

use App\Domains\Members\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Creates a member and fires Registered (Subscriptions subscribes them, see AppServiceProvider).
 * With a phone: the web registration and the admin's /registrar command on the Telegram bot.
 * With the alias as username: an invite (RedeemMemberInvite).
 */
class RegisterMember
{
    /**
     * @return array<int, string>
     */
    public static function phoneRules(): array
    {
        return ['required', 'string', 'max:20', 'unique:'.User::class];
    }

    /**
     * @throws ValidationException when the phone is invalid or already registered.
     */
    public function handle(string $phone, string $password): User
    {
        Validator::make(['phone' => $phone], ['phone' => self::phoneRules()])->validate();

        return $this->create(['phone' => $phone, 'password' => $password]);
    }

    public function withAlias(string $alias, string $password): User
    {
        return $this->create(['name' => $alias, 'password' => $password]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    private function create(array $attributes): User
    {
        $user = User::create($attributes);
        event(new Registered($user));

        return $user;
    }
}
