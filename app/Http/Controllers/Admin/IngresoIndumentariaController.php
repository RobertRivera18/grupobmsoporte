<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngresoIndumentariaRequest;
use App\Models\IngresoIndumentaria;
use App\Models\Ubicacion;
use App\Services\StockIndumentariaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IngresoIndumentariaController extends Controller
{
    public function __construct(private StockIndumentariaService $stock) {}

    public function index(): View
    {
        return view('admin.indumentarias.ingresos.index', $this->stock->datosFormulario());
    }

    /** Ingreso de mercadería nueva: suma al stock NUEVO de la bodega (una línea de historial por prenda). */
    public function store(IngresoIndumentariaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $lineas = $this->stock->consolidar($datos['items']);

        DB::transaction(function () use ($datos, $lineas) {
            foreach ($lineas as $l) {
                IngresoIndumentaria::create([
                    'indumentaria_id' => $l['id'],
                    'ubicacion_id'    => $datos['ubicacion_id'],
                    'cantidad'        => $l['cantidad'],
                    'observacion'     => $datos['observacion'] ?? null,
                    'user_id'         => auth()->id(),
                ]);

                $this->stock->sumar($l['id'], $datos['ubicacion_id'], StockIndumentariaService::NUEVO, $l['cantidad']);
            }
        });

        $bodega = Ubicacion::whereKey($datos['ubicacion_id'])->value('nombre');

        return redirect()->route('admin.indumentarias.ingresos.index')->with('swal', [
            'icon'              => 'success',
            'title'             => 'Ingreso registrado',
            'text'              => "Se sumaron {$lineas->sum('cantidad')} unidad(es) de {$lineas->count()} prenda(s) al stock nuevo de {$bodega}.",
            'toast'             => true,
            'position'          => 'top-end',
            'timer'             => 4000,
            'timerProgressBar'  => true,
            'showConfirmButton' => false,
        ]);
    }
}
