<?php

use App\Domains\Members\Actions\RegisterMemberWithPasskey;
use App\Domains\Members\Models\User;
use App\Domains\Subscriptions\Models\Subscriber;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Passkey;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

/*
| Passkeys (huella). A real WebAuthn ceremony needs a browser authenticator, so the passkey
| itself is faked (StorePasskey mocked, placeholder credentials in UserFactory::withPasskey()).
| The ceremony is tested by hand on phones (docs/todo.md).
*/

function fakeStorePasskey(): void
{
    app()->instance(StorePasskey::class, new class extends StorePasskey
    {
        public function __invoke($user, string $name, PublicKeyCredential $credential, PublicKeyCredentialCreationOptions $options): Passkey
        {
            return $user->passkeys()->create(['name' => $name, 'credential_id' => 'credential-1', 'credential' => []]);
        }
    });
}

function signUpWithPasskey(): User
{
    $options = PublicKeyCredentialCreationOptions::create(
        rp: PublicKeyCredentialRpEntity::create('localhost', 'localhost'),
        user: PublicKeyCredentialUserEntity::create('Coihue 4821', bin2hex(random_bytes(32)), 'Coihue 4821'),
        challenge: random_bytes(32),
    );

    return app(RegisterMemberWithPasskey::class)->handle('Coihue 4821', 'iPhone', Mockery::mock(PublicKeyCredential::class), $options);
}

test('login and register pages offer signing in with a touch first', function () {
    $this->get('/login')->assertOk()->assertSeeInOrder(['Entrar con un toque', 'Tu huella no sale del celu', 'llave de acceso', 'o con usuario y clave', 'Usuario o celular']);
    $this->get('/register')->assertOk()->assertSeeInOrder(['Crear cuenta con un toque', 'no te pedimos ningún dato personal', 'llave de acceso', 'phone']);
});

test('sign-up options ask for a discoverable passkey with a new random handle each time', function () {
    $first = $this->get('/register/passkey/options')->assertOk()->json('options');
    $second = $this->get('/register/passkey/options')->json('options');

    expect($first['authenticatorSelection']['residentKey'])->toBe('required')
        ->and($first['authenticatorSelection']['userVerification'])->toBe('required')
        ->and($first['user']['name'])->toMatch('/^\p{L}+ \d{4}$/u')
        ->and($first['user']['displayName'])->toBe($first['user']['name'])
        ->and($first['user']['id'])->not->toBe($second['user']['id'])
        ->and($first['excludeCredentials'] ?? [])->toBe([]);
    $this->assertNotNull(session('passkey.registration_options'));
});

test('sign-up options are only for guests', function () {
    $this->actingAs(User::factory()->create())
        ->get('/register/passkey/options')
        ->assertRedirect();
});

test('signing up with a passkey creates a subscribed member without phone or password', function () {
    fakeStorePasskey();

    $user = signUpWithPasskey();

    expect($user->phone)->toBeNull()
        ->and($user->password)->toBeNull()
        ->and($user->name)->toBe('Coihue 4821')
        ->and($user->passkeys()->pluck('name')->all())->toBe(['iPhone'])
        ->and(Subscriber::forUser($user)->isActive())->toBeTrue();
});

test('an invalid passkey creates no member', function () {
    app()->instance(StorePasskey::class, new class extends StorePasskey
    {
        public function __invoke($user, string $name, PublicKeyCredential $credential, PublicKeyCredentialCreationOptions $options): Passkey
        {
            throw InvalidPasskeyException::make();
        }
    });

    expect(fn () => signUpWithPasskey())->toThrow(InvalidPasskeyException::class);
    expect(User::count())->toBe(0)
        ->and(Subscriber::count())->toBe(0);
});

test('saving the passkey of a new member needs the options from the same session', function () {
    $this->postJson('/register/passkey', [
        'name' => 'iPhone',
        'credential' => ['id' => 'x', 'rawId' => 'x', 'type' => 'public-key', 'response' => ['clientDataJSON' => 'x']],
    ])->assertUnprocessable();

    expect(User::count())->toBe(0);
});

test('every member gets a unique anonymous alias', function () {
    $users = User::factory()->count(20)->create();

    expect($users->pluck('name')->unique())->toHaveCount(20)
        ->each->toMatch('/^\p{L}+ \d{4}$/u');
});

test('the alias is only shown in the profile, read-only', function () {
    $user = User::factory()->passkeyOnly()->create();

    $this->actingAs($user)->get('/')->assertOk()->assertSee('Mi cuenta')->assertDontSee($user->name);
    $this->actingAs($user)->patch('/profile', ['name' => 'Otro nombre']);
    expect($user->refresh()->name)->not->toBe('Otro nombre');

    $this->actingAs($user)->get('/profile')->assertOk()
        ->assertSee($user->name)
        ->assertSee('Entrar con un toque')
        ->assertSee('Es tu única forma de entrar')
        ->assertDontSee('Current Password');
});

test('a member without password cannot sign in with phone and password', function () {
    $user = User::factory()->create(['password' => null]);

    $this->post('/login', ['login' => $user->phone, 'password' => ''])->assertSessionHasErrors();
    $this->assertGuest();
});

test('the phone is optional: the alias is also a username', function () {
    $withPasskey = User::factory()->withPasskey()->create();
    $withPassword = User::factory()->create();

    $this->actingAs($withPasskey)->patch('/profile', ['phone' => ''])->assertSessionHasNoErrors();
    $this->actingAs($withPassword)->patch('/profile', ['phone' => ''])->assertSessionHasNoErrors();

    expect($withPasskey->refresh()->phone)->toBeNull()
        ->and($withPassword->refresh()->phone)->toBeNull();
    $this->actingAs($withPassword)->get('/profile')->assertSee('También es tu usuario para entrar con clave');
});

test('a member without password sets the first one without the current one', function () {
    $user = User::factory()->passkeyOnly()->create();

    $this->actingAs($user)
        ->put('/password', ['password' => 'nueva-clave-123', 'password_confirmation' => 'nueva-clave-123'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->hasPassword())->toBeTrue();
});

test('the only way in cannot be deleted', function () {
    $user = User::factory()->passkeyOnly()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->delete(route('passkey.destroy', $user->passkeys()->first()))
        ->assertSessionHasErrors('passkey');

    expect($user->passkeys()->count())->toBe(1);
});

test('a passkey can be deleted when there is another way in', function () {
    // With a password the alias is the username, phone or not.
    $withPassword = User::factory()->withPasskey()->create(['phone' => null]);
    $withTwoPasskeys = User::factory()->passkeyOnly()->withPasskey('Mac')->create();

    $this->actingAs($withPassword)->from('/profile')
        ->delete(route('passkey.destroy', $withPassword->passkeys()->first()))
        ->assertSessionHasNoErrors();
    $this->actingAs($withTwoPasskeys)->from('/profile')
        ->delete(route('passkey.destroy', $withTwoPasskeys->passkeys()->first()))
        ->assertSessionHasNoErrors();

    expect($withPassword->passkeys()->count())->toBe(0)
        ->and($withTwoPasskeys->passkeys()->count())->toBe(1);
});

test('a member cannot delete the passkey of another one', function () {
    $owner = User::factory()->withPasskey()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('passkey.destroy', $owner->passkeys()->first()))
        ->assertForbidden();

    expect($owner->passkeys()->count())->toBe(1);
});

test('a member without password confirms with the passkey to delete the account', function () {
    $user = User::factory()->passkeyOnly()->create();

    $this->actingAs($user)->delete('/profile')->assertSessionHasErrorsIn('userDeletion', 'password');
    expect($user->fresh())->not->toBeNull();

    // What laravel/passkeys' /passkeys/confirm does after verifying the passkey.
    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => now()->unix()])
        ->delete('/profile')
        ->assertRedirect('/');
    expect($user->fresh())->toBeNull()
        ->and(Passkey::count())->toBe(0);
});

test('member commands find anonymous members by alias or id', function () {
    $user = User::factory()->passkeyOnly()->create();

    $this->artisan('subscriptions:extend', ['member' => $user->name])
        ->expectsOutputToContain("{$user->name} (#{$user->id})")
        ->assertSuccessful();
    $this->artisan('subscriptions:extend', ['member' => (string) $user->id])->assertSuccessful();
});
