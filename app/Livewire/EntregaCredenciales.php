<?php

namespace App\Livewire;

use App\Models\Actas;
use App\Models\TipoContrato;
use App\Models\User;
use App\Notifications\CredencialCreada;
use App\Services\ActaCredencialService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EntregaCredenciales extends Component
{
    use WithPagination, WithFileUploads;

    private const PERMISO = 'Gestion de Credenciales';
    private const FILTROS = ['search', 'filtroEmpresa', 'estado'];
    private const DOMINIO_CORREO = '@coprbm.com';
    private const MAX_ARCHIVO_KB = 12288;

    // Filtros del listado
    #[Url(except: '')] public string $search = '';
    #[Url(as: 'empresa', except: '')] public string $filtroEmpresa = '';
    /** '' todas | firmada | pendiente */
    #[Url(except: '')] public string $estado = '';

    // Asistente "Nueva credencial": paso 1 elige colaborador, paso 2 completa datos.
    public bool $modalNuevo = false;
    public string $searchColaboradores = '';
    public ?int $colaboradorId = null;
    public bool $creandoColaborador = false;
    public string $nuevo_nombre = '';
    public string $nuevo_cedula = '';

    public string $empresa = '';
    public string $tipo_sangre = '';
    public $tipo_contrato_id = '';
    public $imagen;

    // Subida del comprobante firmado
    public bool $modalFirma = false;
    public ?int $actaFirmaId = null;
    public $archivo;

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTROS, true)) {
            $this->resetPage('actasPage');
        }

        if ($property === 'searchColaboradores') {
            $this->resetPage('colaboradoresPage');
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(self::FILTROS);
        $this->resetPage('actasPage');
    }

    /* ---------------------------------------------------------------------
     | Datos
     * ------------------------------------------------------------------- */

    #[Computed(persist: true)]
    public function tiposContratos()
    {
        return TipoContrato::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function colaboradores()
    {
        $termino = trim($this->searchColaboradores);

        return User::query()
            ->select(['id', 'name', 'cedula'])
            ->withCount('actasCredencial')
            ->when($termino !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$termino}%")
                ->orWhere('cedula', 'like', "%{$termino}%")))
            ->orderBy('name')
            ->paginate(8, pageName: 'colaboradoresPage');
    }

    #[Computed]
    public function colaborador(): ?User
    {
        return $this->colaboradorId
            ? User::withCount('actasCredencial')->find($this->colaboradorId, ['id', 'name', 'cedula'])
            : null;
    }

    #[Computed]
    public function actaFirma(): ?Actas
    {
        return $this->actaFirmaId ? Actas::with('user:id,name')->find($this->actaFirmaId) : null;
    }

    #[Computed]
    public function resumen(): object
    {
        return Actas::toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(ruta_firma IS NOT NULL) as firmadas')
            ->selectRaw('SUM(ruta_firma IS NULL) as pendientes')
            ->selectRaw('SUM(created_at >= ?) as mes', [now()->startOfMonth()])
            ->first();
    }

    /* ---------------------------------------------------------------------
     | Nueva credencial
     * ------------------------------------------------------------------- */

    public function abrirNuevo(): void
    {
        $this->authorize(self::PERMISO);

        $this->resetFormulario();
        $this->modalNuevo = true;
    }

    public function cerrarNuevo(): void
    {
        $this->modalNuevo = false;
        $this->resetFormulario();
    }

    public function seleccionarColaborador(int $id): void
    {
        $this->colaboradorId = User::whereKey($id)->exists() ? $id : null;
        $this->creandoColaborador = false;
        $this->resetValidation();
    }

    public function cambiarColaborador(): void
    {
        $this->colaboradorId = null;
        $this->resetValidation();
    }

    public function toggleCrearColaborador(): void
    {
        $this->creandoColaborador = !$this->creandoColaborador;

        // Prellena con lo que el usuario estaba buscando.
        if ($this->creandoColaborador && $this->nuevo_nombre === '' && $this->nuevo_cedula === '') {
            $termino = trim($this->searchColaboradores);
            if (ctype_digit($termino)) {
                $this->nuevo_cedula = $termino;
            } else {
                $this->nuevo_nombre = $termino;
            }
        }
    }

    public function crearColaborador(): void
    {
        $this->authorize(self::PERMISO);

        $datos = $this->validate([
            'nuevo_nombre' => 'required|string|min:3|max:255',
            'nuevo_cedula' => 'required|string|max:20|unique:users,cedula',
        ], [], [
            'nuevo_nombre' => 'nombre',
            'nuevo_cedula' => 'cédula',
        ]);

        $nombre = Str::squish($datos['nuevo_nombre']);

        $usuario = User::forceCreate([
            'name'     => $nombre,
            'cedula'   => trim($datos['nuevo_cedula']),
            'email'    => $this->correoDisponible($nombre),
            'password' => bcrypt(Str::random(16)),
        ]);

        $this->reset(['nuevo_nombre', 'nuevo_cedula', 'creandoColaborador']);
        $this->colaboradorId = $usuario->id;
        $this->toast('success', 'Colaborador creado y seleccionado.');
    }

    public function guardar(ActaCredencialService $service): void
    {
        $this->authorize(self::PERMISO);

        $datos = $this->validate([
            'colaboradorId'    => 'required|exists:users,id',
            'empresa'          => ['required', Rule::in(Actas::EMPRESAS)],
            'tipo_sangre'      => ['required', Rule::in(Actas::TIPOS_SANGRE)],
            'tipo_contrato_id' => 'required|exists:tipo_contratos,id',
            'imagen'           => 'nullable|image|max:' . self::MAX_ARCHIVO_KB,
        ], [], [
            'colaboradorId'    => 'colaborador',
            'tipo_sangre'      => 'tipo de sangre',
            'tipo_contrato_id' => 'tipo de contrato',
        ]);

        $rutaImagen = null;

        try {
            $rutaImagen = $this->imagen ? $service->guardarImagen($this->imagen) : null;

            $acta = DB::transaction(fn () => Actas::create([
                'user_id'          => $datos['colaboradorId'],
                'fecha_entrega'    => now(),
                'empresa'          => $datos['empresa'],
                'tipo_sangre'      => $datos['tipo_sangre'],
                'tipo_contrato_id' => $datos['tipo_contrato_id'],
                'imagen_path'      => $rutaImagen,
            ]));
        } catch (\Throwable $e) {
            if ($rutaImagen) {
                Storage::disk('public')->delete($rutaImagen);
            }
            report($e);
            $this->toast('error', 'No se pudo registrar la credencial.');

            return;
        }

        $this->notificar($acta);

        $this->cerrarNuevo();
        $this->resetPage('actasPage');
        unset($this->resumen);
        $this->toast('success', 'Credencial registrada correctamente.');
    }

    /* ---------------------------------------------------------------------
     | Acciones sobre actas
     * ------------------------------------------------------------------- */

    public function eliminar(int $id): void
    {
        $this->authorize(self::PERMISO);

        $acta = Actas::find($id);

        if (!$acta) {
            $this->toast('error', 'El acta ya no existe.');

            return;
        }

        $acta->delete(); // ActasObserver borra la imagen y el comprobante.
        unset($this->resumen);
        $this->toast('success', 'Acta eliminada.');
    }

    public function abrirFirma(int $id): void
    {
        $this->authorize(self::PERMISO);

        $this->reset('archivo');
        $this->resetValidation();
        $this->actaFirmaId = $id;
        $this->modalFirma = true;
    }

    public function cerrarFirma(): void
    {
        $this->reset(['modalFirma', 'actaFirmaId', 'archivo']);
        $this->resetValidation();
    }

    public function updatedArchivo(): void
    {
        $this->validateOnly('archivo', $this->reglasArchivo());
    }

    public function guardarFirma(ActaCredencialService $service): void
    {
        $this->authorize(self::PERMISO);
        $this->validate($this->reglasArchivo());

        $acta = $this->actaFirma;
        if (!$acta) {
            $this->cerrarFirma();
            $this->toast('error', 'El acta ya no existe.');

            return;
        }

        $reemplazo = $acta->firmada;
        $service->guardarFirma($acta, $this->archivo);

        $this->cerrarFirma();
        unset($this->resumen);
        $this->toast('success', $reemplazo ? 'Comprobante reemplazado.' : 'Comprobante firmado subido.');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     * ------------------------------------------------------------------- */

    private function reglasArchivo(): array
    {
        return ['archivo' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:' . self::MAX_ARCHIVO_KB];
    }

    private function resetFormulario(): void
    {
        $this->reset([
            'searchColaboradores', 'colaboradorId', 'creandoColaborador', 'nuevo_nombre', 'nuevo_cedula',
            'empresa', 'tipo_sangre', 'tipo_contrato_id', 'imagen',
        ]);
        $this->resetPage('colaboradoresPage');
        $this->resetValidation();
    }

    private function correoDisponible(string $nombre): string
    {
        $base = Str::slug($nombre, '.') ?: 'colaborador';
        $usados = User::where('email', 'like', $base . '%' . self::DOMINIO_CORREO)->pluck('email')->flip();

        $email = $base . self::DOMINIO_CORREO;
        for ($i = 1; isset($usados[$email]); $i++) {
            $email = $base . $i . self::DOMINIO_CORREO;
        }

        return $email;
    }

    /** Avisa a los administradores y al colaborador. Un fallo aquí no deshace el registro. */
    private function notificar(Actas $acta): void
    {
        try {
            $acta->load('user');
            $destinatarios = User::role('Admin')->get()->push($acta->user)->filter()->unique('id');

            Notification::send($destinatarios, new CredencialCreada($acta));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function toast(string $icon, string $title): void
    {
        $this->dispatch('toast', icon: $icon, title: $title);
    }

    public function render()
    {
        $actas = Actas::query()
            ->with(['user:id,name,cedula', 'tipoContrato:id,name'])
            ->buscar($this->search)
            ->estado($this->estado)
            ->when($this->filtroEmpresa !== '', fn ($q) => $q->where('empresa', $this->filtroEmpresa))
            ->latest('id')
            ->paginate(10, pageName: 'actasPage');

        return view('livewire.entrega-credenciales', [
            'actas'      => $actas,
            'hayFiltros' => $this->search !== '' || $this->filtroEmpresa !== '' || $this->estado !== '',
        ]);
    }
}
