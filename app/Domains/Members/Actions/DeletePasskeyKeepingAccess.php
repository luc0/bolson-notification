<?php

namespace App\Domains\Members\Actions;

use App\Domains\Members\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\DeletePasskey;
use Laravel\Passkeys\Passkey;

/**
 * Deletes a passkey unless it's the member's only way in: without phone and password,
 * the last passkey can't be deleted (the account would be lost).
 */
class DeletePasskeyKeepingAccess extends DeletePasskey
{
    public function __invoke(Authenticatable $user, Passkey $passkey): void
    {
        /** @var User $user */
        if (! $user->canDeletePasskeys()) {
            throw ValidationException::withMessages([
                'passkey' => 'Es tu única forma de entrar: activá otro dispositivo antes de quitar este.',
            ]);
        }

        parent::__invoke($user, $passkey);
    }
}
