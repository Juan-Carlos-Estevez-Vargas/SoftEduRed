<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        $slug = fake()->unique()->lexify('colegio-????');

        return ['name' => 'Colegio '.ucfirst(substr($slug, 8)), 'slug' => $slug, 'is_active' => true];
    }
}
