<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\Attendant;
use App\Models\Course;
use App\Models\DocumentType;
use App\Models\Gender;
use App\Models\Relationship;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserRegistrar;
use App\Support\Tenancy\SchoolRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly UserRegistrar $registrar,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $role = RoleSlug::tryFrom($request->string('rol')->toString());

        $users = User::query()
            ->with(['roles', 'documentType'])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('first_name', 'like', "%{$search}%")
                ->orWhere('surname', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('document_number', 'like', "%{$search}%")))
            ->when($role, fn (Builder $q) => $q->whereHas('roles', fn (Builder $r) => $r->where('slug', $role?->value)))
            ->orderBy('surname')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'search' => $search, 'role' => $role]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedPerson($request);
        $role = RoleSlug::from($request->validate(['role' => ['required', Rule::enum(RoleSlug::class)]])['role']);
        $profile = $this->validatedProfile($request, $role);

        $user = $this->registrar->create($data, $role, $profile);
        $this->audit->log('admin.user.created', $request->user()?->id, $user, ['role' => $role->value]);

        return redirect()->route('admin.users.index')
            ->with('status', "Usuario creado. {$user->first_name} recibirá un correo para crear su contraseña.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validatedPerson($request, $user);
        $profile = [];
        if ($user->attendant) {
            $profile = $this->validatedProfile($request, RoleSlug::Attendant);
        } elseif ($user->student) {
            $profile = $this->validatedProfile($request, RoleSlug::Student);
        }

        $isActive = $request->boolean('is_active');
        if ($user->is($request->user()) && ! $isActive) {
            return back()->withErrors(['is_active' => 'No puedes desactivar tu propia cuenta.']);
        }

        $this->registrar->update($user, $data, $isActive, $profile);
        $this->audit->log('admin.user.updated', $request->user()?->id, $user);

        return redirect()->route('admin.users.index')->with('status', 'Cambios guardados.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'No puedes eliminar tu propia cuenta.']);
        }

        $user->delete();
        $this->audit->log('admin.user.deleted', $request->user()?->id, $user);

        return redirect()->route('admin.users.index')->with('status', 'Usuario eliminado.');
    }

    /** @return array<string, mixed> */
    private function validatedPerson(Request $request, ?User $user = null): array
    {
        $id = $user?->id;

        return $request->validate([
            'document_type_id' => ['required', 'integer', SchoolRule::exists('document_types')],
            'document_number' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/',
                SchoolRule::unique('users')->where('document_type_id', $request->integer('document_type_id'))->ignore($id),
            ],
            'first_name' => ['required', 'string', 'max:40'],
            'second_name' => ['nullable', 'string', 'max:40'],
            'surname' => ['required', 'string', 'max:40'],
            'second_surname' => ['nullable', 'string', 'max:40'],
            'gender_id' => ['nullable', 'integer', SchoolRule::exists('genders')],
            'address' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +()-]+$/'],
            'username' => ['required', 'string', 'max:45', 'regex:/^[A-Za-z0-9._-]+$/', SchoolRule::unique('users')->ignore($id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
        ]);
    }

    /** @return array<string, mixed> */
    private function validatedProfile(Request $request, RoleSlug $role): array
    {
        return match ($role) {
            RoleSlug::Attendant => $request->validate([
                'relationship_id' => ['required', 'integer', SchoolRule::exists('relationships')],
            ]),
            RoleSlug::Student => $request->validate([
                'attendant_id' => ['required', 'integer', SchoolRule::exists('attendants')],
                'course_id' => ['nullable', 'integer', SchoolRule::exists('courses')],
            ]),
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => RoleSlug::cases(),
            'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('code')->get(),
            'genders' => Gender::query()->where('is_active', true)->get(),
            'relationships' => Relationship::query()->where('is_active', true)->get(),
            'attendants' => Attendant::query()->with('user')->where('is_active', true)->get(),
            'courses' => Course::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
