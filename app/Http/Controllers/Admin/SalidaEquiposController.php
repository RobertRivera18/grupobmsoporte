<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalidaEquipo;
use App\Services\ActaSalidaEquipoService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SalidaEquiposController extends Controller
{
    public function index()
    {
        return view('admin.salidas.index');
    }

    public function create()
    {
        return view('admin.salidas.create');
    }

    public function edit(SalidaEquipo $salidaequipo)
    {
        abort_unless($salidaequipo->puedeVer(auth()->user()), 403);

        return view('admin.salidas.edit', compact('salidaequipo'));
    }

    /** Descarga el acta de salida con los datos del equipo y del solicitante. */
    public function acta(SalidaEquipo $salidaequipo, ActaSalidaEquipoService $service): BinaryFileResponse|RedirectResponse
    {
        abort_unless($salidaequipo->puedeVer(auth()->user()), 403);
        abort_if($salidaequipo->estado === SalidaEquipo::RECHAZADO, 404);

        try {
            return response()
                ->download($service->generar($salidaequipo), $service->nombreArchivo($salidaequipo))
                ->deleteFileAfterSend();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.salidas.edit', $salidaequipo)
                ->with('swal', ['icon' => 'error', 'title' => 'No se pudo generar el acta', 'text' => 'Inténtalo de nuevo o contacta a TIC.']);
        }
    }
}
