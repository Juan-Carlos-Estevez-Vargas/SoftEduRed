<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\AcademicPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Periodo académico (por ejemplo, "Periodo 1" de 2026). Cerrado = no se editan notas. */
#[Fillable(['name', 'year', 'starts_on', 'ends_on', 'is_open'])]
class AcademicPeriod extends Model
{
    use BelongsToSchool;

    /** @use HasFactory<AcademicPeriodFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['is_open' => true];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_open' => 'boolean',
        ];
    }

    public function label(): string
    {
        return "{$this->name} · {$this->year}";
    }

    /** @return HasMany<Grade, $this> */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
