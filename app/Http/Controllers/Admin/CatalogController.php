<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Una sola pantalla para todos los catálogos (ver App\Support\Catalog). */
class CatalogController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(string $catalog): View
    {
        $definition = Catalog::find($catalog);

        return view('admin.catalogs.index', [
            'catalog' => $definition,
            'catalogs' => Catalog::all(),
            'items' => $definition->newModel()->newQuery()->orderBy($definition->orderBy)->paginate(20),
        ]);
    }

    public function create(string $catalog): View
    {
        return view('admin.catalogs.form', ['catalog' => Catalog::find($catalog), 'item' => null]);
    }

    public function store(Request $request, string $catalog): RedirectResponse
    {
        $definition = Catalog::find($catalog);
        $data = $this->validated($request, $definition);

        $item = $definition->newModel();
        $item->fill($data)->save();
        $this->audit->log('admin.catalog.created', $request->user()?->id, $item);

        return redirect()->route('admin.catalogs.index', $catalog)->with('status', ucfirst($definition->singular).' creado.');
    }

    public function edit(string $catalog, int $id): View
    {
        $definition = Catalog::find($catalog);

        return view('admin.catalogs.form', ['catalog' => $definition, 'item' => $this->findItem($definition, $id)]);
    }

    public function update(Request $request, string $catalog, int $id): RedirectResponse
    {
        $definition = Catalog::find($catalog);
        $item = $this->findItem($definition, $id);

        $item->fill($this->validated($request, $definition, $item))->save();
        $this->audit->log('admin.catalog.updated', $request->user()?->id, $item);

        return redirect()->route('admin.catalogs.index', $catalog)->with('status', 'Cambios guardados.');
    }

    public function destroy(Request $request, string $catalog, int $id): RedirectResponse
    {
        $definition = Catalog::find($catalog);
        $item = $this->findItem($definition, $id);

        try {
            $item->delete();
        } catch (QueryException) { // @phpstan-ignore catch.neverThrown (las llaves foráneas con restrict lo lanzan)
            return back()->withErrors(['catalog' => 'No se puede borrar: hay registros que lo usan. Desactívalo en su lugar.']);
        }
        $this->audit->log('admin.catalog.deleted', $request->user()?->id, $item);

        return redirect()->route('admin.catalogs.index', $catalog)->with('status', ucfirst($definition->singular).' eliminado.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Catalog $definition, ?Model $current = null): array
    {
        $data = $request->validate($definition->rules($current));

        foreach ($definition->fields as $field => $meta) {
            if ($meta['type'] === 'bool') {
                $data[$field] = $request->boolean($field);
            }
        }

        return $data;
    }

    private function findItem(Catalog $definition, int $id): Model
    {
        return $definition->newModel()->newQuery()->findOrFail($id);
    }
}
