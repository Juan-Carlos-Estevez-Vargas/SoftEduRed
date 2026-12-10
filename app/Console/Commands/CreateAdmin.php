<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\RoleSlug;
use App\Models\DocumentType;
use App\Services\UserRegistrar;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

/**
 * Crea la primera cuenta de administración de una institución nueva. No pide
 * contraseña: imprime un enlace de un solo uso para crearla (y lo envía por
 * correo si está configurado).
 */
class CreateAdmin extends Command
{
    protected $signature = 'softedured:crear-admin
        {usuario : Nombre de usuario}
        {correo : Correo de la persona}
        {--nombre=Administración : Primer nombre}
        {--apellido=Institución : Primer apellido}
        {--tipo=CC : Código del tipo de documento}
        {--documento= : Número de documento}';

    protected $description = 'Crea una cuenta de administración y entrega el enlace para crear su contraseña';

    public function handle(UserRegistrar $registrar): int
    {
        $data = [
            'username' => (string) $this->argument('usuario'),
            'email' => (string) $this->argument('correo'),
            'first_name' => (string) $this->option('nombre'),
            'surname' => (string) $this->option('apellido'),
            'document_number' => (string) ($this->option('documento') ?: now()->format('YmdHis')),
        ];

        $validator = Validator::make($data, [
            'username' => ['required', 'max:45', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'first_name' => ['required', 'max:40'],
            'surname' => ['required', 'max:40'],
            'document_number' => ['required', 'max:20', 'regex:/^[A-Za-z0-9-]+$/'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $type = DocumentType::query()->where('code', (string) $this->option('tipo'))->first();
        if ($type === null) {
            $this->error('No existe ese tipo de documento. Corre primero: php artisan db:seed --class=CatalogSeeder');

            return self::FAILURE;
        }

        $user = $registrar->create([...$data, 'document_type_id' => $type->id], RoleSlug::Administrator, []);
        $broker = Password::broker();
        $token = $broker instanceof PasswordBroker ? $broker->createToken($user) : null;
        if ($token === null) {
            $this->info("Cuenta {$user->username} creada. Le llegó un correo para crear la contraseña.");

            return self::SUCCESS;
        }

        $this->info("Cuenta {$user->username} creada.");
        $this->line('Enlace para crear la contraseña (sirve una vez, vence en 60 minutos y reemplaza al que llegó por correo):');
        $this->line(route('password.reset', ['token' => $token, 'email' => $user->email]));

        return self::SUCCESS;
    }
}
