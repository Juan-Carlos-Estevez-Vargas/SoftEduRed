<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuración de cada institución (nombre, NIT, contacto, logo y escala de
 * notas), editable desde la app. Las notas pasan a decimal(5,1) para admitir
 * escalas como 0 a 100.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('grades', function (Blueprint $table) {
            $table->decimal('score', 5, 1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->decimal('score', 2, 1)->change();
        });

        Schema::dropIfExists('settings');
    }
};
