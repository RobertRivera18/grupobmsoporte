<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DevolucionIndumentariaRequest;
use App\Models\DevolucionDetalleIndumentaria;
use App\Models\DevolucionIndumentaria;
use App\Models\EntregaDetalleIndumentaria;
use App\Models\EntregaIndumentaria;
use App\Models\User;
use App\Services\ActaIndumentariaService;
use App\Services\StockIndumentariaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DevolucionIndumentariaController extends Controller
{
    public function __construct(private StockIndumentariaService $stock) {}

    public function index(): View
    {
        return view('admin.indumentarias.devoluciones.index', $this->stock->datosFormulario());
    }

    /**
     * Saldo del colaborador por prenda (JSON para el formulario): entregado,
     * devuelto y lo que tiene en su poder. Las prendas sin entrega real no
     * aparecen o tienen entregado_real = 0 → su devolución será histórica.
     */
    public function pendientes(User $user): JsonResponse
    {
        return response()->json($this->stock->saldoColaborador($user->id)->values());
    }

    /**
     * Registra la devolución: lo reutilizable vuelve al stock USADO de la bodega
     * y el resto se da de baja. Si el colaborador no tiene ninguna entrega real
     * de una prenda, se genera una entrega histórica que la respalda y la
     * devolución queda marcada como histórica.
     */
    public function store(DevolucionIndumentariaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $lineas = collect($datos['items'])
            ->groupBy('id')
            ->map(fn ($g, $id) => [
                'id'           => (int) $id,
                'cantidad'     => (int) $g->sum('cantidad'),
                'reutilizable' => (int) $g->sum('reutilizable'),
            ])
            ->values();

        $devolucion = DB::transaction(function () use ($datos, $lineas) {
            $saldo = $this->stock->saldoColaborador($datos['user_id'], $lineas->pluck('id')->all())->keyBy('id');

            // Prendas sin ninguna entrega real → respaldo histórico.
            $historicas = $lineas->filter(fn ($l) => ($saldo[$l['id']]['entregado_real'] ?? 0) === 0);

            foreach ($lineas->diffKeys($historicas) as $l) {
                $pendiente = $saldo[$l['id']]['pendiente'] ?? 0;
                if ($l['cantidad'] > $pendiente) {
                    throw ValidationException::withMessages([
                        'items' => "Se intenta devolver {$l['cantidad']} de «{$saldo[$l['id']]['nombre']}», pero el colaborador solo tiene {$pendiente} en su poder.",
                    ]);
                }
            }

            if ($historicas->isNotEmpty()) {
                $entrega = EntregaIndumentaria::create([
                    'user_id'       => $datos['user_id'],
                    'ubicacion_id'  => $datos['ubicacion_id'],
                    'fecha_entrega' => $datos['fecha_devolucion'],
                    'observacion'   => 'Entrega histórica generada automáticamente por devolución',
                    'es_historica'  => true,
                ]);

                foreach ($historicas as $l) {
                    EntregaDetalleIndumentaria::create([
                        'entrega_id'      => $entrega->id,
                        'indumentaria_id' => $l['id'],
                        'cantidad'        => $l['cantidad'],
                        'tipo_inventario' => StockIndumentariaService::USADO,
                    ]);
                }
            }

            $devolucion = DevolucionIndumentaria::create([
                'user_id'          => $datos['user_id'],
                'ubicacion_id'     => $datos['ubicacion_id'],
                'fecha_devolucion' => $datos['fecha_devolucion'],
                'observacion'      => $datos['observacion'] ?? null,
                'es_historica'     => $historicas->isNotEmpty(),
            ]);

            foreach ($lineas as $l) {
                $this->stock->sumar($l['id'], $devolucion->ubicacion_id, StockIndumentariaService::USADO, $l['reutilizable']);

                DevolucionDetalleIndumentaria::create([
                    'devolucion_id'         => $devolucion->id,
                    'indumentaria_id'       => $l['id'],
                    'cantidad'              => $l['cantidad'],
                    'cantidad_reutilizable' => $l['reutilizable'],
                    'cantidad_baja'         => $l['cantidad'] - $l['reutilizable'],
                ]);
            }

            return $devolucion;
        });

        $devolucion->load('usuario:id,name');
        $reutilizables = $lineas->sum('reutilizable');
        $bajas = $lineas->sum('cantidad') - $reutilizables;

        return redirect()->route('admin.indumentarias.devoluciones.index')->with('swal', [
            'icon'               => 'success',
            'title'              => 'Devolución registrada',
            'html'               => 'Devolución de <b>' . e($devolucion->usuario?->name) . "</b>: <b>{$reutilizables}</b> reutilizable(s) al stock usado y <b>{$bajas}</b> de baja."
                . ($devolucion->es_historica ? '<br><small>Incluye prendas sin entrega previa (registrada como histórica).</small>' : ''),
            'confirmButtonColor' => '#4f46e5',
            'footer'             => '<a href="' . route('admin.indumentarias.devoluciones.acta', $devolucion) . '" class="font-medium text-indigo-600 hover:underline">'
                . '<i class="fas fa-file-word"></i> Descargar acta de devolución</a>',
        ]);
    }

    public function acta(DevolucionIndumentaria $devolucion, ActaIndumentariaService $actas): BinaryFileResponse|RedirectResponse
    {
        abort_unless(DevolucionIndumentaria::visiblesPara()->whereKey($devolucion->id)->exists(), 403);

        try {
            return response()->download($actas->devolucion($devolucion))->deleteFileAfterSend();
        } catch (\RuntimeException $e) {
            report($e);

            return back()->with('swal', ['icon' => 'error', 'title' => 'No se pudo generar el acta', 'text' => $e->getMessage()]);
        }
    }
}
