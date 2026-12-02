<?php

use App\Domains\Members\Actions\RedeemMemberInvite;
use App\Domains\Members\Actions\RegisterMemberWithPasskey;
use App\Domains\Members\Models\MemberInvite;
use App\Domains\Members\Models\User;
use App\Domains\Subscriptions\Models\Subscriber;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Passkey;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

/*
| Invites (members:invite, ADR-007). Like PasskeyTest, the WebAuthn ceremony is faked:
| the passkey path is tested through RedeemMemberInvite with StorePasskey mocked.
*/

function issueInvite(): array
{
    return MemberInvite::issue();
}

test('the command prints a link with the alias the member will get', function () {
    $this->artisan('members:invite')
        ->expectsOutputToContain('Invite for ')
        ->expectsOutputToContain('/invitacion/')
        ->assertSuccessful();

    $invite = MemberInvite::sole();
    expect($invite->alias)->toMatch('/^\p{L}+ \d{4}$/u')
        ->and($invite->expires_at->isSameDay(now()->addDays(7)))->toBeTrue()
        ->and(strlen($invite->token))->toBe(64);
});

test('opening the link creates nothing and shows the alias and both ways to sign up', function () {
    [$invite, $token] = issueInvite();

    $this->get("/invitacion/{$token}")->assertOk()
        ->assertSeeInOrder(['Te invitaron', $invite->alias, 'Crear cuenta con un toque', 'o con usuario y clave', 'autocomplete="username"']);

    expect(User::count())->toBe(0);
});

test('a used, expired or unknown link says it no longer works', function () {
    [$used, $usedToken] = issueInvite();
    $used->update(['used_at' => now()]);
    [$expired, $expiredToken] = issueInvite();
    $expired->update(['expires_at' => now()->subMinute()]);

    foreach ([$usedToken, $expiredToken, 'unknown'] as $token) {
        $this->get("/invitacion/{$token}")->assertOk()->assertSee('Esta invitación ya no sirve')->assertDontSee('Crear cuenta');
    }
});

test('signing up with a password creates a subscribed member whose username is the alias', function () {
    [$invite, $token] = issueInvite();

    $this->post("/invitacion/{$token}", ['password' => 'secreta123', 'password_confirmation' => 'secreta123'])
        ->assertRedirect(route('rentals.index'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe($invite->alias)
        ->and($user->phone)->toBeNull()
        ->and(Subscriber::forUser($user)->isActive())->toBeTrue()
        ->and($invite->refresh()->used_at)->not->toBeNull()
        ->and($invite->user_id)->toBe($user->id);

    auth()->logout();
    $this->post('/login', ['login' => $invite->alias, 'password' => 'secreta123']);
    $this->assertAuthenticatedAs($user);
});

test('an invite signs up one member only', function () {
    [, $token] = issueInvite();
    $this->post("/invitacion/{$token}", ['password' => 'secreta123', 'password_confirmation' => 'secreta123']);
    auth()->logout();

    $this->post("/invitacion/{$token}", ['password' => 'otra12345', 'password_confirmation' => 'otra12345'])
        ->assertSessionHasErrors('invite');

    expect(User::count())->toBe(1);
});

test('an expired invite signs up no one', function () {
    [$invite, $token] = issueInvite();
    $invite->update(['expires_at' => now()->subMinute()]);

    $this->post("/invitacion/{$token}", ['password' => 'secreta123', 'password_confirmation' => 'secreta123'])
        ->assertSessionHasErrors('invite');

    expect(User::count())->toBe(0);
});

test('passkey options are named after the invite alias', function () {
    [$invite, $token] = issueInvite();

    $options = $this->get("/invitacion/{$token}/passkey/options")->assertOk()->json('options');

    expect($options['user']['name'])->toBe($invite->alias)
        ->and($options['authenticatorSelection']['residentKey'])->toBe('required');
});

test('passkey options of an unusable invite say so', function () {
    $this->getJson('/invitacion/unknown/passkey/options')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Esta invitación ya se usó o se venció. Pedile otra a quien te la mandó.');
});

test('signing up with a passkey uses the invite', function () {
    app()->instance(StorePasskey::class, new class extends StorePasskey
    {
        public function __invoke($user, string $name, PublicKeyCredential $credential, PublicKeyCredentialCreationOptions $options): Passkey
        {
            return $user->passkeys()->create(['name' => $name, 'credential_id' => 'credential-1', 'credential' => []]);
        }
    });
    [$invite, $token] = issueInvite();
    $options = PublicKeyCredentialCreationOptions::create(
        rp: PublicKeyCredentialRpEntity::create('localhost', 'localhost'),
        user: PublicKeyCredentialUserEntity::create($invite->alias, bin2hex(random_bytes(32)), $invite->alias),
        challenge: random_bytes(32),
    );

    $user = app(RedeemMemberInvite::class)->handle(
        $token,
        fn (string $alias) => app(RegisterMemberWithPasskey::class)->handle($alias, 'iPhone', Mockery::mock(PublicKeyCredential::class), $options),
    );

    expect($user->name)->toBe($invite->alias)
        ->and($user->password)->toBeNull()
        ->and($user->passkeys()->count())->toBe(1)
        ->and(Subscriber::forUser($user)->isActive())->toBeTrue()
        ->and($invite->refresh()->user_id)->toBe($user->id);
});

test('if signing up fails the invite can still be used', function () {
    [$invite, $token] = issueInvite();

    expect(fn () => app(RedeemMemberInvite::class)->handle($token, fn () => throw new RuntimeException('passkey failed')))
        ->toThrow(RuntimeException::class);

    expect($invite->refresh()->used_at)->toBeNull()
        ->and(MemberInvite::findUsable($token))->not->toBeNull();
});

test('signed-in members are sent home from an invite', function () {
    [, $token] = issueInvite();

    $this->actingAs(User::factory()->create())->get("/invitacion/{$token}")->assertRedirect();
});
