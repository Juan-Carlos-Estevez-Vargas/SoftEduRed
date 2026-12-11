<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\DocumentType;
use App\Models\Gender;
use App\Models\Relationship;
use App\Support\Tenancy\SchoolRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogos que la administración edita con la misma pantalla: tipos de
 * documento, géneros, parentescos, cursos y periodos académicos.
 */
final class Catalog
{
    /**
     * @param  class-string<Model>  $model
     * @param  array<string, array{label: string, type: string}>  $fields
     */
    private function __construct(
        public readonly string $slug,
        public readonly string $title,
        public readonly string $singular,
        public readonly string $model,
        public readonly array $fields,
        public readonly string $orderBy,
    ) {}

    /** @return array<string, self> */
    public static function all(): array
    {
        $items = [
            new self('tipos-documento', 'Tipos de documento', 'tipo de documento', DocumentType::class, [
                'code' => ['label' => 'Código', 'type' => 'text'],
                'description' => ['label' => 'Descripción', 'type' => 'text'],
                'is_active' => ['label' => 'Activo', 'type' => 'bool'],
            ], 'code'),
            new self('generos', 'Géneros', 'género', Gender::class, [
                'description' => ['label' => 'Descripción', 'type' => 'text'],
                'is_active' => ['label' => 'Activo', 'type' => 'bool'],
            ], 'description'),
            new self('parentescos', 'Parentescos', 'parentesco', Relationship::class, [
                'description' => ['label' => 'Descripción', 'type' => 'text'],
                'is_active' => ['label' => 'Activo', 'type' => 'bool'],
            ], 'description'),
            new self('cursos', 'Cursos', 'curso', Course::class, [
                'name' => ['label' => 'Nombre', 'type' => 'text'],
                'is_active' => ['label' => 'Activo', 'type' => 'bool'],
            ], 'name'),
            new self('periodos', 'Periodos académicos', 'periodo', AcademicPeriod::class, [
                'name' => ['label' => 'Nombre', 'type' => 'text'],
                'year' => ['label' => 'Año', 'type' => 'number'],
                'starts_on' => ['label' => 'Inicia', 'type' => 'date'],
                'ends_on' => ['label' => 'Termina', 'type' => 'date'],
                'is_open' => ['label' => 'Abierto para notas', 'type' => 'bool'],
            ], 'starts_on'),
        ];

        return collect($items)->keyBy('slug')->all();
    }

    public static function find(string $slug): self
    {
        return self::all()[$slug] ?? abort(404);
    }

    public function newModel(): Model
    {
        return new ($this->model);
    }

    /** @return array<string, list<mixed>> */
    public function rules(?Model $current = null): array
    {
        $table = $this->newModel()->getTable();
        $ignore = $current?->getKey();

        return match ($this->slug) {
            'tipos-documento' => [
                'code' => ['required', 'string', 'max:5', SchoolRule::unique($table)->ignore($ignore)],
                'description' => ['required', 'string', 'max:60'],
                'is_active' => ['boolean'],
            ],
            'generos', 'parentescos' => [
                'description' => ['required', 'string', 'max:40', SchoolRule::unique($table)->ignore($ignore)],
                'is_active' => ['boolean'],
            ],
            'cursos' => [
                'name' => ['required', 'string', 'max:40', SchoolRule::unique($table)->ignore($ignore)],
                'is_active' => ['boolean'],
            ],
            'periodos' => [
                'name' => ['required', 'string', 'max:40'],
                'year' => ['required', 'integer', 'between:2000,2100'],
                'starts_on' => ['required', 'date'],
                'ends_on' => ['required', 'date', 'after:starts_on'],
                'is_open' => ['boolean'],
            ],
            default => abort(404),
        };
    }

    public function display(Model $item): string
    {
        return (string) match ($this->slug) {
            'tipos-documento' => $item->getAttribute('code').' · '.$item->getAttribute('description'),
            'generos', 'parentescos' => $item->getAttribute('description'),
            'periodos' => $item instanceof AcademicPeriod ? $item->label() : '',
            default => $item->getAttribute('name'),
        };
    }
}
