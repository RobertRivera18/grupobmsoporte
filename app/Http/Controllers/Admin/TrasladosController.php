<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TrasladoIndumentariaRequest;
use App\Models\TraspasoDetalleIndumentaria;
use App\Models\TraspasoIndumentaria;
use App\Models\Ubicacion;
use App\Services\StockIndumentariaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TrasladosController extends Controller
{
    public function __construct(private StockIndumentariaService $stock) {}

    public function index(): View
    {
        return view('admin.indumentarias.traslados.index', $this->stock->datosFormulario() + [
            'destinos' => Ubicacion::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    /** Mueve stock (nuevo o usado) de una bodega a otra conservando su tipo. */
    public function store(TrasladoIndumentariaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $lineas = $this->stock->consolidar($datos['items']);

        DB::transaction(function () use ($datos, $lineas) {
            $traspaso = TraspasoIndumentaria::create([
                'ubicacion_origen_id'  => $datos['ubicacion_origen_id'],
                'ubicacion_destino_id' => $datos['ubicacion_destino_id'],
                'fecha'                => $datos['fecha'],
                'observacion'          => $datos['observacion'] ?? null,
            ]);

            foreach ($lineas as $l) {
                $this->stock->descontar($l['id'], $traspaso->ubicacion_origen_id, $l['tipo'], $l['cantidad']);
                $this->stock->sumar($l['id'], $traspaso->ubicacion_destino_id, $l['tipo'], $l['cantidad']);

                TraspasoDetalleIndumentaria::create([
                    'traspaso_id'     => $traspaso->id,
                    'indumentaria_id' => $l['id'],
                    'cantidad'        => $l['cantidad'],
                    'tipo_inventario' => $l['tipo'],
                ]);
            }
        });

        $nombres = Ubicacion::whereKey([$datos['ubicacion_origen_id'], $datos['ubicacion_destino_id']])->pluck('nombre', 'id');

        return redirect()->route('admin.indumentarias.traslados.index')->with('swal', [
            'icon'               => 'success',
            'title'              => 'Traslado registrado',
            'html'               => "Se movieron <b>{$lineas->sum('cantidad')}</b> unidad(es) de <b>" . e($nombres[$datos['ubicacion_origen_id']] ?? '')
                . '</b> a <b>' . e($nombres[$datos['ubicacion_destino_id']] ?? '') . '</b>.',
            'confirmButtonColor' => '#4f46e5',
        ]);
    }
}
