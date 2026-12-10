<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ficha del estudiante (inasistencias y notas) y su boletín imprimible. */
class StudentController extends Controller
{
    public function show(Student $student): View
    {
        $this->authorize('view', $student);

        return view('students.show', [
            'student' => $student->load(['user', 'course', 'attendant.user']),
            'absences' => $student->absences()->with('courseSubject.subject')->latest('date')->limit(100)->get(),
            'grades' => $student->grades()->with(['courseSubject.subject', 'period'])->get()
                ->groupBy(fn (Grade $grade): string => $grade->period?->label() ?? ''),
        ]);
    }

    public function report(Request $request, Student $student): View
    {
        $this->authorize('view', $student);
        $period = AcademicPeriod::query()->find($request->integer('periodo'))
            ?? AcademicPeriod::query()->orderByDesc('starts_on')->firstOrFail();

        return view('students.report', [
            'student' => $student->load(['user', 'course']),
            'period' => $period,
            'grades' => $student->grades()->where('academic_period_id', $period->id)->with('courseSubject.subject')->get(),
            'absences' => $student->absences()->whereBetween('date', [$period->starts_on, $period->ends_on])->count(),
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(),
        ]);
    }
}
