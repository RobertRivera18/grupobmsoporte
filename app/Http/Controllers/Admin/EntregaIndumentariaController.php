<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EntregaIndumentariaRequest;
use App\Models\EntregaDetalleIndumentaria;
use App\Models\EntregaIndumentaria;
use App\Services\ActaIndumentariaService;
use App\Services\StockIndumentariaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EntregaIndumentariaController extends Controller
{
    public function __construct(private StockIndumentariaService $stock) {}

    public function index(): View
    {
        return view('admin.indumentarias.entregas.index', $this->stock->datosFormulario());
    }

    public function store(EntregaIndumentariaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $entrega = DB::transaction(function () use ($datos) {
            $entrega = EntregaIndumentaria::create([
                'user_id'       => $datos['user_id'],
                'ubicacion_id'  => $datos['ubicacion_id'],
                'fecha_entrega' => $datos['fecha_entrega'],
                'observacion'   => $datos['observacion'] ?? null,
                'es_historica'  => false,
            ]);

            foreach ($this->stock->consolidar($datos['items']) as $item) {
                $this->stock->descontar($item['id'], $entrega->ubicacion_id, $item['tipo'], $item['cantidad']);

                EntregaDetalleIndumentaria::create([
                    'entrega_id'      => $entrega->id,
                    'indumentaria_id' => $item['id'],
                    'cantidad'        => $item['cantidad'],
                    'tipo_inventario' => $item['tipo'],
                ]);
            }

            return $entrega;
        });

        $entrega->load('empleado:id,name');

        return redirect()->route('admin.indumentarias.entregas.index')->with('swal', [
            'icon'              => 'success',
            'title'             => 'Entrega registrada',
            'html'              => 'Se entregaron <b>' . (int) collect($datos['items'])->sum('cantidad') . '</b> prenda(s) a <b>'
                . e($entrega->empleado?->name) . '</b>.',
            'confirmButtonColor' => '#4f46e5',
            'footer'            => '<a href="' . route('admin.indumentarias.entregas.acta', $entrega) . '" class="font-medium text-indigo-600 hover:underline">'
                . '<i class="fas fa-file-word"></i> Descargar acta de entrega</a>',
        ]);
    }

    public function acta(EntregaIndumentaria $entrega, ActaIndumentariaService $actas): BinaryFileResponse|RedirectResponse
    {
        abort_unless(EntregaIndumentaria::visiblesPara()->whereKey($entrega->id)->exists(), 403);

        try {
            return response()->download($actas->entrega($entrega))->deleteFileAfterSend();
        } catch (\RuntimeException $e) {
            report($e);

            return back()->with('swal', ['icon' => 'error', 'title' => 'No se pudo generar el acta', 'text' => $e->getMessage()]);
        }
    }
}
