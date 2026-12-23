<?php

namespace App\Livewire;

use App\Models\SalidaEquipo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class SalidaEquipos extends Component
{
    private const MOTIVO_MAX = 1000;

    public ?int $equipo_id = null;
    public string $fecha_salida_solicitada = '';
    public string $fecha_retorno_estimada = '';
    public bool $indefinido = false;
    public string $motivo = '';

    public function mount(): void
    {
        $this->fecha_salida_solicitada = today()->toDateString();
    }

    /** Equipos asignados al usuario, marcando los que ya tienen una solicitud en curso. */
    #[Computed]
    public function equipos()
    {
        return Auth::user()
            ->equipos()
            ->select('equipos.id', 'equipos.nombre', 'equipos.marca', 'equipos.modelo', 'equipos.serie')
            ->withExists(['salidas as en_curso' => fn($q) => $q->activas()])
            ->orderBy('equipos.nombre')
            ->get();
    }

    protected function rules(): array
    {
        $disponibles = $this->equipos->where('en_curso', false)->pluck('id')->all();

        return [
            // Solo equipos propios y sin otra solicitud abierta
            'equipo_id' => ['required', 'integer', Rule::in($disponibles)],
            'fecha_salida_solicitada' => ['required', 'date', 'after_or_equal:today'],
            // Sin fecha de retorno (null) = permiso por tiempo indefinido
            'fecha_retorno_estimada' => $this->indefinido
                ? ['exclude']
                : ['required', 'date', 'after_or_equal:fecha_salida_solicitada'],
            'motivo' => ['required', 'string', 'min:10', 'max:' . self::MOTIVO_MAX],
        ];
    }

    protected function messages(): array
    {
        return [
            'equipo_id.required' => 'Selecciona el equipo que saldrá.',
            'equipo_id.in' => 'El equipo no está disponible para una nueva solicitud.',
            'fecha_salida_solicitada.after_or_equal' => 'La salida no puede ser anterior a hoy.',
            'fecha_retorno_estimada.required' => 'Indica cuándo se estima el retorno.',
            'fecha_retorno_estimada.after_or_equal' => 'El retorno debe ser igual o posterior a la salida.',
            'motivo.required' => 'Describe el motivo de la salida.',
            'motivo.min' => 'El motivo debe tener al menos :min caracteres.',
            'motivo.max' => 'El motivo no puede superar :max caracteres.',
        ];
    }

    public function updated($propiedad): void
    {
        if ($propiedad === 'indefinido') {
            $this->fecha_retorno_estimada = '';
            $this->resetValidation('fecha_retorno_estimada');
            return;
        }

        // Validación en vivo campo a campo, sin esperar al envío
        if ($propiedad !== 'motivo') {
            $this->validateOnly($propiedad);
        }

        // Cambiar la salida puede invalidar (o corregir) el retorno ya elegido
        if ($propiedad === 'fecha_salida_solicitada' && $this->fecha_retorno_estimada !== '') {
            $this->validateOnly('fecha_retorno_estimada');
        }
    }

    public function solicitarSalida()
    {
        $this->motivo = trim($this->motivo);
        $datos = $this->validate();

        $salida = DB::transaction(function () use ($datos) {
            // Re-verifica con bloqueo para evitar dos solicitudes simultáneas del mismo equipo
            $ocupado = SalidaEquipo::where('equipo_id', $datos['equipo_id'])->activas()->lockForUpdate()->exists();

            if ($ocupado) {
                return null;
            }

            return SalidaEquipo::create($datos + [
                'usuario_id' => Auth::id(),
                'estado' => SalidaEquipo::PENDIENTE,
            ]);
        });

        if (!$salida) {
            unset($this->equipos);
            $this->addError('equipo_id', 'Este equipo ya tiene una solicitud en curso.');
            return;
        }

        session()->flash('swal', [
            'icon' => 'success',
            'title' => 'Solicitud enviada',
            'text' => 'Ya puedes descargar el acta de salida desde esta página.',
        ]);

        return $this->redirectRoute('admin.salidas.edit', $salida, navigate: false);
    }

    public function render()
    {
        return view('livewire.salida-equipos', [
            'motivoMax' => self::MOTIVO_MAX,
        ]);
    }
}
