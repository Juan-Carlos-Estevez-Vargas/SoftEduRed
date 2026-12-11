<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Índices para las consultas más frecuentes: asistencia por fecha y listas ordenadas por apellido. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absences', fn (Blueprint $t) => $t->index(['course_subject_id', 'date']));
        Schema::table('grades', fn (Blueprint $t) => $t->index(['course_subject_id', 'academic_period_id']));
        Schema::table('users', fn (Blueprint $t) => $t->index('surname'));
    }

    public function down(): void
    {
        Schema::table('absences', fn (Blueprint $t) => $t->dropIndex(['course_subject_id', 'date']));
        Schema::table('grades', fn (Blueprint $t) => $t->dropIndex(['course_subject_id', 'academic_period_id']));
        Schema::table('users', fn (Blueprint $t) => $t->dropIndex(['surname']));
    }
};
