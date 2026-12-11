<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Aceptación de un documento legal. Los documentos son:
 * privacy (política de datos), terms (términos) y minors (datos de los
 * estudiantes menores a cargo de un acudiente).
 *
 * @property string $document
 * @property string $version
 * @property Carbon $accepted_at
 */
#[Fillable(['user_id', 'document', 'version', 'accepted_at', 'ip_hash', 'user_agent'])]
class Consent extends Model
{
    use BelongsToSchool;

    public const PRIVACY = 'privacy';

    public const TERMS = 'terms';

    public const MINORS = 'minors';

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Versión vigente de cada documento.
     *
     * @return array<string, string>
     */
    public static function currentVersions(): array
    {
        return [
            self::PRIVACY => (string) config('legal.privacy_version'),
            self::TERMS => (string) config('legal.terms_version'),
            self::MINORS => (string) config('legal.privacy_version'),
        ];
    }
}
