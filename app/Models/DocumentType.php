<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'description', 'is_active'])]
class DocumentType extends Model
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @use HasFactory<DocumentTypeFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
