<?php

namespace App\Livewire\Admin\Cuadrillas;

use App\Models\Cuadrilla;
use App\Models\Grupo;
use App\Models\User;
use App\Services\CuadrillaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class CuadrillaForm extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $cuadrillaId = null;

    public string $cua_nombre = '';
    public int $cua_empresa = 1;
    public int $cua_ciudad = 1;

    /** IDs de los integrantes activos deseados. */
    public array $miembros = [];

    /** Estado guardado, para detectar cambios. */
    #[Locked]
    public array $original = [];

    public string $motivoSalida = '';
    public string $searchUsuarios = '';

    public function mount(?Cuadrilla $cuadrilla = null): void
    {
        if ($cuadrilla?->exists) {
            abort_unless(auth()->user()->hasRole('Admin'), 403, 'No tienes permisos para editar cuadrillas.');

            $this->cuadrillaId = $cuadrilla->id;
            $this->cua_nombre = (string) $cuadrilla->cua_nombre;
            $this->cua_empresa = (int) $cuadrilla->cua_empresa ?: 1;
            $this->cua_ciudad = (int) $cuadrilla->cua_ciudad ?: 1;
            $this->miembros = $this->activosGuardados();
        } elseif ($ciudadRol = Cuadrilla::CIUDAD_POR_ROL[auth()->user()->getRoleNames()->first()] ?? null) {
            $this->cua_ciudad = $ciudadRol;
        }

        $this->original = [
            'cua_nombre' => $this->cua_nombre,
            'cua_empresa' => $this->cua_empresa,
            'cua_ciudad' => $this->cua_ciudad,
            'miembros' => $this->miembros,
        ];
    }

    private function activosGuardados(): array
    {
        return DB::table('cuadrilla_user')
            ->where('cuadrilla_id', $this->cuadrillaId)
            ->whereNull('fecha_fin')
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    protected function rules(): array
    {
        return [
            'cua_nombre' => [
                'required', 'string', 'max:255',
                Rule::unique('cuadrillas', 'cua_nombre')->ignore($this->cuadrillaId),
            ],
            'cua_empresa' => ['required', Rule::in(array_keys(Cuadrilla::EMPRESAS))],
            'cua_ciudad' => ['required', Rule::in(array_keys(Cuadrilla::CIUDADES))],
            'miembros' => ['array'],
            'miembros.*' => ['integer', 'exists:users,id'],
            'motivoSalida' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'cua_nombre.required' => 'El nombre de la cuadrilla es obligatorio.',
            'cua_nombre.unique' => 'Ya existe una cuadrilla con ese nombre.',
        ];
    }

    public function updatedCuaNombre(): void
    {
        $this->validateOnly('cua_nombre');
    }

    public function updatingSearchUsuarios(): void
    {
        $this->resetPage('usuariosPage');
    }

    /* ---------------- Integrantes ---------------- */

    public function agregar(int $userId): void
    {
        if (!in_array($userId, $this->miembros, true)) {
            $this->miembros[] = $userId;
        }
    }

    public function quitar(int $userId): void
    {
        $this->miembros = array_values(array_diff($this->miembros, [$userId]));
    }

    public function descartarCambios(): void
    {
        $this->cua_nombre = $this->original['cua_nombre'];
        $this->cua_empresa = $this->original['cua_empresa'];
        $this->cua_ciudad = $this->original['cua_ciudad'];
        $this->miembros = $this->original['miembros'];
        $this->motivoSalida = '';
        $this->resetValidation();
    }

    /* ---------------- Guardar ---------------- */

    public function guardar(CuadrillaService $service)
    {
        if ($this->cuadrillaId) {
            abort_unless(auth()->user()->hasRole('Admin'), 403);
        } elseif ($ciudadRol = Cuadrilla::CIUDAD_POR_ROL[auth()->user()->getRoleNames()->first()] ?? null) {
            $this->cua_ciudad = $ciudadRol; // un operador solo crea cuadrillas de su ciudad
        }

        $this->cua_nombre = trim($this->cua_nombre);
        $this->validate();

        $resultado = $service->guardar(
            $this->cuadrillaId ? Cuadrilla::findOrFail($this->cuadrillaId) : null,
            [
                'cua_nombre' => $this->cua_nombre,
                'cua_empresa' => $this->cua_empresa,
                'cua_ciudad' => $this->cua_ciudad,
            ],
            $this->miembros,
            $this->motivoSalida,
        );

        $accion = $this->cuadrillaId ? 'actualizada' : 'creada';

        session()->flash('swal', $resultado['omitidos']
            ? [
                'icon' => 'warning',
                'title' => "Cuadrilla {$accion}",
                'html' => 'Estos colaboradores no se asignaron porque ya están activos en otra cuadrilla: <b>'
                    . e(implode(', ', $resultado['omitidos'])) . '</b>',
            ]
            : [
                'icon' => 'success',
                'title' => "Cuadrilla {$accion}",
                'text' => $resultado['cuadrilla']->cua_nombre,
                'position' => 'top-end',
                'toast' => true,
                'timer' => 3000,
                'showConfirmButton' => false,
            ]);

        return $this->redirectRoute('admin.cuadrillas.index');
    }

    /* ---------------- Datos para la vista ---------------- */

    private function cambios(): array
    {
        $o = $this->original;

        return [
            'datos' => $this->cua_nombre !== $o['cua_nombre']
                || $this->cua_empresa !== $o['cua_empresa']
                || $this->cua_ciudad !== $o['cua_ciudad'],
            'entran' => array_values(array_diff($this->miembros, $o['miembros'])),
            'salen' => array_values(array_diff($o['miembros'], $this->miembros)),
        ];
    }

    public function render()
    {
        $cuadrilla = $this->cuadrillaId
            ? Cuadrilla::with([
                'equiposActivos:equipos.id,nombre,marca,modelo,serie',
                'usersHistoricos' => fn($q) => $q->select('users.id', 'users.name')
                    ->orderByDesc('cuadrilla_user.fecha_fin')->limit(15),
            ])->find($this->cuadrillaId)
            : null;

        $cambios = $this->cambios();

        // Integrantes a mostrar: los deseados + los que se retirarán.
        $ids = array_unique([...$this->miembros, ...$cambios['salen']]);
        $usuarios = User::whereIn('id', $ids)->get(['id', 'name', 'cedula', 'email'])->keyBy('id');
        $desde = $this->cuadrillaId
            ? DB::table('cuadrilla_user')->where('cuadrilla_id', $this->cuadrillaId)
                ->whereNull('fecha_fin')->pluck('fecha_inicio', 'user_id')->all()
            : [];

        $disponibles = User::query()
            ->select('id', 'name', 'cedula', 'email')
            ->where('estado', 1)
            ->whereDoesntHave('cuadrillas', fn($q) => $q->whereNull('cuadrilla_user.fecha_fin'))
            ->whereNotIn('id', $this->miembros ?: [0])
            ->when(trim($this->searchUsuarios), fn($q, $t) => $q->where(fn($q) => $q
                ->where('name', 'like', "%{$t}%")
                ->orWhere('cedula', 'like', "%{$t}%")
                ->orWhere('email', 'like', "%{$t}%")))
            ->orderBy('name')
            ->paginate(8, pageName: 'usuariosPage');

        return view('livewire.admin.cuadrillas.cuadrilla-form', [
            'cuadrilla' => $cuadrilla,
            'usuarios' => $usuarios,
            'desde' => $desde,
            'disponibles' => $disponibles,
            'cambios' => $cambios,
            'hayCambios' => $cambios['datos'] || $cambios['entran'] || $cambios['salen'],
            'grupoNombre' => Grupo::find(Cuadrilla::GRUPO_POR_CIUDAD[$this->cua_ciudad] ?? null)?->nombre,
            'ciudadFija' => array_key_exists(auth()->user()->getRoleNames()->first(), Cuadrilla::CIUDAD_POR_ROL)
                && !$this->cuadrillaId,
        ]);
    }
}
