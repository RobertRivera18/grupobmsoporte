<?php

namespace App\Livewire;
use App\Models\Equipos;
use App\Models\HistorialAsignacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpWord\TemplateProcessor;

class UsuariosEquipos extends Component
{
    use WithPagination, WithFileUploads;

    private const CARPETA_ACTAS = 'actas/entrega_equiposUsuarios';
    private const MIN_FILAS_ACTA = 7;

    public $search = '';
    public $searchEquipos = '';

    public bool $open = false;
    public bool $upload = false;
    public bool $descargar = false;
    public bool $modalFirma = false;

    public $userIdSeleccionado = null;
    public $user_id_firma = null;
    public $userIdDescarga = null;
    public bool $tieneFirma = false;
    public bool $tieneComprobante = false;
    public $archivo;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSearchEquipos()
    {
        $this->resetPage('equipoPage');
    }

    public function getEquiposDisponiblesProperty()
    {
        return Equipos::query()
            ->select('id', 'nombre', 'marca', 'modelo', 'serie')
            ->where('datos', 1)
            ->where('estado', 1)
            ->whereDoesntHave('users')
            ->when(trim($this->searchEquipos), function ($query, $texto) {
                $query->where(function ($q) use ($texto) {
                    foreach (['nombre', 'serie', 'marca', 'modelo'] as $campo) {
                        $q->orWhere($campo, 'like', "%{$texto}%");
                    }
                });
            })
            ->paginate(10, ['*'], 'equipoPage');
    }

    /* ---------------- Equipos ---------------- */

    public function agregarEquipo($userId)
    {
        $this->userIdSeleccionado = $userId;
        $this->reset('searchEquipos');
        $this->resetPage('equipoPage');
        $this->open = true;
    }

    public function asignarEquipo($equipoId)
    {
        $user = User::find($this->userIdSeleccionado);

        if (!$user) {
            $this->dispatch('error', message: 'Usuario no encontrado.');
            return;
        }
        if (!Equipos::whereKey($equipoId)->whereDoesntHave('users')->exists()) {
            $this->dispatch('error', message: 'El equipo ya no está disponible.');
            return;
        }

        DB::transaction(function () use ($user, $equipoId) {
            $user->equipos()->attach($equipoId);
            HistorialAsignacion::create([
                'equipo_id' => $equipoId,
                'user_id' => $user->id,
                'fecha_asignacion' => now(),
            ]);
        });
        $this->dispatch('success', message: 'Equipo asignado correctamente.');
    }

    public function eliminarEquipo($userId, $equipoId)
    {
        $user = User::find($userId);

        if (!$user) {
            $this->dispatch('error', message: 'Usuario no encontrado.');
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

        $this->dispatch('success', message: 'Equipo eliminado correctamente.');
    }

    /* ---------------- Comprobantes y descargas ---------------- */

    public function uploadFile($userId)
    {
        $this->reset('archivo');
        $this->resetValidation();
        $this->userIdSeleccionado = $userId;
        $this->upload = true;
    }

    public function guardarArchivo()
    {
        $this->validate([
            'archivo' => 'required|mimes:pdf,doc,docx,png,jpg,jpeg|max:50240',
        ]);

        $user = User::find($this->userIdSeleccionado);

        if (!$user) {
            $this->dispatch('error', message: 'Usuario no encontrado.');
            return;
        }

        $nombre = 'comprobante_' . $user->id . '_' . time() . '.' . $this->archivo->extension();
        $user->ruta_comprobante = $this->archivo->storeAs(self::CARPETA_ACTAS, $nombre, 'public');
        $user->save();

        $this->reset(['archivo', 'upload', 'userIdSeleccionado']);
        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => '¡Bien hecho!',
            'text' => 'El archivo se ha subido correctamente.',
        ]);
    }

    public function abrirModalDescargas($userId)
    {
        $user = User::find($userId);

        $this->userIdDescarga = $user?->id;
        $this->tieneFirma = $user && $this->rutaFirma($user) !== null;
        $this->tieneComprobante = $user && $this->rutaComprobante($user) !== null;
        $this->descargar = $this->tieneFirma || $this->tieneComprobante;

        if (!$this->descargar) {
            $this->dispatch('error', message: 'No existen archivos para descargar.');
        }
    }

    public function descargarFirma()
    {
        $user = User::find($this->userIdDescarga);
        $ruta = $user ? $this->rutaFirma($user) : null;

        if (!$ruta) {
            $this->dispatch('error', message: 'El acta firmada no existe.');
            return;
        }

        return response()->download($ruta, 'Acta_Entrega_' . Str::slug($user->name) . '.docx');
    }

    public function descargarComprobante()
    {
        $user = User::find($this->userIdDescarga);
        $ruta = $user ? $this->rutaComprobante($user) : null;

        if (!$ruta) {
            $this->dispatch('error', message: 'El comprobante no existe.');
            return;
        }

        return response()->download($ruta);
    }

    /* ---------------- Actas ---------------- */

    public function generar($userId)
    {
        $user = User::with('equipos')->find($userId);

        if (!$user) {
            $this->dispatch('error', message: 'Usuario no encontrado.');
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
            foreach (['descripcion', 'marca', 'modelo', 'serie'] as $campo) {
                $TBS->MergeField("equipos.{$campo}_$i", $fila[$campo]);
            }
        }

        $ruta = $this->rutaNuevaActa('acta_entrega_equipo_', $user);
        $TBS->Show(OPENTBS_FILE, $ruta);

        return response()->download($ruta);
    }

    public function guardarYDescargarFirmado($dataUrl)
    {
        $user = User::with('equipos')->find($this->user_id_firma);

        if (!$user) {
            $this->dispatch('error', message: 'Usuario no encontrado.');
            return;
        }

        $prefijo = 'data:image/png;base64,';
        $imagen = str_starts_with((string) $dataUrl, $prefijo)
            ? base64_decode(substr($dataUrl, strlen($prefijo)), true)
            : false;

        if ($imagen === false) {
            $this->dispatch('error', message: 'Formato de firma inválido.');
            return;
        }

        $plantilla = public_path('templates/acta_entregaequipo_nuevo.docx');
        if (!File::exists($plantilla)) {
            $this->dispatch('error', message: 'Plantilla no encontrada.');
            return;
        }

        File::ensureDirectoryExists(storage_path('app/temp_firmas'));
        $temporal = storage_path('app/temp_firmas/firma_' . $user->id . '_' . uniqid() . '.png');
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
                foreach (['descripcion', 'marca', 'modelo', 'serie'] as $campo) {
                    $template->setValue("{$campo}#$n", $fila[$campo]);
                }
            }

            $ruta = $this->rutaNuevaActa('acta_firmada_', $user);
            $template->saveAs($ruta);
        } finally {
            File::delete($temporal);
        }

        $user->ruta_firma = self::CARPETA_ACTAS . '/' . basename($ruta);
        $user->save();

        $this->reset(['modalFirma', 'user_id_firma']);

        return response()->download($ruta);
    }

    /* ---------------- QR ---------------- */

    public function generar_qr($userId)
    {
        $user = User::find($userId);

        if (!$user) {
            $this->dispatch('error', message: 'Usuario no encontrado.');
            return;
        }

        require_once app_path('Libraries/barcode.php');
        $svg = (new \barcode_generator())->render_svg('qr', url("/equipoInfo/{$user->id}"), '');
        $ruta = "qrcodes/qr_{$user->id}_" . Str::slug($user->name) . '.svg';

        if ($user->qr_codigo && $user->qr_codigo !== $ruta) {
            Storage::delete($user->qr_codigo);
        }

        Storage::put($ruta, $svg);
        $user->qr_codigo = $ruta;
        $user->updated_at = now(); // cambia la versión de la imagen en la vista
        $user->save();

        $this->dispatch('success', message: 'QR generado correctamente.');
    }

    /* ---------------- Auxiliares ---------------- */

    private function filasEquipos(User $user, int $minimo): array
    {
        $filas = $user->equipos->map(fn($e) => [
            'descripcion' => $e->nombre ?? 'N/A',
            'marca' => $e->marca ?? 'N/A',
            'modelo' => $e->modelo ?? 'N/A',
            'serie' => $e->serie ?? 'N/A',
        ])->values()->all();

        $vacia = array_fill_keys(['descripcion', 'marca', 'modelo', 'serie'], 'N/A');

        return array_pad($filas, $minimo, $vacia);
    }

    private function rutaNuevaActa(string $prefijo, User $user): string
    {
        File::ensureDirectoryExists(public_path(self::CARPETA_ACTAS));

        return public_path(self::CARPETA_ACTAS . '/' . $prefijo . Str::slug($user->name, '_') . '_' . date('Ymd_His') . '.docx');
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

    public function render()
    {
        $users = User::query()
            ->select('id', 'name', 'email', 'qr_codigo', 'updated_at')
            ->where('estado', 1)
            ->with([
                'roles',
                'equipos' => fn($q) => $q->select('equipos.id', 'equipos.nombre', 'equipos.marca', 'equipos.serie'),
            ])
            ->when(trim($this->search), function ($query, $texto) {
                $like = "%{$texto}%";
                $query->where(fn($q) => $q->where('name', 'like', $like)
                    ->orWhere('cedula', 'like', $like)
                    ->orWhereHas('equipos', fn($e) => $e->where(fn($w) => $w
                        ->where('nombre', 'like', $like)
                        ->orWhere('serie', 'like', $like))));
            })
            ->paginate(10);

        return view('livewire.usuarios-equipos', compact('users'));
    }
}
