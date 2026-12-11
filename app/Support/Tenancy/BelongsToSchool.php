<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Para los modelos con datos de un colegio: toda consulta se filtra por el
 * colegio actual y todo registro nuevo se guarda con su school_id.
 *
 * @mixin Model
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('school_id') === null) {
                $model->setAttribute('school_id', app(CurrentSchool::class)->require()->id);
            }
        });

        // Un registro nunca se pasa de un colegio a otro.
        static::updating(function (Model $model): void {
            if ($model->isDirty('school_id')) {
                throw new \LogicException('No se puede cambiar el colegio de un registro.');
            }
        });
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
