<?php

namespace App\Http\Controllers;

use App\Domains\Members\Models\User;
use App\Domains\Subscriptions\Models\Subscriber;
use App\Http\Requests\ProfileUpdateRequest;
use App\Integrations\Telegram\TelegramClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, TelegramClient $telegram): View
    {
        $user = $request->user();
        $subscriber = Subscriber::forUser($user);

        return view('profile.edit', [
            'user' => $user,
            'passkeys' => $user->passkeys()->latest()->get(),
            'canDeletePasskeys' => $user->canDeletePasskeys(),
            'subscriber' => $subscriber,
            'telegramLink' => $telegram->isConfigured() ? $telegram->startLink($subscriber->telegramLinkToken()) : null,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        $this->ensureDeletionIsConfirmed($request, $user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * With a password, the member types it. Without one (signed up with a passkey), the page
     * confirms with the passkey first (laravel/passkeys' /passkeys/confirm marks the session).
     *
     * @throws ValidationException
     */
    private function ensureDeletionIsConfirmed(Request $request, User $user): void
    {
        if ($user->hasPassword()) {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);

            return;
        }

        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
        $isRecentlyConfirmed = Date::now()->unix() - $confirmedAt < config('auth.password_timeout');
        if ($isRecentlyConfirmed) {
            return;
        }

        throw ValidationException::withMessages(['password' => 'Confirmá con tu huella para borrar la cuenta.'])
            ->errorBag('userDeletion');
    }
}
