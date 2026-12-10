<?php

declare(strict_types=1);

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Consent;
use App\Models\Grade;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Derechos del titular (Ley 1581, art. 8): conocer sus datos, descargarlos y
 * saber cómo pedir que se corrijan o se borren.
 */
class MyDataController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('legal.my-data', [
            'user' => $user->load(['documentType', 'gender', 'roles', 'consents']),
        ]);
    }

    public function download(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load(['documentType', 'gender', 'roles', 'consents', 'student.grades.courseSubject.subject', 'student.absences']);

        $this->audit->log('legal.data.exported', $user->id);

        return response()->json($this->export($user), 200, [
            'Content-Disposition' => 'attachment; filename="mis-datos.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /** @return array<string, mixed> */
    private function export(User $user): array
    {
        return [
            'generado' => now()->toIso8601String(),
            'persona' => [
                'tipo_documento' => $user->documentType?->code,
                'numero_documento' => $user->document_number,
                'nombres' => trim($user->first_name.' '.$user->second_name),
                'apellidos' => trim($user->surname.' '.$user->second_surname),
                'genero' => $user->gender?->description,
                'direccion' => $user->address,
                'telefono' => $user->phone,
                'usuario' => $user->username,
                'correo' => $user->email,
                'roles' => $user->roles->map(fn (Role $role): string => $role->slug->label())->all(),
            ],
            'autorizaciones' => $user->consents->map(fn (Consent $c): array => [
                'documento' => $c->document,
                'version' => $c->version,
                'aceptado' => $c->accepted_at->toIso8601String(),
            ])->all(),
            'notas' => $user->student?->grades->map(fn (Grade $g): array => [
                'asignatura' => $g->courseSubject?->subject?->name,
                'periodo' => $g->academic_period_id,
                'nota' => $g->score,
            ])->all() ?? [],
            'inasistencias' => $user->student?->absences->map(fn (Absence $a): array => [
                'fecha' => $a->date->toDateString(),
                'justificada' => $a->is_justified,
            ])->all() ?? [],
        ];
    }
}
