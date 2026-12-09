<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\DocumentType;
use App\Models\Gender;
use App\Models\Relationship;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Catálogos que necesita cualquier instalación. Se puede correr varias veces. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $documentTypes = [
            'RC' => 'Registro civil',
            'TI' => 'Tarjeta de identidad',
            'CC' => 'Cédula de ciudadanía',
            'CE' => 'Cédula de extranjería',
            'PA' => 'Pasaporte',
            'PPT' => 'Permiso por protección temporal',
        ];
        foreach ($documentTypes as $code => $description) {
            DocumentType::query()->updateOrCreate(['code' => $code], ['description' => $description]);
        }

        foreach (['Femenino', 'Masculino', 'Otro', 'Prefiere no decir'] as $gender) {
            Gender::query()->firstOrCreate(['description' => $gender]);
        }

        foreach (['Madre', 'Padre', 'Abuelo(a)', 'Tío(a)', 'Hermano(a)', 'Tutor legal', 'Otro'] as $relationship) {
            Relationship::query()->firstOrCreate(['description' => $relationship]);
        }

        foreach (RoleSlug::cases() as $role) {
            Role::query()->updateOrCreate(['slug' => $role->value], ['name' => $role->label()]);
        }
    }
}
