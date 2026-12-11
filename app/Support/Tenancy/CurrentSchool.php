<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\School;
use Illuminate\Support\Facades\Schema;
use LogicException;

/**
 * El colegio de la petición (o del comando) en curso. Vive lo que dura una
 * petición: se registra como "scoped" en el contenedor.
 */
final class CurrentSchool
{
    private ?School $school = null;

    private bool $resolvedDefault = false;

    public function set(?School $school): void
    {
        $this->school = $school;
        $this->resolvedDefault = true;
    }

    public function get(): ?School
    {
        if ($this->school === null && ! $this->resolvedDefault && self::isSingle()) {
            $this->resolvedDefault = true;
            $this->school = self::defaultSchool();
        }

        return $this->school;
    }

    public function id(): ?int
    {
        return $this->get()?->id;
    }

    /** El colegio actual, o un error si no hay ninguno (nunca se escribe sin colegio). */
    public function require(): School
    {
        return $this->get() ?? throw new LogicException('No hay un colegio activo para esta operación.');
    }

    /** Corre $callback como si la petición fuera de $school y luego restaura el estado. */
    public function run(School $school, callable $callback): mixed
    {
        [$previous, $resolved] = [$this->school, $this->resolvedDefault];
        $this->set($school);

        try {
            return $callback();
        } finally {
            $this->school = $previous;
            $this->resolvedDefault = $resolved;
        }
    }

    public static function isSingle(): bool
    {
        return config('tenancy.mode') !== 'multi';
    }

    public static function defaultSchool(): ?School
    {
        if (! Schema::hasTable('schools')) {
            return null;
        }

        $slug = config('tenancy.default_school');

        return School::query()->where('slug', is_string($slug) ? $slug : 'principal')->first()
            ?? School::query()->orderBy('id')->first();
    }
}
