<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Members\Actions\GenerateSignUpPasskeyOptions;
use App\Domains\Members\Actions\RedeemMemberInvite;
use App\Domains\Members\Actions\RegisterMember;
use App\Domains\Members\Actions\RegisterMemberWithPasskey;
use App\Domains\Members\Models\MemberInvite;
use App\Domains\Members\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Sign up from an invite (members:invite, ADR-007): with a passkey, or with the invite's alias
 * as username and a password. Opening the link creates nothing (WhatsApp opens it for the preview).
 */
class MemberInviteController extends Controller
{
    public function show(string $token): View
    {
        return view('invites.show', ['invite' => MemberInvite::findUsable($token), 'token' => $token]);
    }

    public function store(Request $request, string $token, RedeemMemberInvite $redeem, RegisterMember $registerMember): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $redeem->handle($token, fn (string $alias) => $registerMember->withAlias($alias, $request->password));

        $this->signIn($request, $user, remember: false);

        return redirect()->route('rentals.index');
    }

    public function passkeyOptions(Request $request, string $token, GenerateSignUpPasskeyOptions $generate): JsonResponse
    {
        $invite = MemberInvite::findUsable($token) ?? throw RedeemMemberInvite::unusable();

        // The passkey is named after the invite's alias. Same session key as the package, so PasskeyRegistrationRequest reads it back.
        $options = $generate->forNewMember($invite->alias);
        $request->session()->put('passkey.registration_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function passkeyStore(PasskeyRegistrationRequest $request, string $token, RedeemMemberInvite $redeem, RegisterMemberWithPasskey $registerMember): JsonResponse
    {
        $options = $request->registrationOptions();
        $passkeyName = $request->string('name')->toString();

        $user = $redeem->handle(
            $token,
            fn (string $alias) => $registerMember->handle($alias, $passkeyName, $request->credential(), $options),
        );

        // Remembered, like the passkey sign-up: there's nothing to type again.
        $this->signIn($request, $user, remember: true);

        return response()->json(['redirect' => route('rentals.index')]);
    }

    private function signIn(Request $request, User $user, bool $remember): void
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
    }
}
