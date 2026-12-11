<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Datos de la institución que usa esta instalación. Lee la tabla settings y,
 * si un valor no está, usa config/institution.php. Así el mismo software se
 * instala en varios colegios y cada uno lo ajusta desde la app.
 */
final class Institution
{
    public const TEXT_KEYS = ['name', 'nit', 'email', 'address', 'phone', 'city'];

    public const SCALE_KEYS = ['grade_min', 'grade_max', 'grade_passing'];

    /** @var array<string, string|null>|null */
    private ?array $stored = null;

    public function get(string $key): ?string
    {
        $this->stored ??= Schema::hasTable('settings')
            ? Setting::query()->pluck('value', 'key')->all()
            : [];

        $value = $this->stored[$key] ?? config("institution.{$key}");

        return $value === null || $value === '' ? null : (string) $value;
    }

    public function name(): string
    {
        return $this->get('name') ?? 'Institución Educativa';
    }

    public function email(): string
    {
        return $this->get('email') ?? '';
    }

    public function gradeMin(): float
    {
        return (float) ($this->get('grade_min') ?? 0);
    }

    public function gradeMax(): float
    {
        return (float) ($this->get('grade_max') ?? 5);
    }

    public function gradePassing(): float
    {
        return (float) ($this->get('grade_passing') ?? 3);
    }

    public function logoPath(): ?string
    {
        $path = $this->get('logo_path');

        return $path !== null && $this->disk()->exists($path) ? $path : null;
    }

    /** Almacenamiento del escudo: el disco local o uno compartido (S3) cuando hay varios servidores. */
    public function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    public function diskName(): string
    {
        $disk = config('institution.disk');

        return is_string($disk) && $disk !== '' ? $disk : 'local';
    }

    /** Formatea una nota con la coma decimal de Colombia. */
    public function formatScore(float $score): string
    {
        return number_format($score, 1, ',', '.');
    }

    /** @param array<string, scalar|null> $values */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }

        $this->stored = null;
    }
}
