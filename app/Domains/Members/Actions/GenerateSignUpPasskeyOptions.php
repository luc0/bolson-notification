<?php

namespace App\Domains\Members\Actions;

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
    /**
     * @param  string  $alias  The alias the member will get (MemberAlias): it names the passkey in the authenticator.
     */
    public function forNewMember(string $alias): PublicKeyCredentialCreationOptions
    {
        return PublicKeyCredentialCreationOptions::create(
            rp: $this->relyingParty(),
            user: PublicKeyCredentialUserEntity::create(
                name: $alias,
                id: bin2hex(random_bytes(32)),
                displayName: $alias,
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
