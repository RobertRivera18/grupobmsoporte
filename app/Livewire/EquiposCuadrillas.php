<?php

namespace App\Livewire;

use App\Models\ActaFirmada;
use App\Models\Cuadrilla;
use App\Models\Equipos;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpWord\TemplateProcessor;

class EquiposCuadrillas extends Component
{
    use WithPagination, WithFileUploads;

    private const POR_PAGINA = 12;
    private const MIN_FILAS_ACTA_DESCARGO = 7;
    private const TIPO_MEDIDOR = 10;
    private const MOTIVO_DEFAULT = 'Desasignación manual';
    private const CARPETA_COMPROBANTES = 'actas/entrega_equiposCuadrilla';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $ciudad = '';

    /** '' | sin_integrantes | sin_equipos | sin_comprobante */
    #[Url(except: '')]
    public string $filtro = '';

    public string $searchColaboradores = '';
    public string $searchEquipos = '';

    public bool $open = false;
    public bool $modalEquipos = false;
    public bool $upload = false;
    public bool $opciones = false;

    #[Locked]
    public ?int $cuaIdSeleccionado = null;

    public $archivo;

    // Las firmas viajan al servidor solo cuando se genera el acta
    public ?string $firmaResponsable = null;
    public ?string $firmaReceptor = null;

    /** Nombres de quienes firman (colaborador 1 = responsable, 2 = receptor). */
    #[Locked]
    public array $firmantes = [];

    #[Locked]
    public int $sesionFirma = 0; // reinicia el lienzo en cada apertura

    protected $listeners = ['refreshComponent' => '$refresh'];

    /* ---------------- Filtros ---------------- */

    public function updating($propiedad): void
    {
        match ($propiedad) {
            'search', 'ciudad', 'filtro' => $this->resetPage(),
            'searchColaboradores' => $this->resetPage('UserPage'),
            'searchEquipos' => $this->resetPage('equipoPage'),
            default => null,
        };
    }

    public function limpiarFiltros(): void
    {
        $this->reset('search', 'ciudad', 'filtro');
        $this->resetPage();
    }

    /* ---------------- Consultas base ---------------- */

    private function rol(): ?string
    {
        return auth()->user()->getRoleNames()->first();
    }

    private function cuadrillasBase(): Builder
    {
        // Solo cuadrillas activas (estado = 1)
        return Cuadrilla::query()
            ->where((new Cuadrilla)->qualifyColumn('estado'), 1)
            ->visiblesParaRol($this->rol());
    }

    private function colaboradoresLibres(): Builder
    {
        return User::query()
            ->where('estado', 1)
            ->whereDoesntHave('cuadrillas', fn($q) => $q->whereNull('cuadrilla_user.fecha_fin'));
    }

    private function equiposLibres(): Builder
    {
        return Equipos::query()
            ->whereIn('datos', [2, 3])
            ->where('estado', 1)
            ->whereDoesntHave('cuadrillas', fn($q) => $q->whereNull('equipos_cuadrilla.fecha_fin'));
    }

    #[Computed]
    public function cuadrillaSeleccionada(): ?Cuadrilla
    {
        return $this->cuaIdSeleccionado
            ? $this->cuadrillasBase()->withCount(['usersActivos', 'equiposActivos'])->find($this->cuaIdSeleccionado)
            : null;
    }

    /* ---------------- Listas de los modales ---------------- */

    public function getColaboradoresDisponiblesProperty()
    {
        return $this->colaboradoresLibres()
            ->select('id', 'name', 'cedula')
            ->when(trim($this->searchColaboradores), fn($query, $texto) => $query->where(fn($q) => $q
                ->where('name', 'like', "%{$texto}%")
                ->orWhere('cedula', 'like', "%{$texto}%")))
            ->orderBy('name')
            ->paginate(8, ['*'], 'UserPage');
    }

    public function getEquiposDisponiblesProperty()
    {
        return $this->equiposLibres()
            ->select('id', 'nombre', 'marca', 'modelo', 'serie', 'tipo_equipo_id')
            ->when(trim($this->searchEquipos), function ($query, $texto) {
                $query->where(function ($q) use ($texto) {
                    foreach (['nombre', 'serie', 'marca', 'modelo'] as $campo) {
                        $q->orWhere($campo, 'like', "%{$texto}%");
                    }
                });
            })
            ->orderBy('nombre')
            ->paginate(8, ['*'], 'equipoPage');
    }

    /* ---------------- Colaboradores ---------------- */

    public function agregarColaborador(int $cuaId): void
    {
        $this->seleccionarCuadrilla($cuaId);
        $this->reset('searchColaboradores');
        $this->resetPage('UserPage');
        $this->open = true;
    }

    public function asignarColaborador(int $userId): void
    {
        $this->autorizarAdmin();
        $cuadrilla = $this->cuadrillasBase()->find($this->cuaIdSeleccionado);

        if (!$cuadrilla) {
            $this->notificar('error', 'Cuadrilla no encontrada');
            return;
        }

        // Revalida disponibilidad (evita duplicados por doble clic o pestañas abiertas)
        $user = $this->colaboradoresLibres()->find($userId);
        if (!$user) {
            $this->notificar('warning', 'No disponible', 'El colaborador ya está asignado a una cuadrilla o está inactivo.');
            return;
        }

        $cuadrilla->users()->attach($user->id, ['fecha_inicio' => now()]);
        unset($this->cuadrillaSeleccionada);
        $this->notificar('success', 'Colaborador asignado', "{$user->name} → {$cuadrilla->cua_nombre}");
    }

    public function eliminarColaborador(int $userId, int $cuaId, ?string $motivo = null): void
    {
        $this->autorizarAdmin();

        $filas = DB::table('cuadrilla_user')
            ->where('cuadrilla_id', $cuaId)
            ->where('user_id', $userId)
            ->whereNull('fecha_fin')
            ->update(['fecha_fin' => now(), 'motivo_salida' => $this->motivo($motivo), 'updated_at' => now()]);

        $filas
            ? $this->notificar('success', 'Colaborador retirado', 'Se conservó el registro histórico.')
            : $this->notificar('error', 'Sin cambios', 'El colaborador no está activo en esta cuadrilla.');
    }

    /* ---------------- Equipos ---------------- */

    public function agregarEquipo(int $cuaId): void
    {
        $this->seleccionarCuadrilla($cuaId);
        $this->reset('searchEquipos');
        $this->resetPage('equipoPage');
        $this->modalEquipos = true;
    }

    public function asignarEquipo(int $equipoId): void
    {
        $this->autorizarAdmin();
        $cuadrilla = $this->cuadrillasBase()->find($this->cuaIdSeleccionado);

        if (!$cuadrilla) {
            $this->notificar('error', 'Cuadrilla no encontrada');
            return;
        }

        $equipo = $this->equiposLibres()->find($equipoId);
        if (!$equipo) {
            $this->notificar('warning', 'No disponible', 'El equipo ya está asignado o no está habilitado.');
            return;
        }

        $cuadrilla->equipos()->attach($equipo->id);
        unset($this->cuadrillaSeleccionada);
        $this->notificar('success', 'Equipo asignado', "{$equipo->nombre} ({$equipo->serie}) → {$cuadrilla->cua_nombre}");
    }

    public function eliminarEquipo(int $cuaId, int $equipoId, ?string $motivo = null): void
    {
        $this->autorizarAdmin();

        $filas = DB::table('equipos_cuadrilla')
            ->where('cuadrilla_id', $cuaId)
            ->where('equipo_id', $equipoId)
            ->whereNull('fecha_fin')
            ->update(['fecha_fin' => now(), 'motivo_desasignacion' => $this->motivo($motivo), 'updated_at' => now()]);

        $filas
            ? $this->notificar('success', 'Equipo desasignado', 'Se conservó el registro histórico.')
            : $this->notificar('error', 'Sin cambios', 'El equipo no está asignado a esta cuadrilla.');
    }

    /* ---------------- Comprobantes ---------------- */

    public function uploadFile(int $cuaId): void
    {
        $this->seleccionarCuadrilla($cuaId);
        $this->reset('archivo');
        $this->resetValidation();
        $this->upload = true;
    }

    public function guardarArchivo(): void
    {
        $this->autorizarAdmin();
        $this->validate(
            ['archivo' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:50240'],
            [
                'archivo.required' => 'Selecciona un archivo.',
                'archivo.mimes' => 'Formato no permitido. Usa PDF, imagen o Word.',
                'archivo.max' => 'El archivo supera el tamaño máximo (50 MB).',
            ]
        );

        $cuadrilla = $this->cuadrillasBase()->find($this->cuaIdSeleccionado);
        if (!$cuadrilla) {
            $this->notificar('error', 'Cuadrilla no encontrada');
            return;
        }

        $anterior = $cuadrilla->ruta_comprobante;
        $nombre = 'comprobante_' . $cuadrilla->id . '_' . time() . '.' . $this->archivo->extension();
        $cuadrilla->ruta_comprobante = $this->archivo->storeAs(self::CARPETA_COMPROBANTES, $nombre, 'public');
        $cuadrilla->save();

        // Elimina el comprobante reemplazado para no dejar archivos huérfanos
        if ($anterior && $anterior !== $cuadrilla->ruta_comprobante) {
            Storage::disk('public')->delete($anterior);
        }

        $this->reset(['archivo', 'upload', 'cuaIdSeleccionado']);
        $this->notificar('success', $anterior ? 'Comprobante reemplazado' : 'Comprobante subido', $cuadrilla->cua_nombre);
    }

    public function descargarArchivo(int $cuaId)
    {
        $this->autorizarAdmin();
        $ruta = $this->cuadrillasBase()->whereKey($cuaId)->value('ruta_comprobante');

        if (!$ruta || !Storage::disk('public')->exists($ruta)) {
            $this->notificar('error', 'Archivo no disponible', 'La cuadrilla no tiene comprobante o el archivo no existe.');
            return;
        }

        return Storage::disk('public')->download($ruta);
    }

    /* ---------------- Actas ---------------- */

    public function abrirModalOpciones(int $cuaId): void
    {
        $this->seleccionarCuadrilla($cuaId);
        $this->reset(['firmaResponsable', 'firmaReceptor']);

        $this->firmantes = DB::table('cuadrilla_user')
            ->join('users', 'users.id', '=', 'cuadrilla_user.user_id')
            ->where('cuadrilla_user.cuadrilla_id', $cuaId)
            ->whereNull('cuadrilla_user.fecha_fin')
            ->orderBy('cuadrilla_user.id')
            ->limit(2)
            ->pluck('users.name')
            ->all();

        $this->sesionFirma++;
        $this->opciones = true;
    }

    public function cerrarModal(): void
    {
        $this->reset(['opciones', 'cuaIdSeleccionado', 'firmaResponsable', 'firmaReceptor', 'firmantes']);
    }

    public function generar(int $cuaId)
    {
        $this->autorizarAdmin();

        if (!$this->firmaResponsable || !$this->firmaReceptor) {
            $this->notificar('warning', 'Faltan firmas', 'Debe capturar ambas firmas antes de generar el acta.');
            return;
        }

        $cuadrilla = $this->cuadrillaParaActa($cuaId, [Cuadrilla::TIPO_EQUIPO_LINEA]);
        $plantilla = public_path('templates/acta_entregachip_nueva.docx');

        if (!$cuadrilla || !$this->plantillaExiste($plantilla)) {
            return;
        }

        $rutaResp = $this->guardarFirmaComoArchivo($this->firmaResponsable);
        $rutaRec = $this->guardarFirmaComoArchivo($this->firmaReceptor);

        try {
            if (!$rutaResp || !$rutaRec) {
                $this->notificar('error', 'Firma inválida', 'No se pudo procesar una de las firmas.');
                return;
            }

            $colaboradores = $cuadrilla->usersActivos->take(2)->values();
            $relativa = 'actas/chips/acta_chip_' . str($cuadrilla->cua_nombre)->slug('_') . '_' . now()->format('Ymd_His') . '.docx';
            File::ensureDirectoryExists(public_path('actas/chips'));

            $template = new TemplateProcessor($plantilla);
            $template->setValues([
                'fecha'            => now()->format('d/m/Y'),
                'cuadrilla_nombre' => $cuadrilla->cua_nombre,
                'colaborador1'     => $colaboradores[0]->name ?? 'N/A',
                'cedula1'          => $colaboradores[0]->cedula ?? 'N/A',
                'colaborador2'     => $colaboradores[1]->name ?? 'N/A',
                'cedula2'          => $colaboradores[1]->cedula ?? 'N/A',
                'equipos'          => $cuadrilla->equiposActivos->pluck('serie')->implode("\n") ?: 'Ningún equipo asignado',
            ]);
            $template->setImageValue('firma_responsable', ['path' => $rutaResp, 'width' => 130, 'height' => 70, 'ratio' => true]);
            $template->setImageValue('firma_receptor', ['path' => $rutaRec, 'width' => 130, 'height' => 70, 'ratio' => true]);
            $template->saveAs(public_path($relativa));

            $this->registrarActa('chip', $cuadrilla, $colaboradores, $relativa);
            $this->reset(['firmaResponsable', 'firmaReceptor']);

            return response()->download(public_path($relativa));
        } finally {
            File::delete(array_filter([$rutaResp, $rutaRec]));
        }
    }

    public function generarActaEquipo(int $cuaId)
    {
        $this->autorizarAdmin();

        $cuadrilla = $this->cuadrillaParaActa($cuaId, [Cuadrilla::TIPO_EQUIPO_LINEA, self::TIPO_MEDIDOR]);
        if (!$cuadrilla) {
            return;
        }

        $colaboradores = $cuadrilla->usersActivos->take(2)->values();
        $conSegundo = isset($colaboradores[1]);

        if (!$this->firmaResponsable || ($conSegundo && !$this->firmaReceptor)) {
            $this->notificar('warning', 'Faltan firmas', 'Capture las firmas requeridas antes de generar el acta.');
            return;
        }

        $plantilla = public_path('templates/acta_entregaequipo_cuadrilla_nuevo.docx');
        if (!$this->plantillaExiste($plantilla)) {
            return;
        }

        $rutaResp = $this->guardarFirmaComoArchivo($this->firmaResponsable);
        $rutaRec = $conSegundo ? $this->guardarFirmaComoArchivo($this->firmaReceptor) : null;

        try {
            if (!$rutaResp || ($conSegundo && !$rutaRec)) {
                $this->notificar('error', 'Firma inválida', 'No se pudo procesar una de las firmas.');
                return;
            }

            $relativa = 'actas/entrega_equiposCuadrillas/acta_entrega_equipo_' . $cuadrilla->id . '_' . now()->format('Ymd_His') . '.docx';
            File::ensureDirectoryExists(public_path('actas/entrega_equiposCuadrillas'));

            $template = new TemplateProcessor($plantilla);
            $template->setValues([
                'fecha'            => now()->format('d/m/Y'),
                'cuadrilla_nombre' => $cuadrilla->cua_nombre,
                'colaborador1'     => $colaboradores[0]->name ?? 'N/A',
                'cedula1'          => $colaboradores[0]->cedula ?? 'N/A',
            ]);
            $template->setImageValue('firma_responsable', ['path' => $rutaResp, 'width' => 180, 'height' => 70, 'ratio' => true]);

            if ($conSegundo) {
                // Sin indexar variables, para que ${colaborador2} se siga llamando igual
                $template->cloneBlock('bloque_colaborador2', 1, true, false);
                $template->setValue('colaborador2', $colaboradores[1]->name);
                $template->setValue('cedula2', $colaboradores[1]->cedula);
                $template->setImageValue('firma_receptor', ['path' => $rutaRec, 'width' => 180, 'height' => 70, 'ratio' => true]);
            } else {
                $template->deleteBlock('bloque_colaborador2');
            }

            $equipos = $cuadrilla->equiposActivos->values();
            $total = max($equipos->count(), 1);
            $template->cloneRow('descripcion', $total);

            for ($i = 0; $i < $total; $i++) {
                $equipo = $equipos->get($i);
                $fila = $i + 1;
                $template->setValue("numero#$fila", $equipo ? $fila : '');
                $template->setValue("descripcion#$fila", $equipo?->nombre ?? 'N/A');
                $template->setValue("marca#$fila", $equipo?->marca ?? 'N/A');
                $template->setValue("modelo#$fila", $equipo?->modelo ?? 'N/A');
                $template->setValue("serie#$fila", $equipo?->serie ?? 'N/A');
            }

            $template->saveAs(public_path($relativa));

            $this->registrarActa('equipo', $cuadrilla, $colaboradores, $relativa);
            $this->reset(['firmaResponsable', 'firmaReceptor']);

            return response()->download(public_path($relativa));
        } finally {
            File::delete(array_filter([$rutaResp, $rutaRec]));
        }
    }

    public function actaDescargo(int $cuaId)
    {
        $this->autorizarAdmin();

        // Solo asignaciones vigentes (no el historial)
        $cuadrilla = $this->cuadrillasBase()->with(['equiposActivos', 'usersActivos' => fn($q) => $q->orderBy('cuadrilla_user.id')])->find($cuaId);
        $plantilla = public_path('templates/descargo_cuadrilla_equipo.docx');

        if (!$cuadrilla) {
            $this->notificar('error', 'Cuadrilla no encontrada');
            return;
        }
        if (!$this->plantillaExiste($plantilla)) {
            return;
        }

        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        $TBS = new \clsTinyButStrong;
        $TBS->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $TBS->LoadTemplate($plantilla, OPENTBS_ALREADY_UTF8);

        $colaboradores = $cuadrilla->usersActivos->take(2)->values();
        $TBS->MergeField('cuadrilla.colaborador1', $colaboradores[0]->name ?? 'N/A');
        $TBS->MergeField('cuadrilla.colaborador2', $colaboradores[1]->name ?? 'N/A');
        $TBS->MergeField('cuadrilla.cedula1', $colaboradores[0]->cedula ?? 'N/A');
        $TBS->MergeField('cuadrilla.cedula2', $colaboradores[1]->cedula ?? 'N/A');
        $TBS->MergeField('cuadrilla.nombre', $cuadrilla->cua_nombre);
        $TBS->MergeField('usu.nombre', $cuadrilla->cua_nombre);
        $TBS->MergeField('fecha', now()->format('d/m/Y'));

        $equipos = $cuadrilla->equiposActivos->values();
        $total = max($equipos->count(), self::MIN_FILAS_ACTA_DESCARGO);

        for ($i = 0; $i < $total; $i++) {
            $equipo = $equipos->get($i);
            $TBS->MergeField("equipos.descripcion_$i", $equipo?->nombre ?? 'N/A');
            $TBS->MergeField("equipos.marca_$i", $equipo?->marca ?? 'N/A');
            $TBS->MergeField("equipos.modelo_$i", $equipo?->modelo ?? 'N/A');
            $TBS->MergeField("equipos.serie_$i", $equipo?->serie ?? 'N/A');
        }

        File::ensureDirectoryExists(public_path('actas/entrega_equiposUsuarios'));
        $ruta = public_path('actas/entrega_equiposUsuarios/acta_descargo_equipo_' . str($cuadrilla->cua_nombre)->slug('_') . '_' . now()->format('Ymd_His') . '.docx');
        $TBS->Show(OPENTBS_FILE, $ruta);

        return response()->download($ruta)->deleteFileAfterSend();
    }

    /* ---------------- Auxiliares ---------------- */

    private function autorizarAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('Admin'), 403);
    }

    private function seleccionarCuadrilla(int $cuaId): void
    {
        $this->autorizarAdmin();
        abort_unless($this->cuadrillasBase()->whereKey($cuaId)->exists(), 404);
        $this->cuaIdSeleccionado = $cuaId;
        unset($this->cuadrillaSeleccionada);
    }

    private function cuadrillaParaActa(int $cuaId, array $tipos): ?Cuadrilla
    {
        $cuadrilla = $this->cuadrillasBase()->with([
            'usersActivos' => fn($q) => $q->orderBy('cuadrilla_user.id'),
            'equiposActivos' => fn($q) => $q->whereIn('equipos.tipo_equipo_id', $tipos),
        ])->find($cuaId);

        if (!$cuadrilla) {
            $this->notificar('error', 'Cuadrilla no encontrada');
        }

        return $cuadrilla;
    }

    private function plantillaExiste(string $ruta): bool
    {
        if (!file_exists($ruta)) {
            $this->notificar('error', 'Plantilla no encontrada', basename($ruta));
            return false;
        }

        return true;
    }

    private function motivo(?string $motivo): string
    {
        return mb_substr(trim((string) $motivo), 0, 255) ?: self::MOTIVO_DEFAULT;
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $payload = ['icon' => $icono, 'title' => $titulo, 'text' => $texto];

        if ($icono === 'success') {
            $payload += ['toast' => true, 'position' => 'top-end', 'timer' => 3000, 'showConfirmButton' => false];
        }

        $this->dispatch('swal', $payload);
    }

    private function registrarActa(string $tipo, Cuadrilla $cuadrilla, $colaboradores, string $ruta): void
    {
        ActaFirmada::create([
            'tipo'               => $tipo,
            'cuadrilla_id'       => $cuadrilla->id,
            'responsable_id'     => $colaboradores[0]->id ?? null,
            'receptor_id'        => $colaboradores[1]->id ?? null,
            'cedula_responsable' => $colaboradores[0]->cedula ?? null,
            'cedula_receptor'    => $colaboradores[1]->cedula ?? null,
            'ruta_docx'          => $ruta,
            'firmado_en'         => now(),
        ]);
    }

    private function guardarFirmaComoArchivo(?string $base64): ?string
    {
        if (!$base64 || !str_starts_with($base64, 'data:image/png;base64,')) {
            return null;
        }

        $imagen = base64_decode(substr($base64, strlen('data:image/png;base64,')), true);
        if ($imagen === false) {
            return null;
        }

        File::ensureDirectoryExists(storage_path('app/tmp'));
        $ruta = storage_path('app/tmp/firma_' . uniqid('', true) . '.png');
        File::put($ruta, $imagen);

        return $ruta;
    }

    private function resumen(): array
    {
        $base = fn() => $this->cuadrillasBase();

        return [
            'total' => $base()->count(),
            'sin_integrantes' => $base()->whereDoesntHave('usersActivos')->count(),
            'sin_equipos' => $base()->whereDoesntHave('equiposActivos')->count(),
            'sin_comprobante' => $base()->whereNull('ruta_comprobante')->count(),
        ];
    }

    public function render()
    {
        $term = trim($this->search);
        $ciudadFija = array_key_exists((string) $this->rol(), Cuadrilla::CIUDAD_POR_ROL);

        $cuadrillas = $this->cuadrillasBase()
            ->select('id', 'cua_nombre', 'cua_ciudad', 'estado', 'ruta_comprobante')
            ->with([
                'usersActivos' => fn($q) => $q->select('users.id', 'users.name', 'users.cedula')
                    ->orderBy('cuadrilla_user.id'),
                'equiposActivos' => fn($q) => $q->select('equipos.id', 'equipos.nombre', 'equipos.marca', 'equipos.serie', 'equipos.tipo_equipo_id'),
            ])
            ->when($term !== '', function ($query) use ($term) {
                $like = "%{$term}%";
                $query->where(fn($q) => $q->where('cua_nombre', 'like', $like)
                    ->orWhereHas('usersActivos', fn($u) => $u->where('users.name', 'like', $like))
                    ->orWhereHas('equiposActivos', fn($e) => $e->where('equipos.serie', 'like', $like)));
            })
            ->when(!$ciudadFija && $this->ciudad !== '', fn($q) => $q->where('cua_ciudad', (int) $this->ciudad))
            ->when($this->filtro === 'sin_integrantes', fn($q) => $q->whereDoesntHave('usersActivos'))
            ->when($this->filtro === 'sin_equipos', fn($q) => $q->whereDoesntHave('equiposActivos'))
            ->when($this->filtro === 'sin_comprobante', fn($q) => $q->whereNull('ruta_comprobante'))
            ->orderBy('cua_nombre')
            ->paginate(self::POR_PAGINA);

        return view('livewire.equipos-cuadrillas', [
            'cuadrillas' => $cuadrillas,
            'resumen' => $this->resumen(),
            'ciudadFija' => $ciudadFija,
            'esAdmin' => auth()->user()->hasRole('Admin'),
            'hayFiltros' => $term !== '' || $this->ciudad !== '' || $this->filtro !== '',
        ]);
    }
}
