<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Members\Actions\GenerateSignUpPasskeyOptions;
use App\Domains\Members\Actions\RegisterMemberWithPasskey;
use App\Domains\Members\Support\MemberAlias;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Sign up with a passkey (huella): no phone or password. The package only covers
 * signed-in users (adding a passkey from the profile), so the guest flow lives here.
 */
class PasskeyRegisteredUserController extends Controller
{
    public function options(Request $request, GenerateSignUpPasskeyOptions $generate): JsonResponse
    {
        // The alias is chosen now because the passkey is named after it; store() reads it back from the options.
        $options = $generate->forNewMember(MemberAlias::generate());

        // Same session key as the package, so PasskeyRegistrationRequest can read it back.
        $request->session()->put('passkey.registration_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(PasskeyRegistrationRequest $request, RegisterMemberWithPasskey $registerMember): JsonResponse
    {
        $options = $request->registrationOptions();

        $user = $registerMember->handle(
            $options->user->name,
            $request->string('name')->toString(),
            $request->credential(),
            $options,
        );

        // Remembered: with a passkey there's nothing to type again, and the PWA should stay signed in.
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->json(['redirect' => route('rentals.index')]);
    }
}
