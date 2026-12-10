<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\CourseSubject;
use App\Models\Grade;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** El docente registra las notas de su asignatura en un periodo abierto. */
class GradeController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('teaching.index', [
            'title' => 'Notas',
            'route' => 'grades.edit',
            'courseSubjects' => CourseSubject::query()->manageableBy($user)
                ->with(['course', 'subject'])->where('is_active', true)->get(),
        ]);
    }

    public function edit(Request $request, CourseSubject $courseSubject): View
    {
        $this->authorize('manage', $courseSubject);
        $periods = AcademicPeriod::query()->orderByDesc('starts_on')->get();
        $period = $periods->firstWhere('id', $request->integer('periodo')) ?? $periods->firstWhere('is_open', true) ?? $periods->first();

        $grades = $period
            ? Grade::query()->where('course_subject_id', $courseSubject->id)->where('academic_period_id', $period->id)->get()->keyBy('student_id')
            : collect();

        return view('teaching.grades', [
            'courseSubject' => $courseSubject->load(['course.students.user', 'subject']),
            'periods' => $periods,
            'period' => $period,
            'grades' => $grades,
        ]);
    }

    public function update(Request $request, CourseSubject $courseSubject, AcademicPeriod $period): RedirectResponse
    {
        $this->authorize('manage', $courseSubject);

        if (! $period->is_open) {
            return back()->withErrors(['period' => 'El periodo está cerrado: no se pueden cambiar las notas.']);
        }

        $scale = app(Institution::class);
        $data = $request->validate([
            'scores' => ['array'],
            'scores.*' => ['nullable', 'numeric', 'between:'.$scale->gradeMin().','.$scale->gradeMax(), 'decimal:0,1'],
            'observations' => ['array'],
            'observations.*' => ['nullable', 'string', 'max:255'],
        ]);

        $students = $courseSubject->course?->students()->pluck('id') ?? collect();
        $saved = 0;

        DB::transaction(function () use ($data, $students, $courseSubject, $period, $request, &$saved): void {
            foreach ($data['scores'] ?? [] as $studentId => $score) {
                if ($score === null || $score === '' || ! $students->contains((int) $studentId)) {
                    continue;
                }

                Grade::query()->updateOrCreate(
                    ['student_id' => (int) $studentId, 'course_subject_id' => $courseSubject->id, 'academic_period_id' => $period->id],
                    [
                        'score' => round((float) $score, 1),
                        'observation' => $data['observations'][$studentId] ?? null,
                        'recorded_by' => $request->user()?->id,
                    ],
                );
                $saved++;
            }
        });

        app(AuditLogger::class)->log('teaching.grades.saved', $request->user()?->id, $courseSubject, ['period' => $period->id, 'saved' => $saved]);

        return redirect()
            ->route('grades.edit', ['courseSubject' => $courseSubject, 'periodo' => $period->id])
            ->with('status', "Se guardaron {$saved} notas.");
    }
}
