<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoleSlug;
use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'attendant_id', 'course_id', 'is_active'])]
class Student extends Model
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Attendant, $this> */
    public function attendant(): BelongsTo
    {
        return $this->belongsTo(Attendant::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<Grade, $this> */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /** @return HasMany<Absence, $this> */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * Autorización por fila: administración ve a todos; un acudiente, a sus
     * estudiantes; un docente, a los de los cursos donde dicta; un estudiante, a sí mismo.
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole(RoleSlug::Administrator)) {
            return;
        }

        $query->where(function (Builder $q) use ($user): void {
            $q->where('user_id', $user->id);

            if ($user->hasRole(RoleSlug::Attendant)) {
                $q->orWhereHas('attendant', fn (Builder $a) => $a->where('user_id', $user->id));
            }

            if ($user->hasRole(RoleSlug::Teacher)) {
                $q->orWhereHas(
                    'course.subjects.teacher',
                    fn (Builder $t) => $t->where('teachers.user_id', $user->id),
                );
            }
        });
    }
}
