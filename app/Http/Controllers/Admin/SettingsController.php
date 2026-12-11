<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Services\AuditLogger;
use App\Support\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

/** Datos de la institución, logo y escala de notas, editables por la administración. */
class SettingsController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Institution $institution,
    ) {}

    public function edit(): View
    {
        return view('admin.settings', ['scaleLocked' => Grade::query()->exists()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nit' => ['nullable', 'string', 'max:20', 'regex:/^[0-9.-]+$/'],
            'email' => ['required', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()-]+$/'],
            'city' => ['nullable', 'string', 'max:60'],
            'grade_min' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,1'],
            'grade_max' => ['required', 'numeric', 'gt:grade_min', 'max:100', 'decimal:0,1'],
            'grade_passing' => ['required', 'numeric', 'gt:grade_min', 'lte:grade_max', 'decimal:0,1'],
            // Solo PNG o JPG, máximo 512 KB; el nombre lo pone el servidor.
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:512', 'dimensions:max_width=1000,max_height=1000'],
            'remove_logo' => ['boolean'],
        ]);

        $values = collect($data)->only(Institution::TEXT_KEYS)->all();
        $scaleChanged = collect(Institution::SCALE_KEYS)
            ->contains(fn (string $key): bool => (float) $data[$key] !== (float) $this->institution->get($key));

        if ($scaleChanged && Grade::query()->exists()) {
            return back()->withInput()->withErrors(['grade_min' => 'La escala no se puede cambiar porque ya hay notas registradas.']);
        }
        $values += collect($data)->only(Institution::SCALE_KEYS)->all();

        $logo = $request->file('logo');
        if ($logo instanceof UploadedFile) {
            $this->deleteLogo();
            $values['logo_path'] = $logo->storeAs('institucion/'.$this->institution->schoolId(), 'logo.'.$logo->extension(), ['disk' => $this->institution->diskName()]);
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteLogo();
            $values['logo_path'] = null;
        }

        $this->institution->save($values);
        $this->audit->log('admin.settings.updated', $request->user()?->id, null, ['scale_changed' => $scaleChanged]);

        return redirect()->route('admin.settings.edit')->with('status', 'Datos de la institución guardados.');
    }

    private function deleteLogo(): void
    {
        $current = $this->institution->get('logo_path');
        if ($current !== null) {
            $this->institution->disk()->delete($current);
        }
    }
}
