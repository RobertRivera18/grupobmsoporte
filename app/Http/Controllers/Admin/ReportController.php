<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuadrilla;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reportes.index');
    }

    public function create()
    {
        abort_unless(Auth::user()->hasRole('Admin'), 403, 'No tienes permisos para crear reportes.');

        return view('admin.reportes.create');
    }

    public function edit(Report $reporte)
    {
        return view('admin.reportes.edit', compact('reporte'));
    }

    public function update(Request $request, Report $reporte)
    {
        abort_unless(
            $reporte->puedeEditar($request->user()),
            403,
            'Solo puedes modificar el reporte del mes en curso.'
        );

        $data = $request->validate([
            'seleccionadas'   => ['nullable', 'array'],
            'seleccionadas.*' => ['integer', 'exists:cuadrillas,id'],
            'observaciones'   => ['nullable', 'array'],
            'observaciones.*' => ['nullable', 'string', 'max:255'],
        ]);

        $rol = Auth::user()->getRoleNames()->first();
        $observacionesEnviadas = $data['observaciones'] ?? [];

        DB::transaction(function () use ($reporte, $data, $rol, $observacionesEnviadas) {
            // Un operador solo puede modificar las cuadrillas de su ciudad.
            $visibles = Cuadrilla::query()->visiblesParaRol($rol)->pluck('id')->all();

            $seleccionadas = array_values(array_intersect(
                array_unique(array_map('intval', $data['seleccionadas'] ?? [])),
                $visibles
            ));

            $observacionesActuales = $reporte->detalles()->pluck('observacion', 'cuadrilla_id')->all();
            $existentes = array_keys($observacionesActuales);

            // Quitar las visibles que fueron desmarcadas (las de otra ciudad se conservan).
            $desmarcadas = array_diff(array_intersect($existentes, $visibles), $seleccionadas);
            if ($desmarcadas) {
                $reporte->cuadrillas()->detach($desmarcadas);
            }

            $pivotData = [];
            foreach ($seleccionadas as $id) {
                $pivotData[$id] = [
                    'valor_recarga' => Report::VALOR_RECARGA,
                    // Si se envió la clave se respeta (null = borrar); si no, se conserva la actual.
                    'observacion' => array_key_exists($id, $observacionesEnviadas)
                        ? $observacionesEnviadas[$id]
                        : ($observacionesActuales[$id] ?? null),
                ];
            }

            if ($pivotData) {
                $reporte->cuadrillas()->syncWithoutDetaching($pivotData);
            }

            $reporte->update([
                'total' => Report::calcularTotal($reporte->detalles()->count()),
                'fecha_registro' => now()->toDateString(),
            ]);
        });

        return redirect()
            ->route('admin.reportes.index')
            ->with('swal', [
                'icon' => 'success',
                'title' => '¡Bien hecho!',
                'text' => 'Reporte actualizado correctamente.',
                'position' => 'top-end',
                'toast' => true,
                'timer' => 3000,
                'showConfirmButton' => false,
            ]);
    }
}
