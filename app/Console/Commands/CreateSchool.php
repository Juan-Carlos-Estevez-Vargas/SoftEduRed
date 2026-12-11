<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\School;
use App\Support\Tenancy\CurrentSchool;
use Database\Seeders\CatalogSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Da de alta un colegio nuevo en una instalación con varios colegios: crea el
 * registro, le carga los catálogos básicos y muestra su dirección. Después se
 * crea su primera cuenta con softedured:crear-admin --colegio=<slug>.
 */
class CreateSchool extends Command
{
    protected $signature = 'softedured:crear-colegio
        {slug : Subdominio del colegio, por ejemplo "sanjose"}
        {nombre : Nombre del colegio}
        {--dominio= : Dominio propio del colegio, si tiene uno}';

    protected $description = 'Crea un colegio nuevo con sus catálogos básicos';

    public function handle(CurrentSchool $current): int
    {
        $data = [
            'slug' => strtolower((string) $this->argument('slug')),
            'name' => (string) $this->argument('nombre'),
            'domain' => $this->option('dominio') ? strtolower((string) $this->option('dominio')) : null,
        ];

        $validator = Validator::make($data, [
            // Una etiqueta DNS válida: minúsculas, números y guiones, sin empezar ni terminar en guion.
            'slug' => ['required', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', 'not_in:www,admin,api,app,mail', 'unique:schools,slug'],
            'name' => ['required', 'max:120'],
            'domain' => ['nullable', 'max:253', 'regex:/^(?:[a-z0-9-]+\.)+[a-z]{2,}$/', 'unique:schools,domain'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $school = School::query()->create([...$data, 'is_active' => true]);
        $current->run($school, fn () => $this->callSilently('db:seed', ['--class' => CatalogSeeder::class, '--force' => true]));

        $this->info("{$school->name} quedó creado.");
        $this->line('Dirección: '.$school->url());
        $this->line("Primera cuenta: php artisan softedured:crear-admin usuario correo --colegio={$school->slug}");

        return self::SUCCESS;
    }
}
