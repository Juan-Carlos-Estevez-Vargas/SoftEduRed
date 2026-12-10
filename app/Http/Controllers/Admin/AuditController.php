<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Consulta y exportación del registro de auditoría. Solo lectura. */
class AuditController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('admin.audit', [
            'logs' => $this->query($filters)->paginate(50)->withQueryString(),
            'filters' => $filters,
            'actions' => AuditLog::LABELS,
            'retentionDays' => (int) config('audit.retention_days'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $this->audit->log('admin.audit.exported', $request->user()?->id, null, array_filter($filters));

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel abra bien las tildes.
            fputcsv($out, ['Fecha', 'Usuario', 'Acción', 'Registro', 'Detalle'], ';', '"', '');

            $this->query($filters)->chunk(500, function ($logs) use ($out): void {
                foreach ($logs as $log) {
                    /** @var AuditLog $log */
                    fputcsv($out, [
                        $log->created_at->format('Y-m-d H:i:s'),
                        $this->safe($log->user->username ?? '—'),
                        $log->label(),
                        $log->subjectLabel(),
                        $this->safe($log->meta === null ? '' : (string) json_encode($log->meta, JSON_UNESCAPED_UNICODE)),
                    ], ';', '"', '');
                }
            });
            fclose($out);
        }, 'auditoria-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{accion: string, usuario: string, desde: string, hasta: string} */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'accion' => ['nullable', 'string', 'max:60'],
            'usuario' => ['nullable', 'string', 'max:45'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        return [
            'accion' => (string) ($validated['accion'] ?? ''),
            'usuario' => (string) ($validated['usuario'] ?? ''),
            'desde' => (string) ($validated['desde'] ?? ''),
            'hasta' => (string) ($validated['hasta'] ?? ''),
        ];
    }

    /**
     * @param  array{accion: string, usuario: string, desde: string, hasta: string}  $filters
     * @return Builder<AuditLog>
     */
    private function query(array $filters): Builder
    {
        return AuditLog::query()
            ->with('user')
            ->when($filters['accion'] !== '', fn (Builder $q) => $q->where('action', $filters['accion']))
            ->when($filters['usuario'] !== '', fn (Builder $q) => $q->whereHas(
                'user',
                fn (Builder $u) => $u->where('username', 'like', '%'.$filters['usuario'].'%'),
            ))
            ->when($filters['desde'] !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['desde']))
            ->when($filters['hasta'] !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['hasta']))
            ->latest('id');
    }

    /** Evita que una celda que empieza con =, +, - o @ se ejecute como fórmula en Excel. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
