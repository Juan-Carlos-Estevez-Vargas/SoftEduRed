<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cifra en la base (AES-256-CBC con la APP_KEY y firma HMAC) los datos que no
 * se buscan: teléfono y dirección de las personas, observaciones de las notas
 * y notas de las inasistencias. Las columnas pasan a text porque el texto
 * cifrado es más largo. Lo que ya existe se cifra aquí mismo.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private array $columns = [
        'users' => ['address', 'phone'],
        'grades' => ['observation'],
        'absences' => ['notes'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column) {
                    $t->text($column)->nullable()->change();
                }
            });
            $this->transform($table, $columns, fn (string $value): string => Crypt::encryptString($value));
        }
    }

    public function down(): void
    {
        foreach ($this->columns as $table => $columns) {
            $this->transform($table, $columns, fn (string $value): string => Crypt::decryptString($value));
        }
        Schema::table('users', function (Blueprint $t) {
            $t->string('address', 120)->nullable()->change();
            $t->string('phone', 20)->nullable()->change();
        });
        Schema::table('grades', fn (Blueprint $t) => $t->string('observation', 255)->nullable()->change());
        Schema::table('absences', fn (Blueprint $t) => $t->string('notes', 255)->nullable()->change());
    }

    /**
     * @param  list<string>  $columns
     * @param  Closure(string): string  $fn
     */
    private function transform(string $table, array $columns, Closure $fn): void
    {
        DB::table($table)->select(['id', ...$columns])->orderBy('id')->chunkById(500, function ($rows) use ($table, $columns, $fn) {
            foreach ($rows as $row) {
                $changes = [];
                foreach ($columns as $column) {
                    if ($row->{$column} !== null && $row->{$column} !== '') {
                        $changes[$column] = $fn((string) $row->{$column});
                    }
                }
                if ($changes !== []) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        });
    }
};
