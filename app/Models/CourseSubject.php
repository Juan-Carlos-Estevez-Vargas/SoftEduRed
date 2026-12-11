<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoleSlug;
use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Una asignatura dictada en un curso. Las inasistencias se registran sobre ella. */
class CourseSubject extends Pivot
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected $table = 'course_subject';

    public $incrementing = true;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return HasMany<Grade, $this> */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'course_subject_id');
    }

    public function label(): string
    {
        return "{$this->subject?->name} · {$this->course?->name}";
    }

    /** @return HasMany<Absence, $this> */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class, 'course_subject_id');
    }

    /**
     * Asignaturas por curso que una persona puede gestionar: todas para la
     * administración; las suyas para un docente.
     *
     * @param  Builder<CourseSubject>  $query
     */
    #[Scope]
    protected function manageableBy(Builder $query, User $user): void
    {
        if ($user->hasRole(RoleSlug::Administrator)) {
            return;
        }

        $query->whereHas('subject.teacher', fn (Builder $t) => $t->where('user_id', $user->id));
    }
}
