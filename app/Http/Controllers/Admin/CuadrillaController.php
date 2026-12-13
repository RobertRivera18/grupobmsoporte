<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuadrilla;

/**
 * Las vistas de crear/editar usan el componente Livewire
 * App\Livewire\Admin\Cuadrillas\CuadrillaForm, que gestiona el guardado.
 */
class CuadrillaController extends Controller
{
    public function index()
    {
        return view('admin.cuadrillas.index');
    }

    public function create()
    {
        return view('admin.cuadrillas.create');
    }

    public function edit(Cuadrilla $cuadrilla)
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403, 'No tienes permisos para editar cuadrillas.');

        return view('admin.cuadrillas.edit', compact('cuadrilla'));
    }

    public function destroy(Cuadrilla $cuadrilla)
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403, 'No tienes permisos para eliminar cuadrillas.');

        $bloqueos = $cuadrilla->bloqueosParaEliminar();

        if ($bloqueos) {
            return redirect()->route('admin.cuadrillas.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'No se puede eliminar',
                'html' => "La cuadrilla <b>" . e($cuadrilla->cua_nombre) . "</b> tiene historial asociado: "
                    . e(implode(', ', $bloqueos))
                    . ".<br><br>Para conservarlo, déjala <b>En revisión</b> en lugar de eliminarla.",
            ]);
        }

        $cuadrilla->delete();

        return redirect()->route('admin.cuadrillas.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Cuadrilla eliminada',
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3000,
            'showConfirmButton' => false,
        ]);
    }
}
