<?php

namespace App\Livewire;

use App\Models\Equipos;
use App\Models\HistorialAsignacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpWord\TemplateProcessor;

class UsuariosEquipos extends Component
{
    use WithPagination, WithFileUploads;

    private const POR_PAGINA = 12;
    private const CARPETA_ACTAS = 'actas/entrega_equiposUsuarios';
    private const MIN_FILAS_ACTA = 7;
    private const CAMPOS_ACTA = ['descripcion', 'marca', 'modelo', 'serie'];

    #[Url(except: '')]
    public string $search = '';

    /** '' | con_equipos | sin_equipos | sin_acta */
    #[Url(except: '')]
    public string $filtro = '';

    public string $searchEquipos = '';

    public bool $open = false;
    public bool $upload = false;
    public bool $descargar = false;
    public bool $modalFirma = false;

    #[Locked]
    public ?int $userIdSeleccionado = null;

    #[Locked]
    public ?int $userIdDescarga = null;

    #[Locked]
    public bool $tieneFirma = false;

    #[Locked]
    public bool $tieneComprobante = false;

    public $archivo;

    /* ---------------- Filtros ---------------- */

    public function updating($propiedad): void
    {
        match ($propiedad) {
            'search', 'filtro' => $this->resetPage(),
            'searchEquipos' => $this->resetPage('equipoPage'),
            default => null,
        };
    }

    public function limpiarFiltros(): void
    {
        $this->reset('search', 'filtro');
        $this->resetPage();
    }

    /* ---------------- Datos computados ---------------- */

    #[Computed]
    public function usuarioSeleccionado(): ?User
    {
        return $this->userIdSeleccionado
            ? User::select('id', 'name', 'cedula')->withCount('equipos')->find($this->userIdSeleccionado)
            : null;
    }

    #[Computed]
    public function equiposDisponibles()
    {
        $texto = trim($this->searchEquipos);

        return $this->equiposLibres()
            ->select('id', 'nombre', 'marca', 'modelo', 'serie')
            ->when($texto !== '', function ($query) use ($texto) {
                $query->where(function ($q) use ($texto) {
                    foreach (['nombre', 'serie', 'marca', 'modelo'] as $campo) {
                        $q->orWhere($campo, 'like', "%{$texto}%");
                    }
                });
            })
            ->orderBy('nombre')
            ->paginate(10, ['*'], 'equipoPage');
    }

    /* ---------------- Equipos ---------------- */

    public function agregarEquipo(int $userId): void
    {
        $this->userIdSeleccionado = $userId;
        $this->reset('searchEquipos');
        $this->resetPage('equipoPage');
        unset($this->usuarioSeleccionado);
        $this->open = true;
    }

    public function asignarEquipo(int $equipoId): void
    {
        $user = User::find($this->userIdSeleccionado);

        if (!$user) {
            $this->notificar('error', 'Usuario no encontrado.');
            return;
        }

        $asignado = DB::transaction(function () use ($user, $equipoId) {
            // Bloquea la fila para evitar que dos operadores asignen el mismo equipo a la vez
            $equipo = $this->equiposLibres()->whereKey($equipoId)->lockForUpdate()->first();

            if (!$equipo) {
                return false;
            }

            $user->equipos()->attach($equipo->id);
            HistorialAsignacion::create([
                'equipo_id' => $equipo->id,
                'user_id' => $user->id,
                'fecha_asignacion' => now(),
            ]);

            return true;
        });

        unset($this->usuarioSeleccionado);

        $asignado
            ? $this->notificar('success', 'Equipo asignado')
            : $this->notificar('warning', 'El equipo ya no está disponible.');
    }

    public function eliminarEquipo(int $userId, int $equipoId): void
    {
        $user = User::find($userId);

        if (!$user) {
            $this->notificar('error', 'Usuario no encontrado.');
            return;
        }

        DB::transaction(function () use ($user, $equipoId) {
            $user->equipos()->detach($equipoId);

            HistorialAsignacion::where('equipo_id', $equipoId)
                ->where('user_id', $user->id)
                ->whereNull('fecha_desasignacion')
                ->latest()
                ->first()
                ?->forceFill(['fecha_desasignacion' => now()])
                ->save();
        });

        $this->notificar('success', 'Equipo desasignado');
    }

    /* ---------------- Comprobantes y descargas ---------------- */

    public function uploadFile(int $userId): void
    {
        $this->reset('archivo');
        $this->resetValidation();
        $this->userIdSeleccionado = $userId;
        unset($this->usuarioSeleccionado);
        $this->upload = true;
    }

    public function guardarArchivo(): void
    {
        $this->validate(
            ['archivo' => 'required|file|mimes:pdf,doc,docx,png,jpg,jpeg|max:50240'],
            [
                'archivo.required' => 'Selecciona un archivo.',
                'archivo.mimes' => 'Formato no permitido (PDF, Word o imagen).',
                'archivo.max' => 'El archivo supera los 50 MB.',
            ]
        );

        $user = User::find($this->userIdSeleccionado);

        if (!$user) {
            $this->notificar('error', 'Usuario no encontrado.');
            return;
        }

        $anterior = $user->ruta_comprobante;
        $nombre = 'comprobante_' . $user->id . '_' . time() . '.' . $this->archivo->extension();
        $user->ruta_comprobante = $this->archivo->storeAs(self::CARPETA_ACTAS, $nombre, 'public');
        $user->save();

        // El comprobante reemplazado queda huérfano: se elimina
        if ($anterior && $anterior !== $user->ruta_comprobante) {
            Storage::disk('public')->delete($anterior);
        }

        $this->reset(['archivo', 'upload', 'userIdSeleccionado']);
        $this->notificar('success', 'Comprobante subido');
    }

    public function abrirModalDescargas(int $userId)
    {
        $user = User::select('id', 'name', 'ruta_firma', 'ruta_comprobante')->find($userId);

        $firma = $user ? $this->rutaFirma($user) : null;
        $comprobante = $user ? $this->rutaComprobante($user) : null;

        if (!$firma && !$comprobante) {
            $this->notificar('info', 'Sin documentos', 'Este usuario no tiene actas firmadas ni comprobantes.');
            return;
        }

        // Con un único documento se descarga directo, sin pasos intermedios
        if (!$firma || !$comprobante) {
            return $firma
                ? response()->download($firma, $this->nombreActaFirmada($user))
                : response()->download($comprobante);
        }

        $this->userIdDescarga = $user->id;
        $this->tieneFirma = true;
        $this->tieneComprobante = true;
        $this->descargar = true;
    }

    public function descargarFirma()
    {
        $user = User::find($this->userIdDescarga);
        $ruta = $user ? $this->rutaFirma($user) : null;

        if (!$ruta) {
            $this->notificar('error', 'El acta firmada no existe.');
            return;
        }

        return response()->download($ruta, $this->nombreActaFirmada($user));
    }

    public function descargarComprobante()
    {
        $user = User::find($this->userIdDescarga);
        $ruta = $user ? $this->rutaComprobante($user) : null;

        if (!$ruta) {
            $this->notificar('error', 'El comprobante no existe.');
            return;
        }

        return response()->download($ruta);
    }

    /* ---------------- Actas ---------------- */

    public function generar(int $userId)
    {
        $user = User::with('equipos:equipos.id,nombre,marca,modelo,serie')->find($userId);

        if (!$user) {
            $this->notificar('error', 'Usuario no encontrado.');
            return;
        }

        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        $TBS = new \clsTinyButStrong;
        $TBS->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $TBS->LoadTemplate(public_path('templates/acta_entregaequipo.docx'), OPENTBS_ALREADY_UTF8);

        $TBS->MergeField('usu.nombre', $user->name);
        $TBS->MergeField('cedula', $user->cedula);
        $TBS->MergeField('fecha', date('d/m/Y'));

        foreach ($this->filasEquipos($user, self::MIN_FILAS_ACTA) as $i => $fila) {
            foreach (self::CAMPOS_ACTA as $campo) {
                $TBS->MergeField("equipos.{$campo}_$i", $fila[$campo]);
            }
        }

        // El acta sin firmar es solo un borrador imprimible: no se conserva en disco
        File::ensureDirectoryExists(storage_path('app/tmp'));
        $ruta = storage_path('app/tmp/acta_entrega_equipo_' . Str::slug($user->name, '_') . '_' . date('Ymd_His') . '.docx');
        $TBS->Show(OPENTBS_FILE, $ruta);

        return response()->download($ruta)->deleteFileAfterSend();
    }

    public function guardarYDescargarFirmado(int $userId, $dataUrl)
    {
        $user = User::with('equipos:equipos.id,nombre,marca,modelo,serie')->find($userId);

        if (!$user) {
            $this->notificar('error', 'Usuario no encontrado.');
            return;
        }

        $prefijo = 'data:image/png;base64,';
        $imagen = str_starts_with((string) $dataUrl, $prefijo)
            ? base64_decode(substr($dataUrl, strlen($prefijo)), true)
            : false;

        if ($imagen === false) {
            $this->notificar('error', 'Formato de firma inválido.');
            return;
        }

        $plantilla = public_path('templates/acta_entregaequipo_nuevo.docx');
        if (!File::exists($plantilla)) {
            $this->notificar('error', 'Plantilla no encontrada.');
            return;
        }

        File::ensureDirectoryExists(storage_path('app/tmp'));
        $temporal = storage_path('app/tmp/firma_' . $user->id . '_' . uniqid() . '.png');
        File::put($temporal, $imagen);

        try {
            $template = new TemplateProcessor($plantilla);
            $template->setValue('nombre', $user->name);
            $template->setValue('cedula', $user->cedula ?? 'N/A');
            $template->setValue('fecha', date('d/m/Y'));
            $template->setImageValue('firma', ['path' => $temporal, 'width' => 200, 'height' => 60, 'ratio' => true]);

            $filas = $this->filasEquipos($user, 1);
            $template->cloneRow('descripcion', count($filas));

            foreach ($filas as $i => $fila) {
                $n = $i + 1;
                $template->setValue("numero#$n", $n);
                foreach (self::CAMPOS_ACTA as $campo) {
                    $template->setValue("{$campo}#$n", $fila[$campo]);
                }
            }

            // Ruta relativa a public/: la consume también ConsultasIndex
            File::ensureDirectoryExists(public_path(self::CARPETA_ACTAS));
            $relativa = self::CARPETA_ACTAS . '/acta_firmada_' . Str::slug($user->name, '_') . '_' . date('Ymd_His') . '.docx';
            $template->saveAs(public_path($relativa));
        } finally {
            File::delete($temporal);
        }

        $user->ruta_firma = $relativa;
        $user->save();

        $this->modalFirma = false;
        $this->notificar('success', 'Acta firmada generada');

        return response()->download(public_path($relativa), $this->nombreActaFirmada($user));
    }

    /* ---------------- QR ---------------- */

    public function generar_qr(int $userId): void
    {
        $user = User::find($userId);

        if (!$user) {
            $this->notificar('error', 'Usuario no encontrado.');
            return;
        }

        require_once app_path('Libraries/barcode.php');
        $svg = (new \barcode_generator())->render_svg('qr', url("/equipoInfo/{$user->id}"), '');
        $ruta = "qrcodes/qr_{$user->id}_" . Str::slug($user->name) . '.svg';
        $disco = Storage::disk('public');

        if ($user->qr_codigo && $user->qr_codigo !== $ruta) {
            $disco->delete($user->qr_codigo);
        }

        $disco->put($ruta, $svg);
        $user->qr_codigo = $ruta;
        $user->updated_at = now(); // cambia la versión de la imagen en la vista
        $user->save();

        $this->notificar('success', 'QR generado');
    }

    /* ---------------- Auxiliares ---------------- */

    private function usuariosBase(): Builder
    {
        return User::query()->where('estado', 1);
    }

    private function equiposLibres(): Builder
    {
        return Equipos::query()
            ->where('datos', 1)
            ->where('estado', 1)
            ->whereDoesntHave('users');
    }

    private function filasEquipos(User $user, int $minimo): array
    {
        $filas = $user->equipos->map(fn($e) => [
            'descripcion' => $e->nombre ?? 'N/A',
            'marca' => $e->marca ?? 'N/A',
            'modelo' => $e->modelo ?? 'N/A',
            'serie' => $e->serie ?? 'N/A',
        ])->values()->all();

        return array_pad($filas, $minimo, array_fill_keys(self::CAMPOS_ACTA, 'N/A'));
    }

    private function nombreActaFirmada(User $user): string
    {
        return 'Acta_Entrega_' . Str::slug($user->name) . '.docx';
    }

    private function rutaFirma(User $user): ?string
    {
        $ruta = $user->ruta_firma ? public_path($user->ruta_firma) : null;

        return $ruta && File::exists($ruta) ? $ruta : null;
    }

    private function rutaComprobante(User $user): ?string
    {
        $ruta = $user->ruta_comprobante ? storage_path('app/public/' . $user->ruta_comprobante) : null;

        return $ruta && File::exists($ruta) ? $ruta : null;
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $payload = ['icon' => $icono, 'title' => $titulo, 'text' => $texto];

        if ($icono === 'success') {
            $payload += ['toast' => true, 'position' => 'top-end', 'timer' => 3000, 'showConfirmButton' => false];
        }

        $this->dispatch('swal', $payload);
    }

    private function resumen(): array
    {
        $tieneEquipos = 'EXISTS(SELECT 1 FROM equipos_user eu WHERE eu.user_id = users.id)';

        // Un solo recorrido de la tabla para todos los contadores
        $fila = $this->usuariosBase()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("COALESCE(SUM({$tieneEquipos}), 0) as con_equipos")
            ->selectRaw("COALESCE(SUM(ruta_firma IS NULL AND {$tieneEquipos}), 0) as sin_acta")
            ->first();

        $total = (int) $fila->total;
        $conEquipos = (int) $fila->con_equipos;

        return [
            'total' => $total,
            'con_equipos' => $conEquipos,
            'sin_equipos' => $total - $conEquipos,
            'sin_acta' => (int) $fila->sin_acta,
            'disponibles' => $this->equiposLibres()->count(),
        ];
    }

    public function render()
    {
        $texto = trim($this->search);

        $users = $this->usuariosBase()
            ->select('id', 'name', 'email', 'cedula', 'qr_codigo', 'ruta_firma', 'ruta_comprobante', 'updated_at')
            ->with([
                'roles:id,name',
                'equipos' => fn($q) => $q->select('equipos.id', 'equipos.nombre', 'equipos.marca', 'equipos.modelo', 'equipos.serie')
                    ->orderBy('equipos.nombre'),
            ])
            ->when($texto !== '', function ($query) use ($texto) {
                $like = "%{$texto}%";
                $query->where(fn($q) => $q->where('name', 'like', $like)
                    ->orWhere('cedula', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhereHas('equipos', fn($e) => $e->where(fn($w) => $w
                        ->where('equipos.nombre', 'like', $like)
                        ->orWhere('equipos.serie', 'like', $like))));
            })
            ->when($this->filtro === 'con_equipos', fn($q) => $q->whereHas('equipos'))
            ->when($this->filtro === 'sin_equipos', fn($q) => $q->whereDoesntHave('equipos'))
            ->when($this->filtro === 'sin_acta', fn($q) => $q->whereNull('ruta_firma')->whereHas('equipos'))
            ->orderBy('name')
            ->paginate(self::POR_PAGINA);

        return view('livewire.usuarios-equipos', [
            'users' => $users,
            'resumen' => $this->resumen(),
            'hayFiltros' => $texto !== '' || $this->filtro !== '',
        ]);
    }
}
