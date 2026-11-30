<?php

namespace App\Domains\Members\Actions;

use Illuminate\Support\Carbon;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Passkeys;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * Registration options to sign up with a passkey (huella), before the member exists.
 *
 * The package only registers passkeys for a signed-in user, and its user handle is derived
 * from the user id. Here there is no user yet, so the handle is random: it's stored with the
 * passkey and checked against it on login, so it doesn't need to match the id later.
 */
class GenerateSignUpPasskeyOptions extends GenerateRegistrationOptions
{
    public function forNewMember(): PublicKeyCredentialCreationOptions
    {
        // Shown by the authenticator: the date tells apart two accounts on the same device.
        $accountName = config('app.name').' – cuenta del '.Carbon::now()->format('d/m/Y');

        return PublicKeyCredentialCreationOptions::create(
            rp: $this->relyingParty(),
            user: PublicKeyCredentialUserEntity::create(
                name: $accountName,
                id: bin2hex(random_bytes(32)),
                displayName: $accountName,
            ),
            challenge: random_bytes(32),
            pubKeyCredParams: $this->supportedAlgorithms(),
            authenticatorSelection: $this->authenticatorSelection(),
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            excludeCredentials: [],
            timeout: Passkeys::timeout(),
        );
    }
}
