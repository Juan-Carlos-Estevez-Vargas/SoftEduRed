<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\Attendant;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Crea y actualiza usuarios con su rol y sus datos de rol. La administración
 * nunca escoge la contraseña: la persona recibe un enlace para crearla.
 */
class UserRegistrar
{
    /**
     * @param  array<string, mixed>  $data  datos personales validados
     * @param  array<string, mixed>  $profile  relationship_id, attendant_id o course_id según el rol
     */
    public function create(array $data, RoleSlug $role, array $profile): User
    {
        $user = DB::transaction(function () use ($data, $role, $profile): User {
            $user = new User($data);
            $user->password = Str::password(32);
            $user->save();

            $this->assignRole($user, $role, $profile);

            return $user;
        });

        Password::sendResetLink(['email' => $user->email]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $profile
     */
    public function update(User $user, array $data, bool $isActive, array $profile): void
    {
        DB::transaction(function () use ($user, $data, $isActive, $profile): void {
            $user->fill($data);
            $user->is_active = $isActive;
            $user->save();

            if (isset($profile['relationship_id'])) {
                $user->attendant?->update(['relationship_id' => $profile['relationship_id']]);
            }
            if (isset($profile['attendant_id'])) {
                $user->student?->update([
                    'attendant_id' => $profile['attendant_id'],
                    'course_id' => $profile['course_id'] ?? null,
                ]);
            }
        });
    }

    /** @param array<string, mixed> $profile */
    private function assignRole(User $user, RoleSlug $role, array $profile): void
    {
        $user->roles()->syncWithoutDetaching([Role::query()->where('slug', $role->value)->firstOrFail()->id]);
        $user->forgetRoles();

        match ($role) {
            RoleSlug::Teacher => Teacher::query()->firstOrCreate(['user_id' => $user->id]),
            RoleSlug::Attendant => Attendant::query()->updateOrCreate(
                ['user_id' => $user->id],
                ['relationship_id' => $profile['relationship_id']],
            ),
            RoleSlug::Student => Student::query()->updateOrCreate(
                ['user_id' => $user->id],
                ['attendant_id' => $profile['attendant_id'], 'course_id' => $profile['course_id'] ?? null],
            ),
            RoleSlug::Administrator => null,
        };
    }
}
