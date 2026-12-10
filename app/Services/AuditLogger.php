<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Registro de auditoría. Guarda quién hizo qué y sobre qué registro. La IP se
 * guarda con hash (con la APP_KEY) para poder agrupar sin guardar el dato personal.
 */
class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /** @param array<string, scalar|null> $meta */
    public function log(string $action, ?int $userId = null, ?Model $subject = null, array $meta = []): AuditLog
    {
        $ip = $this->request->ip();

        return AuditLog::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_hash' => $ip === null ? null : hash_hmac('sha256', $ip, (string) config('app.key')),
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
