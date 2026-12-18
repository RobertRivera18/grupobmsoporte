<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Actas;
use App\Services\ActaCredencialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CredencialesController extends Controller
{
    public function index(): View
    {
        return view('admin.credenciales.index');
    }

    /** Genera y descarga el acta Word para firma. */
    public function acta(Actas $acta, ActaCredencialService $service): BinaryFileResponse|RedirectResponse
    {
        try {
            return response()->download($service->generarActa($acta))->deleteFileAfterSend();
        } catch (\RuntimeException $e) {
            report($e);

            return back()->with('swal', ['icon' => 'error', 'title' => 'No se pudo generar el acta', 'text' => $e->getMessage()]);
        }
    }

    /** Descarga el comprobante firmado. */
    public function firma(Actas $acta, ActaCredencialService $service): StreamedResponse|RedirectResponse
    {
        $disco = Storage::disk('public');

        if (!$acta->ruta_firma || !$disco->exists($acta->ruta_firma)) {
            return back()->with('swal', ['icon' => 'warning', 'title' => 'Archivo no disponible', 'text' => 'El acta aún no tiene un comprobante firmado.']);
        }

        $extension = pathinfo($acta->ruta_firma, PATHINFO_EXTENSION) ?: 'pdf';

        return $disco->download($acta->ruta_firma, $service->nombreDescarga($acta->loadMissing('user'), $extension));
    }
}
