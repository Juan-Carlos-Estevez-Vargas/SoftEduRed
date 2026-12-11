<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Absence;
use App\Models\AcademicPeriod;
use App\Models\Attendant;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\DocumentType;
use App\Models\Grade;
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

        for ($i = 0; $i < 6; $i++) {
            $teacher = Teacher::factory()->create(['user_id' => $this->userWithRole($cc, RoleSlug::Teacher)->id]);
            Subject::factory()->create(['teacher_id' => $teacher->id])
                ->courses()->attach($courses->pluck('id'));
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

        $this->gradesAndAbsences();
    }

    /** Dos periodos (uno cerrado con notas y uno abierto) y algunas inasistencias. */
    private function gradesAndAbsences(): void
    {
        $year = (int) now()->year;
        $closed = AcademicPeriod::query()->create([
            'name' => 'Primer periodo', 'year' => $year, 'starts_on' => "{$year}-02-01", 'ends_on' => "{$year}-04-30", 'is_open' => false,
        ]);
        AcademicPeriod::query()->create([
            'name' => 'Segundo periodo', 'year' => $year, 'starts_on' => "{$year}-05-01", 'ends_on' => "{$year}-07-31", 'is_open' => true,
        ]);

        foreach (CourseSubject::query()->with(['course.students', 'subject.teacher'])->get() as $courseSubject) {
            foreach ($courseSubject->course->students ?? [] as $student) {
                $score = fake()->randomFloat(1, 2, 5);
                Grade::query()->create([
                    'student_id' => $student->id,
                    'course_subject_id' => $courseSubject->id,
                    'academic_period_id' => $closed->id,
                    'score' => $score,
                    'observation' => $score < 3 ? 'Debe presentar plan de mejoramiento.' : null,
                    'recorded_by' => $courseSubject->subject?->teacher?->user_id,
                ]);

                if (fake()->boolean(20)) {
                    Absence::query()->create([
                        'student_id' => $student->id,
                        'course_subject_id' => $courseSubject->id,
                        'date' => "{$year}-03-".str_pad((string) fake()->numberBetween(1, 28), 2, '0', STR_PAD_LEFT),
                        'is_justified' => fake()->boolean(),
                    ]);
                }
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
