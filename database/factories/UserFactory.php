<?php

namespace Database\Factories;

use App\Domains\Members\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Members\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone' => '+549294'.fake()->unique()->numerify('#######'),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Signed up with a passkey (huella): no phone or password, only the passkey.
     */
    public function passkeyOnly(): static
    {
        return $this->state(['phone' => null, 'password' => null])->withPasskey();
    }

    /**
     * With a stored passkey. The credential is a placeholder: it can't pass a real WebAuthn ceremony.
     */
    public function withPasskey(string $name = 'iPhone'): static
    {
        return $this->afterCreating(fn (User $user) => $user->passkeys()->create([
            'name' => $name,
            'credential_id' => Str::random(43),
            'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
        ]));
    }
}
