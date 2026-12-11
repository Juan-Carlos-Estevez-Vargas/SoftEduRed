<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Varios colegios en una sola instalación (ADR 0004). Crea la tabla de
 * colegios, un colegio por defecto con los datos que ya existían, y agrega
 * school_id a cada tabla con datos de un colegio. Los únicos pasan a ser por
 * colegio (dos colegios pueden tener el curso "Sexto A" o el usuario "rectoria").
 */
return new class extends Migration
{
    /** Tablas con datos de un colegio. Los roles son de toda la plataforma. */
    private const TABLES = [
        'document_types', 'genders', 'relationships', 'users', 'courses', 'teachers',
        'attendants', 'students', 'subjects', 'course_subject', 'absences',
        'academic_periods', 'grades', 'audit_logs', 'consents',
    ];

    /** Únicos que pasan a ser por colegio: tabla => [columnas viejas, columnas nuevas]. */
    private const UNIQUES = [
        'document_types' => [['code'], ['school_id', 'code']],
        'genders' => [['description'], ['school_id', 'description']],
        'relationships' => [['description'], ['school_id', 'description']],
        'users' => [['username'], ['school_id', 'username']],
        'courses' => [['name'], ['school_id', 'name']],
        'academic_periods' => [['year', 'name'], ['school_id', 'year', 'name']],
    ];

    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 63)->unique();
            $table->string('domain', 253)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $slug = config('tenancy.default_school');
        $name = DB::table('settings')->where('key', 'name')->value('value') ?? config('institution.name');
        $schoolId = DB::table('schools')->insertGetId([
            'name' => is_string($name) && $name !== '' ? $name : 'Institución Educativa',
            'slug' => is_string($slug) && $slug !== '' ? $slug : 'principal',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('school_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            });
            DB::table($tableName)->update(['school_id' => $schoolId]);
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('school_id')->nullable(false)->change();
            });
        }

        foreach (self::UNIQUES as $tableName => [$old, $new]) {
            Schema::table($tableName, function (Blueprint $table) use ($old, $new) {
                $table->dropUnique($old);
                $table->unique($new);
            });
        }

        $this->rebuildSettings($schoolId);
    }

    public function down(): void
    {
        $settings = DB::table('settings')->get(['key', 'value', 'created_at', 'updated_at']);
        Schema::drop('settings');
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        DB::table('settings')->insertOrIgnore($settings->map(fn ($row) => (array) $row)->all());

        // Primero las llaves foráneas: MariaDB usa los únicos nuevos como su índice.
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['school_id']);
            });
        }

        foreach (self::UNIQUES as $tableName => [$old, $new]) {
            Schema::table($tableName, function (Blueprint $table) use ($old, $new) {
                $table->dropUnique($new);
                $table->unique($old);
            });
        }

        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('school_id');
            });
        }

        Schema::dropIfExists('schools');
    }

    /** La llave de settings era solo "key"; ahora es por colegio. */
    private function rebuildSettings(int $schoolId): void
    {
        $settings = DB::table('settings')->get(['key', 'value', 'created_at', 'updated_at']);
        Schema::drop('settings');
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'key']);
        });
        DB::table('settings')->insert($settings->map(fn ($row) => [...(array) $row, 'school_id' => $schoolId])->all());
    }
};
