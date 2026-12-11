<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\School;
use Illuminate\Support\Str;

/** Encuentra el colegio a partir del dominio de la petición. */
final class SchoolResolver
{
    public function forHost(string $host): ?School
    {
        if (CurrentSchool::isSingle()) {
            return CurrentSchool::defaultSchool();
        }

        $host = Str::lower(rtrim($host, '.'));

        $byDomain = School::query()->where('domain', $host)->first();
        if ($byDomain !== null) {
            return $byDomain;
        }

        $base = config('tenancy.base_domain');
        if (! is_string($base) || $base === '' || ! Str::endsWith($host, '.'.Str::lower($base))) {
            return null;
        }

        $slug = Str::beforeLast($host, '.'.Str::lower($base));

        // Solo un nivel: colegio.base, nunca algo.colegio.base.
        return str_contains($slug, '.') ? null : School::query()->where('slug', $slug)->first();
    }
}
