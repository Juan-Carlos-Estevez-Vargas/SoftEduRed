<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Institution;
use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nota de un estudiante en una asignatura y un periodo. La escala la define cada
 * institución; las constantes son la escala de 0,0 a 5,0 que viene por defecto.
 */
#[Fillable(['student_id', 'course_subject_id', 'academic_period_id', 'score', 'observation', 'recorded_by'])]
class Grade extends Model
{
    use BelongsToSchool;

    public const MIN = 0.0;

    public const MAX = 5.0;

    public const PASSING = 3.0;

    protected function casts(): array
    {
        return ['score' => 'float', 'observation' => 'encrypted'];
    }

    /** Aprueba con la nota mínima que configuró la institución. */
    public function passed(): bool
    {
        return $this->score >= app(Institution::class)->gradePassing();
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<CourseSubject, $this> */
    public function courseSubject(): BelongsTo
    {
        return $this->belongsTo(CourseSubject::class, 'course_subject_id');
    }

    /** @return BelongsTo<AcademicPeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }
}
