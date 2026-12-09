<?php

declare(strict_types=1);

/**
 * Lee la configuración desde variables de entorno y, si existe, desde el
 * archivo .env de la raíz (que nunca se sube a git). Las variables reales del
 * servidor tienen prioridad sobre el archivo.
 */
function env(string $key, ?string $default = null): ?string
{
    static $fileValues = null;

    if ($fileValues === null) {
        $fileValues = [];
        $path = dirname(__DIR__) . '/.env';
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$name, $value] = array_map('trim', explode('=', $line, 2));
                $fileValues[$name] = trim($value, "\"'");
            }
        }
    }

    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }

    return $fileValues[$key] ?? $default;
}
