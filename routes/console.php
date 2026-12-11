<?php

declare(strict_types=1);

use App\Models\AuditLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Borra la auditoría más vieja que AUDIT_RETENTION_DAYS (datos mínimos, Ley 1581).
Schedule::command('model:prune', ['--model' => [AuditLog::class]])
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();
