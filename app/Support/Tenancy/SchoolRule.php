<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas de validación que miran solo el colegio actual. Las de Laravel van
 * directo a la tabla y no usan los alcances de Eloquent.
 */
final class SchoolRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return (new Exists($table, $column))->where('school_id', app(CurrentSchool::class)->require()->id);
    }

    public static function unique(string $table, string $column = 'NULL'): Unique
    {
        return (new Unique($table, $column))->where('school_id', app(CurrentSchool::class)->require()->id);
    }
}
