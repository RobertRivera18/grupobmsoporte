<?php

namespace App\Livewire;

use App\Models\SolicitudDesvinculacion;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class EditarDesvinculacion extends Component
{
    use AuthorizesRequests, WithFileUploads;

    private const MIN_FILAS_ACTA_DESCARGO = 5;
    private const OBS_POR_DEFECTO = [
        'entregado' => 'Entregado',
        'faltante' => 'Faltante / No Devuelto',
    ];

    #[Locked]
    public int $solicitudId;

    /** equipo_id => 'entregado' | 'faltante' */
    public array $destinoEquipos = [];

    /** equipo_id => observación */
    public array $observacionesEquipos = [];

    public string $observaciones = '';
    public $comprobante;

    public function mount(int $solicitudId): void
    {
        $this->solicitudId = $solicitudId;
        $this->authorize('gestionarSistemas', $this->solicitud);

        $this->observaciones = (string) $this->solicitud->observaciones;

        foreach ($this->solicitud->equiposDetalle as $detalle) {
            $this->destinoEquipos[$detalle->equipo_id] = $detalle->destino;
            $this->observacionesEquipos[$detalle->equipo_id] = $detalle->observaciones;
        }
    }

    /* ---------------- Datos ---------------- */

    #[Computed]
    public function solicitud(): SolicitudDesvinculacion
    {
        return SolicitudDesvinculacion::with([
            'user:id,name,cedula',
            'user.equipos:equipos.id,nombre,marca,modelo,serie',
            'cuadrilla:id,cua_nombre',
            'cuadrilla.equiposActivos:equipos.id,nombre,marca,modelo,serie',
            'cuadrilla.usersActivos:users.id,name,cedula',
            'equiposDetalle',
        ])->findOrFail($this->solicitudId);
    }

    #[Computed]
    public function equiposAsignados(): Collection
    {
        return $this->solicitud->equiposPendientes();
    }

    #[Computed]
    public function clasificados(): int
    {
        $ids = $this->equiposAsignados->pluck('id')->all();

        return collect($this->destinoEquipos)
            ->only($ids)
            ->filter(fn($d) => array_key_exists($d, SolicitudDesvinculacion::DESTINOS))
            ->count();
    }

    #[Computed]
    public function todosEquiposMarcados(): bool
    {
        return $this->clasificados === $this->equiposAsignados->count();
    }

    /* ---------------- Disposición ---------------- */

    public function marcarTodosComo(string $destino): void
    {
        if (!array_key_exists($destino, SolicitudDesvinculacion::DESTINOS)) {
            return;
        }

        foreach ($this->equiposAsignados as $equipo) {
            $this->destinoEquipos[$equipo->id] = $destino;
        }
    }

    public function guardarDisposicion(): void
    {
        $this->authorize('gestionarSistemas', $this->solicitud);

        $this->validate([
            'destinoEquipos.*' => ['required', 'in:' . implode(',', array_keys(SolicitudDesvinculacion::DESTINOS))],
            'observacionesEquipos.*' => ['nullable', 'string', 'max:500'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ], [
            'destinoEquipos.*.in' => 'Destino no válido.',
            'observacionesEquipos.*.max' => 'Máximo :max caracteres.',
        ]);

        if (!$this->todosEquiposMarcados) {
            $this->notificar('warning', 'Faltan equipos por clasificar', 'Indica el destino de cada equipo antes de guardar.');
            return;
        }

        DB::transaction(function () {
            $solicitud = $this->solicitud;
            $solicitud->equiposDetalle()->delete();

            $filas = $this->equiposAsignados->map(function ($equipo) use ($solicitud) {
                $destino = $this->destinoEquipos[$equipo->id];
                $obs = trim((string) ($this->observacionesEquipos[$equipo->id] ?? ''));

                return [
                    'solicitud_desvinculacion_id' => $solicitud->id,
                    'equipo_id' => $equipo->id,
                    'destino' => $destino,
                    'observaciones' => $obs !== '' ? $obs : self::OBS_POR_DEFECTO[$destino],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            if ($filas) {
                $solicitud->equiposDetalle()->insert($filas);
            }

            $solicitud->update([
                'observaciones' => trim($this->observaciones) ?: null,
                'etapa' => SolicitudDesvinculacion::ETAPA_COMPLETADO,
            ]);
        });

        unset($this->solicitud, $this->equiposAsignados);
        $this->notificar('success', 'Disposición guardada', 'La solicitud quedó completada por Sistemas.');
    }

    public function completarSinEquipos(): void
    {
        $this->authorize('gestionarSistemas', $this->solicitud);

        // Conserva las observaciones de quien creó la solicitud
        $nota = 'Colaborador no registra equipos asignados. Proceso completado.';
        $actual = trim($this->observaciones);

        $this->solicitud->update([
            'observaciones' => $actual === '' ? $nota : (str_contains($actual, $nota) ? $actual : $actual . "\n" . $nota),
            'etapa' => SolicitudDesvinculacion::ETAPA_COMPLETADO,
        ]);

        $this->observaciones = (string) $this->solicitud->observaciones;
        unset($this->solicitud);
        $this->notificar('success', 'Proceso completado', 'La solicitud se cerró sin equipos asignados.');
    }

    /* ---------------- Acta de descargo ---------------- */

    public function generarActaDescargo()
    {
        $this->authorize('gestionarSistemas', $this->solicitud);

        $plantilla = public_path('templates/descargo_cuadrilla_equipo.docx');
        if (!File::exists($plantilla)) {
            $this->notificar('error', 'Plantilla no encontrada', 'Falta public/templates/descargo_cuadrilla_equipo.docx');
            return;
        }

        $solicitud = $this->solicitud;
        $colaboradores = ($solicitud->cuadrilla?->usersActivos ?? collect())->take(2)->values();
        $nombreCuadrilla = $solicitud->cuadrilla->cua_nombre ?? $solicitud->user->name ?? 'N/A';

        $equipos = $this->equiposAsignados->map(fn($e) => [
            'descripcion' => $e->nombre ?? 'N/A',
            'marca' => $e->marca ?? 'N/A',
            'modelo' => $e->modelo ?? 'N/A',
            'serie' => $e->serie ?? 'N/A',
            'notas' => trim((string) ($this->observacionesEquipos[$e->id] ?? '')) ?: ($this->observaciones ?: 'Sin observaciones'),
        ])->all();
        $equipos = array_pad($equipos, self::MIN_FILAS_ACTA_DESCARGO, array_fill_keys(['descripcion', 'marca', 'modelo', 'serie', 'notas'], 'N/A'));

        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        $TBS = new \clsTinyButStrong();
        $TBS->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $TBS->LoadTemplate($plantilla, OPENTBS_ALREADY_UTF8);

        $TBS->MergeField('fecha', now()->format('d/m/Y'));
        $TBS->MergeField('cuadrilla.colaborador1', $colaboradores[0]->name ?? $solicitud->user->name ?? 'N/A');
        $TBS->MergeField('cuadrilla.colaborador2', $colaboradores[1]->name ?? 'N/A');
        $TBS->MergeField('cuadrilla.cedula1', $colaboradores[0]->cedula ?? $solicitud->user->cedula ?? 'N/A');
        $TBS->MergeField('cuadrilla.cedula2', $colaboradores[1]->cedula ?? 'N/A');
        $TBS->MergeField('cuadrilla.nombre', $nombreCuadrilla);
        $TBS->MergeField('usu.nombre', $nombreCuadrilla);

        foreach ($equipos as $i => $fila) {
            foreach ($fila as $campo => $valor) {
                $TBS->MergeField("equipos.{$campo}_$i", $valor);
            }
        }

        File::ensureDirectoryExists(storage_path('app/tmp'));
        $ruta = storage_path('app/tmp/acta_descargo_' . Str::slug($nombreCuadrilla, '_') . '_' . now()->format('Ymd_His') . '.docx');
        $TBS->Show(OPENTBS_FILE, $ruta);

        return response()->download($ruta)->deleteFileAfterSend();
    }

    /* ---------------- Comprobante ---------------- */

    public function guardarComprobante(): void
    {
        $this->authorize('gestionarSistemas', $this->solicitud);

        $this->validate([
            'comprobante' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
        ], [
            'comprobante.required' => 'Selecciona el archivo del acta firmada.',
            'comprobante.mimes' => 'Formato no permitido (imagen o PDF).',
            'comprobante.max' => 'El archivo no debe pesar más de 8 MB.',
        ]);

        $anterior = $this->solicitud->comprobante;
        $ruta = $this->comprobante->store('comprobantes_desvinculacion', 'public');
        $this->solicitud->update(['comprobante' => $ruta]);

        if ($anterior && $anterior !== $ruta) {
            Storage::disk('public')->delete($anterior);
        }

        $this->reset('comprobante');
        unset($this->solicitud);
        $this->notificar('success', 'Comprobante guardado');
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $payload = ['icon' => $icono, 'title' => $titulo, 'text' => $texto];

        if ($icono === 'success') {
            $payload += ['toast' => true, 'position' => 'top-end', 'timer' => 3000, 'showConfirmButton' => false];
        }

        $this->dispatch('swal', $payload);
    }

    public function render()
    {
        return view('livewire.editar-desvinculacion');
    }
}
