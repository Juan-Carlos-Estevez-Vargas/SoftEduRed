<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Attendant;
use App\Models\Relationship;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendant>
 */
class AttendantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'relationship_id' => fn () => Relationship::query()->firstOrCreate(['description' => 'Madre'])->id,
        ];
    }
}
