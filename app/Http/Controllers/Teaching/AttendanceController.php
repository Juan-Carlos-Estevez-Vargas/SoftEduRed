<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\CourseSubject;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** El docente marca quién faltó a su asignatura en una fecha. */
class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('teaching.index', [
            'title' => 'Asistencia',
            'route' => 'attendance.edit',
            'courseSubjects' => CourseSubject::query()->manageableBy($user)
                ->with(['course', 'subject'])->where('is_active', true)->get(),
        ]);
    }

    public function edit(Request $request, CourseSubject $courseSubject): View
    {
        $this->authorize('manage', $courseSubject);
        $date = $this->date($request);

        $absences = Absence::query()
            ->where('course_subject_id', $courseSubject->id)
            ->whereDate('date', $date)
            ->get()
            ->keyBy('student_id');

        return view('teaching.attendance', [
            'courseSubject' => $courseSubject->load(['course.students.user', 'subject']),
            'date' => $date,
            'absences' => $absences,
        ]);
    }

    public function update(Request $request, CourseSubject $courseSubject): RedirectResponse
    {
        $this->authorize('manage', $courseSubject);
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'absent' => ['array'],
            'absent.*' => ['integer'],
            'justified' => ['array'],
            'justified.*' => ['integer'],
        ]);
        $date = Carbon::parse($data['date'])->toDateString();

        $students = $courseSubject->course?->students()->pluck('id') ?? collect();
        $absent = $students->intersect(array_map('intval', $data['absent'] ?? []));
        $justified = array_map('intval', $data['justified'] ?? []);

        DB::transaction(function () use ($courseSubject, $date, $absent, $justified, $request): void {
            Absence::query()
                ->where('course_subject_id', $courseSubject->id)
                ->whereDate('date', $date)
                ->whereNotIn('student_id', $absent)
                ->delete();

            foreach ($absent as $studentId) {
                $absence = Absence::query()
                    ->where('course_subject_id', $courseSubject->id)
                    ->where('student_id', $studentId)
                    ->whereDate('date', $date)
                    ->first() ?? new Absence(['student_id' => $studentId, 'course_subject_id' => $courseSubject->id, 'date' => $date]);

                $absence->fill(['is_justified' => in_array($studentId, $justified, true), 'recorded_by' => $request->user()?->id])->save();
            }
        });

        app(AuditLogger::class)->log('teaching.attendance.saved', $request->user()?->id, $courseSubject, ['date' => $date, 'absent' => $absent->count()]);

        return redirect()
            ->route('attendance.edit', ['courseSubject' => $courseSubject, 'fecha' => $date])
            ->with('status', "Asistencia del {$date} guardada: {$absent->count()} inasistencias.");
    }

    private function date(Request $request): string
    {
        $value = $request->string('fecha')->toString();

        return rescue(fn () => Carbon::parse($value)->min(today())->toDateString(), today()->toDateString(), false);
    }
}
