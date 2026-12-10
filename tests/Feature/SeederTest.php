<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AcademicPeriod;
use App\Models\DocumentType;
use App\Models\Grade;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DemoSeeder;

it('crea un rol por cada caso del enum', function () {
    $this->seed(CatalogSeeder::class);

    expect(Role::query()->pluck('slug')->map->value->sort()->values()->all())
        ->toBe(collect(RoleSlug::cases())->map->value->sort()->values()->all());
});

it('se puede correr el seeder de catálogos dos veces sin duplicar', function () {
    $this->seed(CatalogSeeder::class);
    $this->seed(CatalogSeeder::class);

    expect(DocumentType::query()->where('code', 'CC')->count())->toBe(1);
});

it('crea el administrador de prueba con contraseña cifrada', function () {
    config(['app.seed_admin_password' => 'clave-de-prueba-123']);
    $this->seed([CatalogSeeder::class, DemoSeeder::class]);

    $admin = User::query()->where('username', 'admin')->firstOrFail();

    expect($admin->password)->not->toBe('clave-de-prueba-123')
        ->and(password_verify('clave-de-prueba-123', $admin->password))->toBeTrue()
        ->and($admin->hasRole(RoleSlug::Administrator))->toBeTrue()
        ->and(AcademicPeriod::query()->where('is_open', true)->count())->toBe(1)
        ->and(Grade::query()->count())->toBeGreaterThan(0)
        ->and(Grade::query()->where('score', '>', Grade::MAX)->exists())->toBeFalse();
});

it('no crea datos de prueba en producción', function () {
    $this->seed(CatalogSeeder::class);
    app()->detectEnvironment(fn () => 'production');

    app(DemoSeeder::class)->run();

    expect(User::query()->count())->toBe(0);
});
