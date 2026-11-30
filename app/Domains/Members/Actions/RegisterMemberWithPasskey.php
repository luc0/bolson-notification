<?php

namespace App\Domains\Members\Actions;

use App\Domains\Members\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;

/**
 * Creates an anonymous member (no phone or password, only the alias), signed in with the passkey (huella) just created,
 * and fires Registered (Subscriptions subscribes them, like RegisterMember).
 */
class RegisterMemberWithPasskey
{
    public function __construct(private StorePasskey $storePasskey) {}

    /**
     * @throws InvalidPasskeyException when the passkey is invalid or already registered (no member is created).
     */
    public function handle(string $alias, string $passkeyName, PublicKeyCredential $credential, PublicKeyCredentialCreationOptions $options): User
    {
        $user = DB::transaction(function () use ($alias, $passkeyName, $credential, $options) {
            $user = User::create(['name' => $alias]);
            ($this->storePasskey)($user, $passkeyName, $credential, $options);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
