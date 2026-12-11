<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\AuditLogger;
use App\Support\Tenancy\SchoolRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Asignaturas: nombre, docente y cursos donde se dicta. */
class SubjectController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.subjects.index', [
            'subjects' => Subject::query()->with(['teacher.user', 'courses'])->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.subjects.form', $this->formData(new Subject));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $subject = DB::transaction(function () use ($data): Subject {
            $subject = Subject::query()->create($data['subject']);
            $subject->courses()->sync($data['courses']);

            return $subject;
        });
        $this->audit->log('admin.subject.created', $request->user()?->id, $subject);

        return redirect()->route('admin.subjects.index')->with('status', 'Asignatura creada.');
    }

    public function edit(Subject $subject): View
    {
        return view('admin.subjects.form', $this->formData($subject));
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($subject, $data): void {
            $subject->update($data['subject']);
            $subject->courses()->sync($data['courses']);
        });
        $this->audit->log('admin.subject.updated', $request->user()?->id, $subject);

        return redirect()->route('admin.subjects.index')->with('status', 'Cambios guardados.');
    }

    public function destroy(Request $request, Subject $subject): RedirectResponse
    {
        $subject->delete();
        $this->audit->log('admin.subject.deleted', $request->user()?->id, $subject);

        return redirect()->route('admin.subjects.index')->with('status', 'Asignatura eliminada.');
    }

    /** @return array{subject: array<string, mixed>, courses: list<int>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'teacher_id' => ['nullable', 'integer', SchoolRule::exists('teachers')],
            'courses' => ['array'],
            'courses.*' => ['integer', SchoolRule::exists('courses')],
        ]);

        return [
            'subject' => [
                'name' => $data['name'],
                'teacher_id' => $data['teacher_id'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ],
            'courses' => array_values(array_map('intval', $data['courses'] ?? [])),
        ];
    }

    /** @return array<string, mixed> */
    private function formData(Subject $subject): array
    {
        return [
            'subject' => $subject,
            'teachers' => Teacher::query()->with('user')->where('is_active', true)->get(),
            'courses' => Course::query()->where('is_active', true)->orderBy('name')->get(),
            'selected' => $subject->exists ? $subject->courses()->pluck('courses.id')->all() : [],
        ];
    }
}
