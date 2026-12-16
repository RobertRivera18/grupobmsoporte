<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SolicitudDesvinculacion;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class DesvinculacionController extends Controller
{
    /** Observaciones que no aportan nada al acta. */
    private const OBSERVACIONES_VACIAS = ['sin observaciones', 'sin novedad', 'ninguna', 'n/a', 'ok'];

    public function index()
    {
        return view('admin.desvinculacion.index');
    }

    public function create()
    {
        return view('admin.desvinculacion.create');
    }

    public function show(SolicitudDesvinculacion $desvinculacion)
    {
        Gate::authorize('view', $desvinculacion);

        return view('admin.desvinculacion.show', ['solicitud' => $desvinculacion]);
    }

    public function edit(SolicitudDesvinculacion $desvinculacion)
    {
        Gate::authorize('gestionarSistemas', $desvinculacion);

        return view('admin.desvinculacion.edit', ['solicitud' => $desvinculacion]);
    }

    public function generarActaLiberacion(SolicitudDesvinculacion $desvinculacion)
    {
        abort_unless(
            Gate::any(['view', 'gestionarSistemas'], $desvinculacion),
            403
        );

        $plantilla = public_path('templates/acta_liberacion.docx');
        if (!File::exists($plantilla)) {
            return back()->with('swal', ['icon' => 'error', 'title' => 'Plantilla no encontrada', 'text' => 'Falta public/templates/acta_liberacion.docx']);
        }

        $desvinculacion->loadMissing(['user:id,name,cedula', 'equiposDetalle.equipo:id,nombre']);
        $usuario = $desvinculacion->user;

        if (!$usuario) {
            return back()->with('swal', ['icon' => 'error', 'title' => 'La solicitud no tiene un colaborador asociado']);
        }

        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        $TBS = new \clsTinyButStrong();
        $TBS->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $TBS->LoadTemplate($plantilla, OPENTBS_ALREADY_UTF8);

        $TBS->MergeField('fecha', now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'));
        $TBS->MergeField('cedula', $usuario->cedula ?? 'N/A');
        $TBS->MergeField('nombres', mb_strtoupper($usuario->name ?? 'N/A'));
        $TBS->MergeField('contrato', '-');
        $TBS->MergeField('observacion', mb_strtoupper($this->observacionActa($desvinculacion)));

        // Archivo temporal: se borra tras la descarga
        File::ensureDirectoryExists(storage_path('app/tmp'));
        $nombre = 'acta_liberacion_' . Str::slug($usuario->name ?? 'colaborador', '_') . '_' . now()->format('Ymd_His') . '.docx';
        $ruta = storage_path('app/tmp/' . $nombre);
        $TBS->Show(OPENTBS_FILE, $ruta);

        return response()->download($ruta, $nombre)->deleteFileAfterSend();
    }

    private function observacionActa(SolicitudDesvinculacion $solicitud): string
    {
        if ($solicitud->equiposDetalle->isEmpty()) {
            return 'EL COLABORADOR NO POSEE ASIGNACIÓN DE EQUIPOS NI VALORES PENDIENTES';
        }

        $novedades = $solicitud->equiposDetalle
            ->map(fn($d) => ['equipo' => $d->equipo->nombre ?? 'Equipo', 'obs' => trim((string) $d->observaciones)])
            ->filter(fn($d) => $d['obs'] !== '' && !in_array(mb_strtolower($d['obs']), self::OBSERVACIONES_VACIAS, true))
            ->map(fn($d) => "{$d['equipo']}: {$d['obs']}");

        return $novedades->isNotEmpty() ? $novedades->implode(' | ') : 'NO EXISTE PENDIENTE';
    }
}
