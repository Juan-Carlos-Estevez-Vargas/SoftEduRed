<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Un dato de configuración de un colegio (nombre, NIT, escala de notas...). */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use BelongsToSchool;
}
