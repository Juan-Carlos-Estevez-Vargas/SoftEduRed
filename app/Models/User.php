<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoleSlug;
use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Persona con acceso al sistema. Los datos propios de cada rol viven en
 * teachers, attendants y students.
 */
#[Fillable([
    'document_type_id', 'document_number', 'first_name', 'second_name', 'surname',
    'second_surname', 'gender_id', 'address', 'phone', 'username', 'email', 'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use BelongsToSchool;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            // Cifrados en la base (no se buscan por ellos).
            'address' => 'encrypted',
            'phone' => 'encrypted',
        ];
    }

    public function fullName(): string
    {
        return collect([$this->first_name, $this->second_name, $this->surname, $this->second_surname])
            ->filter()
            ->implode(' ');
    }

    /** @return BelongsTo<DocumentType, $this> */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /** @return BelongsTo<Gender, $this> */
    public function gender(): BelongsTo
    {
        return $this->belongsTo(Gender::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('is_active')->withTimestamps();
    }

    /** Solo cuenta los roles activos del usuario. */
    /**
     * Roles activos, leídos una sola vez por petición (el menú y las políticas los consultan varias veces).
     *
     * @var array<int, string>|null
     */
    private ?array $activeRoleSlugs = null;

    public function hasRole(RoleSlug $role): bool
    {
        $this->activeRoleSlugs ??= $this->roles()
            ->wherePivot('is_active', true)
            ->pluck('slug')
            ->map(fn (RoleSlug|string $slug): string => $slug instanceof RoleSlug ? $slug->value : $slug)
            ->values()
            ->all();

        return in_array($role->value, $this->activeRoleSlugs, true);
    }

    /** Olvida los roles leídos, por ejemplo después de cambiarlos. */
    public function forgetRoles(): void
    {
        $this->activeRoleSlugs = null;
    }

    /** @return HasMany<Consent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /**
     * Documentos que la persona debe aceptar según su rol: todos aceptan la
     * política y los términos; un acudiente además autoriza el tratamiento de
     * los datos de los estudiantes menores a su cargo.
     *
     * @return list<string>
     */
    public function requiredConsents(): array
    {
        $documents = [Consent::PRIVACY, Consent::TERMS];

        if ($this->hasRole(RoleSlug::Attendant)) {
            $documents[] = Consent::MINORS;
        }

        return $documents;
    }

    /** @return list<string> documentos que faltan por aceptar en su versión vigente */
    public function pendingConsents(): array
    {
        $versions = Consent::currentVersions();
        $accepted = $this->consents()->get(['document', 'version'])
            ->filter(fn (Consent $c): bool => ($versions[$c->document] ?? null) === $c->version)
            ->pluck('document')
            ->all();

        return array_values(array_diff($this->requiredConsents(), $accepted));
    }

    /** @return HasOne<Teacher, $this> */
    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    /** @return HasOne<Attendant, $this> */
    public function attendant(): HasOne
    {
        return $this->hasOne(Attendant::class);
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }
}
