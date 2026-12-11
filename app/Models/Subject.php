<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'teacher_id', 'is_active'])]
class Subject extends Model
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @use HasFactory<SubjectFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Teacher, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** @return BelongsToMany<Course, $this, CourseSubject> */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->using(CourseSubject::class)
            ->withPivot('id', 'is_active')
            ->withTimestamps();
    }
}
