<?php

declare(strict_types=1);

namespace App\Support;

/**
 * URL de un archivo de public/ con su versión (fecha de cambio). Así el
 * navegador lo guarda un año y lo vuelve a pedir solo cuando cambia.
 */
final class Asset
{
    /** @var array<string, string> */
    private static array $urls = [];

    public static function url(string $path): string
    {
        return self::$urls[$path] ??= asset($path).'?v='.(@filemtime(public_path($path)) ?: '0');
    }
}
