<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        $grades = ['Sexto', 'Séptimo', 'Octavo', 'Noveno', 'Décimo', 'Undécimo', 'Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto'];
        $names = [];
        foreach ($grades as $grade) {
            foreach (['A', 'B', 'C'] as $group) {
                $names[] = "{$grade} {$group}";
            }
        }

        return ['name' => fake()->unique()->randomElement($names)];
    }
}
