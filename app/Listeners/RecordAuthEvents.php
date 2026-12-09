<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Auth\Events\PasswordReset;

/**
 * Deja en el registro de auditoría cada evento de acceso, sin contraseñas ni
 * datos de más. Laravel registra estos métodos solo (descubrimiento de eventos).
 */
class RecordAuthEvents
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handleLogin(Login $event): void
    {
        $this->audit->log('auth.login', $this->id($event->user));
    }

    public function handleFailed(Failed $event): void
    {
        $this->audit->log('auth.failed', $this->id($event->user));
    }

    public function handleLockout(Lockout $event): void
    {
        $this->audit->log('auth.lockout');
    }

    public function handleLogout(Logout $event): void
    {
        $this->audit->log('auth.logout', $this->id($event->user));
    }

    public function handleOtherDeviceLogout(OtherDeviceLogout $event): void
    {
        $this->audit->log('auth.logout_other_devices', $this->id($event->user));
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->audit->log('auth.password_reset', $this->id($event->user));
    }

    private function id(mixed $user): ?int
    {
        return $user instanceof User ? $user->id : null;
    }
}
