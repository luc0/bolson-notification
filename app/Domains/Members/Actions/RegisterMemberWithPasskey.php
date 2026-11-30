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
 * Creates a member without phone or password, signed in only with the passkey (huella) just created,
 * and fires Registered (Subscriptions subscribes them, like RegisterMember).
 */
class RegisterMemberWithPasskey
{
    public function __construct(private StorePasskey $storePasskey) {}

    /**
     * @throws InvalidPasskeyException when the passkey is invalid or already registered (no member is created).
     */
    public function handle(string $passkeyName, PublicKeyCredential $credential, PublicKeyCredentialCreationOptions $options): User
    {
        $user = DB::transaction(function () use ($passkeyName, $credential, $options) {
            $user = User::create();
            ($this->storePasskey)($user, $passkeyName, $credential, $options);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
