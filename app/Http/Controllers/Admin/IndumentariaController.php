<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndumentariaRequest;
use App\Models\Indumentaria;
use App\Models\InventarioIndumentaria;
use App\Models\InventarioIndumentariaUsada;
use App\Models\Ubicacion;
use App\Services\ExportIndumentariaService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Catálogo de indumentaria. El listado y la eliminación viven en el
 * componente Livewire Admin\IndumentariaIndex.
 */
class IndumentariaController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Indumentaria::class);

        return view('admin.indumentarias.index');
    }

    /** Excel del inventario: una pestaña por bodega, con imagen de cada prenda. */
    public function exportar(ExportIndumentariaService $export): StreamedResponse
    {
        Gate::authorize('viewAny', Indumentaria::class);

        $writer = new Xlsx($export->generar(auth()->user()));

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'inventario_indumentaria_' . now()->format('Y-m-d_His') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

        public function create(): View
    {
        Gate::authorize('create', Indumentaria::class);

        return view('admin.indumentarias.create', $this->datosFormulario(new Indumentaria));
    }

    public function store(IndumentariaRequest $request): RedirectResponse
    {
        $indumentaria = new Indumentaria($request->safe()->only(['nombre', 'tipo', 'color', 'talla']));

        $this->guardar($request, $indumentaria);

        return $this->redirigirConExito("«{$indumentaria->nombre}» se registró correctamente.");
    }

    public function edit(Indumentaria $indumentaria): View
    {
        Gate::authorize('update', $indumentaria);

        $indumentaria->load(['inventarios', 'inventariosUsados']);

        return view('admin.indumentarias.edit', $this->datosFormulario($indumentaria));
    }

    public function update(IndumentariaRequest $request, Indumentaria $indumentaria): RedirectResponse
    {
        $indumentaria->fill($request->safe()->only(['nombre', 'tipo', 'color', 'talla']));

        $this->guardar($request, $indumentaria);

        return $this->redirigirConExito("«{$indumentaria->nombre}» se actualizó correctamente.");
    }

    /* ------------------------------------------------------------------
     |  Helpers
     * ------------------------------------------------------------------ */

    /** Datos compartidos por las vistas de crear y editar. */
    private function datosFormulario(Indumentaria $indumentaria): array
    {
        $stockNuevo = $indumentaria->exists ? $indumentaria->inventarios->pluck('stock', 'ubicacion_id') : collect();
        $stockUsado = $indumentaria->exists ? $indumentaria->inventariosUsados->pluck('stock', 'ubicacion_id') : collect();

        return [
            'indumentaria'   => $indumentaria,
            'ubicaciones'    => Ubicacion::visiblesPara()->orderBy('nombre')->get(['id', 'nombre']),
            'tipos'          => Indumentaria::TIPOS,
            'tallasPorTipo'  => Indumentaria::tallasPorTipo(),
            'colores'        => Indumentaria::whereNotNull('color')->where('color', '!=', '')
                ->distinct()->orderBy('color')->pluck('color'),
            'stockNuevo'     => $stockNuevo,
            'stockUsado'     => $stockUsado,
            'seleccionadas'  => $stockNuevo->keys()->merge($stockUsado->keys())->unique()->values(),
            'puedeEditarStock' => auth()->user()->can('editarStock', Indumentaria::class),
        ];
    }

    /** Persiste la prenda, su imagen y su inventario en una sola transacción. */
    private function guardar(IndumentariaRequest $request, Indumentaria $indumentaria): void
    {
        $imagenAnterior = $indumentaria->image;
        $imagenNueva = $request->hasFile('image')
            ? $request->file('image')->store(Indumentaria::CARPETA_IMAGENES, 'public')
            : null;

        if ($imagenNueva) {
            $indumentaria->image = $imagenNueva;
        } elseif ($request->boolean('quitar_imagen')) {
            $indumentaria->image = null;
        }

        try {
            DB::transaction(function () use ($request, $indumentaria) {
                $indumentaria->save();
                $this->sincronizarInventario($request, $indumentaria);
            });
        } catch (\Throwable $e) {
            // No dejar archivos huérfanos si falla el guardado.
            if ($imagenNueva) {
                (new Indumentaria(['image' => $imagenNueva]))->eliminarImagen();
            }
            throw $e;
        }

        // Ya guardado: se borra la imagen reemplazada o quitada.
        if ($imagenAnterior && $imagenAnterior !== $indumentaria->image) {
            (new Indumentaria(['image' => $imagenAnterior]))->eliminarImagen();
        }
    }

    /**
     * Sincroniza el inventario solo en las bodegas a las que el usuario tiene
     * acceso (operador2 nunca toca bodegas fuera de Quito).
     *  - Bodega quitada: se borra su inventario (la request ya validó que no tenga stock).
     *  - Admin: fija el stock nuevo/usado indicado.
     *  - Resto: solo asigna la bodega (stock 0) sin tocar el stock existente.
     */
    private function sincronizarInventario(IndumentariaRequest $request, Indumentaria $indumentaria): void
    {
        $seleccionadas = $request->validated('ubicaciones');
        $quitadas = array_diff($request->ubicacionesPermitidas(), $seleccionadas);

        if ($quitadas) {
            InventarioIndumentaria::where('indumentaria_id', $indumentaria->id)->whereIn('ubicacion_id', $quitadas)->delete();
            InventarioIndumentariaUsada::where('indumentaria_id', $indumentaria->id)->whereIn('ubicacion_id', $quitadas)->delete();
        }

        $puedeEditarStock = $request->puedeEditarStock();

        foreach ($seleccionadas as $ubicacionId) {
            $clave = ['indumentaria_id' => $indumentaria->id, 'ubicacion_id' => $ubicacionId];

            if (!$puedeEditarStock) {
                InventarioIndumentaria::firstOrCreate($clave, ['stock' => 0]);
                continue;
            }

            // El registro de stock nuevo marca la bodega como asignada, aunque sea 0.
            InventarioIndumentaria::updateOrCreate($clave, [
                'stock' => (int) $request->input("stock_nuevo.{$ubicacionId}", 0),
            ]);

            $usado = (int) $request->input("stock_usado.{$ubicacionId}", 0);
            $usadoExistente = InventarioIndumentariaUsada::where($clave)->first();

            if ($usadoExistente) {
                $usadoExistente->update(['stock' => $usado]);
            } elseif ($usado > 0) {
                InventarioIndumentariaUsada::create($clave + ['stock' => $usado]);
            }
        }
    }

    private function redirigirConExito(string $texto): RedirectResponse
    {
        return redirect()->route('admin.indumentarias.index')->with('swal', [
            'icon'              => 'success',
            'title'             => '¡Listo!',
            'text'              => $texto,
            'toast'             => true,
            'position'          => 'top-end',
            'timer'             => 3000,
            'timerProgressBar'  => true,
            'showConfirmButton' => false,
        ]);
    }
}
