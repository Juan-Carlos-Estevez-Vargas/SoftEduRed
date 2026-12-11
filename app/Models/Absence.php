<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Inasistencia de un estudiante a una asignatura en una fecha.
 *
 * @property Carbon $date
 * @property bool $is_justified
 */
#[Fillable(['student_id', 'course_subject_id', 'date', 'is_justified', 'notes', 'recorded_by'])]
class Absence extends Model
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_justified' => false];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_justified' => 'boolean',
            'notes' => 'encrypted',
        ];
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

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
