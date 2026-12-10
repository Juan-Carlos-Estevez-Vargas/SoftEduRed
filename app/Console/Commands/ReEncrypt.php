<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Absence;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Vuelve a cifrar los datos con la APP_KEY actual. Se usa al rotar la llave:
 * la llave vieja va en APP_PREVIOUS_KEYS, se corre este comando y luego se
 * puede quitar la llave vieja.
 */
class ReEncrypt extends Command
{
    protected $signature = 'softedured:recifrar';

    protected $description = 'Vuelve a cifrar los datos personales con la APP_KEY actual (rotación de llaves)';

    /** @var array<class-string<Model>, list<string>> */
    private const FIELDS = [
        User::class => ['address', 'phone'],
        Grade::class => ['observation'],
        Absence::class => ['notes'],
    ];

    public function handle(): int
    {
        foreach (self::FIELDS as $model => $fields) {
            $count = 0;
            $model::query()->withoutGlobalScopes()->chunkById(200, function ($items) use ($fields, &$count): void {
                foreach ($items as $item) {
                    foreach ($fields as $field) {
                        // Leer descifra (con la llave actual o una anterior); marcarlo como
                        // cambiado hace que se guarde cifrado con la llave actual.
                        $item->setAttribute($field, $item->getAttribute($field));
                    }
                    $item->saveQuietly();
                    $count++;
                }
            });
            $this->info(class_basename($model).": {$count} registros recifrados.");
        }

        return self::SUCCESS;
    }
}
