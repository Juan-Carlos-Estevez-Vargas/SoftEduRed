<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicPeriod>
 */
class AcademicPeriodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Periodo '.fake()->unique()->numberBetween(1, 99),
            'year' => 2026,
            'starts_on' => '2026-02-01',
            'ends_on' => '2026-04-30',
        ];
    }
}
