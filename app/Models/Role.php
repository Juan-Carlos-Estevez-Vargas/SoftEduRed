<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** @property RoleSlug $slug */
#[Fillable(['slug', 'name'])]
class Role extends Model
{
    protected function casts(): array
    {
        return ['slug' => RoleSlug::class];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_active')->withTimestamps();
    }
}
