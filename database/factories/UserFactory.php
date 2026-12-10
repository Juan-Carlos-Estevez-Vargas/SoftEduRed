<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Consent;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'document_type_id' => DocumentType::factory(),
            'document_number' => (string) fake()->unique()->numberBetween(10_000_000, 1_999_999_999),
            'first_name' => fake()->firstName(),
            'second_name' => null,
            'surname' => fake()->lastName(),
            'second_surname' => fake()->lastName(),
            'phone' => fake()->numerify('3#########'),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Por defecto la persona ya aceptó los documentos vigentes, para no repetirlo en cada prueba. */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            foreach (Consent::currentVersions() as $document => $version) {
                $user->consents()->create(['document' => $document, 'version' => $version, 'accepted_at' => now()]);
            }
        });
    }

    /** Persona que todavía no ha aceptado nada. */
    public function withoutConsent(): static
    {
        return $this->afterCreating(fn (User $user) => $user->consents()->delete());
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
