<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entrada del registro de auditoría. Solo se crea, nunca se edita. Se borra
 * sola pasados los días de config('audit.retention_days') con model:prune.
 *
 * @property string $action
 * @property Carbon $created_at
 * @property array<string, scalar|null>|null $meta
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'ip_hash', 'meta'])]
class AuditLog extends Model
{
    use BelongsToSchool;
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Nombre legible de cada acción, para la pantalla de auditoría. */
    public const LABELS = [
        'auth.login' => 'Inicio de sesión',
        'auth.failed' => 'Intento de ingreso fallido',
        'auth.lockout' => 'Bloqueo por intentos',
        'auth.logout' => 'Cierre de sesión',
        'auth.logout_other_devices' => 'Cierre en otros dispositivos',
        'auth.password_reset' => 'Cambio de contraseña',
        'admin.user.created' => 'Usuario creado',
        'admin.user.updated' => 'Usuario editado',
        'admin.user.deleted' => 'Usuario eliminado',
        'admin.subject.created' => 'Asignatura creada',
        'admin.subject.updated' => 'Asignatura editada',
        'admin.subject.deleted' => 'Asignatura eliminada',
        'admin.catalog.created' => 'Catálogo: registro creado',
        'admin.catalog.updated' => 'Catálogo: registro editado',
        'admin.catalog.deleted' => 'Catálogo: registro eliminado',
        'admin.settings.updated' => 'Datos de la institución cambiados',
        'admin.audit.exported' => 'Auditoría exportada',
        'teaching.attendance.saved' => 'Asistencia guardada',
        'teaching.grades.saved' => 'Notas guardadas',
        'legal.consent.accepted' => 'Autorización de datos aceptada',
        'legal.data.exported' => 'Descarga de datos propios',
    ];

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    /** Nombre corto del registro afectado, por ejemplo "Usuario #12". */
    public function subjectLabel(): string
    {
        if ($this->subject_type === null) {
            return '—';
        }

        return class_basename($this->subject_type).' #'.$this->subject_id;
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays((int) config('audit.retention_days')));
    }

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
