<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Matemáticas', 'Lengua castellana', 'Inglés', 'Ciencias naturales', 'Ciencias sociales',
                'Física', 'Química', 'Biología', 'Filosofía', 'Educación física', 'Educación artística',
                'Tecnología e informática', 'Ética y valores', 'Religión', 'Música', 'Economía y política',
                'Estadística', 'Geometría', 'Lectura crítica', 'Emprendimiento',
            ]),
            'teacher_id' => Teacher::factory(),
        ];
    }
}
