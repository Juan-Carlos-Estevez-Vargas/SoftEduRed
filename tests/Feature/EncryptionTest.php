<?php

declare(strict_types=1);

use App\Models\AcademicPeriod;
use App\Models\Grade;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
});

it('guarda las contraseñas con Argon2id', function () {
    $user = User::factory()->create(['password' => 'Clave-segura-2026']);

    expect($user->getAuthPassword())->toStartWith('$argon2id$')
        ->and(Hash::check('Clave-segura-2026', $user->getAuthPassword()))->toBeTrue();
});

it('cifra en la base el teléfono, la dirección y las observaciones', function () {
    $user = User::factory()->create(['phone' => '3001234567', 'address' => 'Calle 10 # 5-20']);
    ['courseSubject' => $cs, 'student' => $student] = teaching();
    Grade::query()->create([
        'student_id' => $student->id, 'course_subject_id' => $cs->id,
        'academic_period_id' => AcademicPeriod::factory()->create()->id, 'score' => 4.5,
        'observation' => 'Necesita apoyo en casa',
    ]);

    $raw = DB::table('users')->where('id', $user->id)->first();
    expect($raw->phone)->not->toContain('3001234567')
        ->and($raw->address)->not->toContain('Calle 10')
        ->and(DB::table('grades')->value('observation'))->not->toContain('apoyo')
        ->and($user->fresh()?->phone)->toBe('3001234567')
        ->and(Grade::query()->sole()->observation)->toBe('Necesita apoyo en casa');
});

it('lee con la llave anterior y recifra con la nueva al rotar la APP_KEY', function () {
    $user = User::factory()->create(['phone' => '3009998877']);
    $oldKey = config('app.key');
    $newKey = 'base64:'.base64_encode(Encrypter::generateKey('aes-256-cbc'));

    config(['app.key' => $newKey, 'app.previous_keys' => [$oldKey]]);
    app()->forgetInstance('encrypter');
    User::encryptUsing(null);

    expect($user->fresh()?->phone)->toBe('3009998877');

    $this->artisan('softedured:recifrar')->assertSuccessful();

    config(['app.previous_keys' => []]);
    app()->forgetInstance('encrypter');
    expect($user->fresh()?->phone)->toBe('3009998877');
});
