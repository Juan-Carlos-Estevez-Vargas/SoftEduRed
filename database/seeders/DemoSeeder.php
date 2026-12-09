<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Attendant;
use App\Models\Course;
use App\Models\DocumentType;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos falsos para probar en local. Nunca corre en producción.
 * La contraseña del administrador sale de SEED_ADMIN_PASSWORD o se genera y se muestra una vez.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $cc = DocumentType::query()->where('code', 'CC')->firstOrFail();
        $ti = DocumentType::query()->where('code', 'TI')->firstOrFail();

        $configured = config('app.seed_admin_password');
        $password = is_string($configured) && $configured !== '' ? $configured : Str::password(16);
        $admin = $this->userWithRole($cc, RoleSlug::Administrator, [
            'username' => 'admin',
            'email' => 'admin@softedured.local',
            'first_name' => 'Admin',
            'surname' => 'Demo',
            'password' => $password,
        ]);
        $this->command?->info("Usuario {$admin->username} creado. Contraseña: {$password}");

        $courses = Course::factory()->count(3)->create();

        for ($i = 0; $i < 4; $i++) {
            $teacher = Teacher::factory()->create(['user_id' => $this->userWithRole($cc, RoleSlug::Teacher)->id]);
            Subject::factory()->create(['teacher_id' => $teacher->id])
                ->courses()->attach($courses->random(2)->pluck('id'));
        }

        foreach ($courses as $course) {
            $attendant = Attendant::factory()->create(['user_id' => $this->userWithRole($cc, RoleSlug::Attendant)->id]);

            for ($i = 0; $i < 5; $i++) {
                Student::factory()->create([
                    'user_id' => $this->userWithRole($ti, RoleSlug::Student)->id,
                    'attendant_id' => $attendant->id,
                    'course_id' => $course->id,
                ]);
            }
        }
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(DocumentType $documentType, RoleSlug $role, array $attributes = []): User
    {
        $user = User::factory()->create(['document_type_id' => $documentType->id, ...$attributes]);
        $user->roles()->attach(Role::query()->where('slug', $role->value)->firstOrFail());

        return $user;
    }
}
