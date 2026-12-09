<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Attendant;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'attendant_id' => Attendant::factory(),
            'course_id' => Course::factory(),
        ];
    }
}
