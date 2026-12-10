<?php

declare(strict_types=1);

return [
    // Días que se guarda cada entrada de auditoría antes de borrarse (model:prune diario).
    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 730),
];
