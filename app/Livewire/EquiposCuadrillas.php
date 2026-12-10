<?php

namespace App\Livewire;

use App\Models\ActaFirmada;
use App\Models\Cuadrilla;
use App\Models\Equipos;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpWord\TemplateProcessor;

class EquiposCuadrillas extends Component
{
    use WithPagination, WithFileUploads;

    private const POR_PAGINA = 15;
    private const MIN_FILAS_ACTA_DESCARGO = 7;

    public $search = '';
    public $searchColaboradores = '';
    public $searchEquipos = '';

    public bool $open = false;
    public bool $modalEquipos = false;
    public bool $upload = false;
    public bool $opciones = false;

    public $cuaIdSeleccionado = null;
    public $archivo;

    // Las firmas viajan al servidor solo cuando se genera el acta
    public ?string $firmaResponsable = null;
    public ?string $firmaReceptor = null;
    public int $totalColaboradores = 0;
    public int $sesionFirma = 0; // reinicia el lienzo en cada apertura

    protected $listeners = ['refreshComponent' => '$refresh'];

    /* ---------------- Búsquedas ---------------- */

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSearchColaboradores()
    {
        $this->resetPage('UserPage');
    }

    public function updatingSearchEquipos()
    {
        $this->resetPage('equipoPage');
    }

    /* ---------------- Listas de los modales ---------------- */

    public function getColaboradoresDisponiblesProperty()
    {
        return User::query()
            ->select('id', 'name', 'cedula')
            ->where('estado', 1)
            ->whereDoesntHave('cuadrillas', fn($q) => $q->whereNull('cuadrilla_user.fecha_fin'))
            ->when(trim($this->searchColaboradores), function ($query, $texto) {
                $query->where(fn($q) => $q->where('name', 'like', "%{$texto}%")
                    ->orWhere('cedula', 'like', "%{$texto}%"));
            })
            ->orderBy('name')
            ->paginate(10, ['*'], 'UserPage');
    }

    public function getEquiposDisponiblesProperty()
    {
        return Equipos::query()
            ->select('id', 'nombre', 'marca', 'modelo', 'serie')
            ->whereIn('datos', [2, 3])
            ->where('estado', 1)
            ->whereDoesntHave('cuadrillas', fn($q) => $q->whereNull('equipos_cuadrilla.fecha_fin'))
            ->when(trim($this->searchEquipos), function ($query, $texto) {
                $query->where(function ($q) use ($texto) {
                    foreach (['nombre', 'serie', 'marca', 'modelo'] as $campo) {
                        $q->orWhere($campo, 'like', "%{$texto}%");
                    }
                });
            })
            ->orderBy('nombre')
            ->paginate(10, ['*'], 'equipoPage');
    }

    /* ---------------- Colaboradores ---------------- */

    public function agregarColaborador($cuaId)
    {
        $this->autorizarAdmin();
        $this->cuaIdSeleccionado = $cuaId;
        $this->reset('searchColaboradores');
        $this->resetPage('UserPage');
        $this->open = true;
    }

    public function asignarColaborador($userId)
    {
        $this->autorizarAdmin();
        $cuadrilla = Cuadrilla::find($this->cuaIdSeleccionado);
        $user = User::find($userId);

        if (!$cuadrilla || !$user) {
            $this->dispatch('error', message: 'Colaborador o cuadrilla no encontrados.');
            return;
        }

        // Evita duplicados por doble clic
        $ocupado = DB::table('cuadrilla_user')
            ->where('user_id', $user->id)
            ->whereNull('fecha_fin')
            ->exists();

        if ($ocupado) {
            $this->dispatch('error', message: 'El colaborador ya está asignado a una cuadrilla.');
            return;
        }

        $cuadrilla->users()->attach($user->id);
        $this->alerta('Asignado', 'Colaborador asignado correctamente a la cuadrilla.');
        $this->resetPage('UserPage');
    }

    public function eliminarColaborador($userId, $cuaId, $motivo = 'Desasignación manual')
    {
        $this->autorizarAdmin();

        $filas = DB::table('cuadrilla_user')
            ->where('cuadrilla_id', $cuaId)
            ->where('user_id', $userId)
            ->whereNull('fecha_fin')
            ->update(['fecha_fin' => now(), 'motivo_salida' => $motivo, 'updated_at' => now()]);

        if (!$filas) {
            $this->dispatch('error', message: 'El colaborador no se encuentra activo en esta cuadrilla.');
            return;
        }

        $this->alerta('Desasignado', 'Colaborador desasignado (se conservó el registro histórico).');
    }

    /* ---------------- Equipos ---------------- */

    public function agregarEquipo($cuaId)
    {
        $this->autorizarAdmin();
        $this->cuaIdSeleccionado = $cuaId;
        $this->reset('searchEquipos');
        $this->resetPage('equipoPage');
        $this->modalEquipos = true;
    }

    public function asignarEquipo($equipoId)
    {
        $this->autorizarAdmin();
        $cuadrilla = Cuadrilla::find($this->cuaIdSeleccionado);

        if (!$cuadrilla) {
            $this->dispatch('error', message: 'Cuadrilla no encontrada.');
            return;
        }

        $ocupado = DB::table('equipos_cuadrilla')
            ->where('equipo_id', $equipoId)
            ->whereNull('fecha_fin')
            ->exists();

        if ($ocupado) {
            $this->dispatch('error', message: 'El equipo ya está asignado a una cuadrilla.');
            return;
        }

        $cuadrilla->equipos()->attach($equipoId);
        $this->alerta('Asignado', 'Equipo asignado correctamente.');
        $this->resetPage('equipoPage');
    }

    public function eliminarEquipo($cuaId, $equipoId, $motivo = 'Desasignación manual')
    {
        $this->autorizarAdmin();

        $filas = DB::table('equipos_cuadrilla')
            ->where('cuadrilla_id', $cuaId)
            ->where('equipo_id', $equipoId)
            ->whereNull('fecha_fin')
            ->update(['fecha_fin' => now(), 'motivo_desasignacion' => $motivo, 'updated_at' => now()]);

        if (!$filas) {
            $this->dispatch('error', message: 'El equipo no está asignado activamente a esta cuadrilla.');
            return;
        }

        $this->alerta('Desasignado', 'Equipo desasignado (se conservó el registro histórico).');
    }

    /* ---------------- Comprobantes ---------------- */

    public function uploadFile($cuaId)
    {
        $this->autorizarAdmin();
        $this->reset('archivo');
        $this->resetValidation();
        $this->cuaIdSeleccionado = $cuaId;
        $this->upload = true;
    }

    public function guardarArchivo()
    {
        $this->autorizarAdmin();
        $this->validate([
            'archivo' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:50240',
        ]);

        $cuadrilla = Cuadrilla::find($this->cuaIdSeleccionado);
        if (!$cuadrilla) {
            $this->dispatch('error', message: 'Cuadrilla no encontrada.');
            return;
        }

        $nombre = 'comprobante_' . $cuadrilla->id . '_' . time() . '.' . $this->archivo->extension();
        $cuadrilla->ruta_comprobante = $this->archivo->storeAs('actas/entrega_equiposCuadrilla', $nombre, 'public');
        $cuadrilla->save();

        $this->reset(['archivo', 'upload', 'cuaIdSeleccionado']);
        $this->alerta('¡Bien hecho!', 'El archivo se ha subido correctamente.');
    }

    public function descargarArchivo($cuaId)
    {
        $this->autorizarAdmin();
        $ruta = Cuadrilla::whereKey($cuaId)->value('ruta_comprobante');

        if (!$ruta || !file_exists(storage_path('app/public/' . $ruta))) {
            $this->dispatch('error', message: 'Archivo no disponible.');
            return;
        }

        return response()->download(storage_path('app/public/' . $ruta));
    }

    /* ---------------- Actas ---------------- */

    public function abrirModalOpciones($cuaId)
    {
        $this->autorizarAdmin();
        $this->reset(['firmaResponsable', 'firmaReceptor']);
        $this->cuaIdSeleccionado = $cuaId;
        $this->totalColaboradores = DB::table('cuadrilla_user')
            ->where('cuadrilla_id', $cuaId)
            ->whereNull('fecha_fin')
            ->count();
        $this->sesionFirma++;
        $this->opciones = true;
    }

    public function cerrarModal()
    {
        $this->reset(['opciones', 'cuaIdSeleccionado', 'firmaResponsable', 'firmaReceptor', 'totalColaboradores']);
    }

    public function generar($cuaId)
    {
        $this->autorizarAdmin();

        if (!$this->firmaResponsable || !$this->firmaReceptor) {
            $this->dispatch('error', message: 'Debe capturar ambas firmas antes de generar el acta.');
            return;
        }

        $cuadrilla = Cuadrilla::with([
            'usersActivos',
            'equiposActivos' => fn($q) => $q->where('equipos.tipo_equipo_id', 4),
        ])->find($cuaId);

        if (!$cuadrilla) {
            $this->dispatch('error', message: 'Cuadrilla no encontrada.');
            return;
        }

        $plantilla = public_path('templates/acta_entregachip_nueva.docx');
        if (!file_exists($plantilla)) {
            $this->dispatch('error', message: 'Plantilla no encontrada.');
            return;
        }

        $rutaResp = $this->guardarFirmaComoArchivo($this->firmaResponsable);
        $rutaRec = $this->guardarFirmaComoArchivo($this->firmaReceptor);

        try {
            if (!$rutaResp || !$rutaRec) {
                $this->dispatch('error', message: 'No se pudo procesar una de las firmas.');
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

    public function generarActaEquipo($cuaId)
    {
        $this->autorizarAdmin();

        $cuadrilla = Cuadrilla::with([
            'usersActivos',
            'equiposActivos' => fn($q) => $q->whereIn('equipos.tipo_equipo_id', [4, 10]),
        ])->find($cuaId);

        if (!$cuadrilla) {
            $this->dispatch('error', message: 'Cuadrilla no encontrada.');
            return;
        }

        $colaboradores = $cuadrilla->usersActivos->take(2)->values();
        $conSegundo = isset($colaboradores[1]);

        if (!$this->firmaResponsable || ($conSegundo && !$this->firmaReceptor)) {
            $this->dispatch('error', message: 'Faltan firmas por capturar.');
            return;
        }

        $plantilla = public_path('templates/acta_entregaequipo_cuadrilla_nuevo.docx');
        if (!file_exists($plantilla)) {
            $this->dispatch('error', message: 'Plantilla no encontrada.');
            return;
        }

        $rutaResp = $this->guardarFirmaComoArchivo($this->firmaResponsable);
        $rutaRec = $conSegundo ? $this->guardarFirmaComoArchivo($this->firmaReceptor) : null;

        try {
            if (!$rutaResp || ($conSegundo && !$rutaRec)) {
                $this->dispatch('error', message: 'No se pudo procesar una de las firmas.');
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

    public function actaDescargo($cuaId)
    {
        $this->autorizarAdmin();
        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        // Solo asignaciones vigentes (no el historial)
        $cuadrilla = Cuadrilla::with(['equiposActivos', 'usersActivos'])->find($cuaId);

        if (!$cuadrilla) {
            $this->dispatch('error', message: 'Cuadrilla no encontrada.');
            return;
        }

        $TBS = new \clsTinyButStrong;
        $TBS->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $TBS->LoadTemplate(public_path('templates/descargo_cuadrilla_equipo.docx'), OPENTBS_ALREADY_UTF8);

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

    private function alerta(string $titulo, string $texto): void
    {
        $this->dispatch('swal', ['icon' => 'success', 'title' => $titulo, 'text' => $texto]);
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

    public function render()
    {
        $user = auth()->user();

        // Solo las columnas que usa la vista
        $cuadrillas = Cuadrilla::query()
            ->select('id', 'cua_nombre', 'cua_ciudad')
            ->with([
            'usersActivos' => fn($q) => $q->select('users.id', 'users.name'),
            'equiposActivos' => fn($q) => $q->select('equipos.id', 'equipos.nombre', 'equipos.marca', 'equipos.serie'),
            ])
            ->when(trim($this->search), function ($query, $texto) {
                $like = "%{$texto}%";
                $query->where(fn($q) => $q->where('cua_nombre', 'like', $like)
                    ->orWhereHas('usersActivos', fn($u) => $u->where('name', 'like', $like))
                    ->orWhereHas('equiposActivos', fn($e) => $e->where('serie', 'like', $like)));
            })
            ->when($user->hasRole('operador1'), fn($q) => $q->where('cua_ciudad', 1))
            ->when($user->hasRole('operador2'), fn($q) => $q->where('cua_ciudad', 2))
            ->latest('id')
            ->paginate(self::POR_PAGINA);

        return view('livewire.equipos-cuadrillas', [
            'cuadrillas' => $cuadrillas,
            'esAdmin' => $user->hasRole('Admin'),
        ]);
    }
}