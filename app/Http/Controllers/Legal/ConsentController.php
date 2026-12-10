<?php

declare(strict_types=1);

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Pide y guarda la autorización para tratar los datos, con su prueba. */
class ConsentController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pending = $user->pendingConsents();

        if ($pending === []) {
            return redirect()->route('panel');
        }

        return view('legal.consent', ['pending' => $pending, 'versions' => Consent::currentVersions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pending = $user->pendingConsents();

        // Una casilla por documento, desmarcada por defecto: aceptar es un acto explícito.
        $request->validate(
            collect($pending)->mapWithKeys(fn (string $doc): array => ["accept.{$doc}" => ['accepted']])->all(),
            ['accept.*.accepted' => 'Debes marcar la casilla para continuar.'],
        );

        $versions = Consent::currentVersions();
        $ip = $request->ip();

        DB::transaction(function () use ($pending, $versions, $user, $ip, $request): void {
            foreach ($pending as $document) {
                Consent::query()->updateOrCreate(
                    ['user_id' => $user->id, 'document' => $document, 'version' => $versions[$document]],
                    [
                        'accepted_at' => now(),
                        'ip_hash' => $ip === null ? null : hash_hmac('sha256', $ip, (string) config('app.key')),
                        'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                    ],
                );
            }
        });

        $this->audit->log('legal.consent.accepted', $user->id, null, ['documents' => implode(',', $pending)]);

        return redirect()->intended(route('panel'))->with('status', 'Gracias. Tu autorización quedó guardada.');
    }
}
