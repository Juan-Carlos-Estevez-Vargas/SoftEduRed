<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['description', 'is_active'])]
class Relationship extends Model
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    use SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
