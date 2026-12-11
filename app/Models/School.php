<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Un colegio que usa SoftEduRed. Casi todas las tablas llevan school_id y se
 * filtran solas por el colegio de la petición (ver BelongsToSchool).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $domain
 * @property bool $is_active
 */
#[Fillable(['name', 'slug', 'domain', 'is_active'])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    /** Dirección web del colegio: su dominio, su subdominio o la APP_URL en modo de un colegio. */
    public function url(string $path = '/'): string
    {
        $appUrl = (string) config('app.url');
        $base = config('tenancy.base_domain');
        $host = match (true) {
            $this->domain !== null => $this->domain,
            config('tenancy.mode') === 'multi' && is_string($base) && $base !== '' => $this->slug.'.'.$base,
            default => null,
        };
        if ($host === null) {
            return rtrim($appUrl, '/').'/'.ltrim($path, '/');
        }
        $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.$host.'/'.ltrim($path, '/');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
