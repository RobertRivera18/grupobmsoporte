<?php

namespace App\Livewire;

use App\Models\Cuadrilla;
use App\Models\SolicitudDesvinculacion;
use App\Models\User;
use App\Notifications\SolicitudDesvinculacionCreada;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CrearDesvinculacion extends Component
{
    private const MIN_BUSQUEDA = 2;

    public string $search = '';

    #[Locked]
    public ?int $colaboradorId = null;

    public string $observaciones = '';
    public bool $devolverCredencial = false;
    public bool $devolverUniforme = false;

    /* ---------------- Datos ---------------- */

    #[Computed]
    public function colaboradores(): Collection
    {
        $texto = trim($this->search);

        if (mb_strlen($texto) < self::MIN_BUSQUEDA) {
            return collect();
        }

        $like = "%{$texto}%";

        return User::query()
            ->where('estado', 1)
            ->where(fn($q) => $q->where('name', 'like', $like)->orWhere('cedula', 'like', $like))
            ->withExists(['solicitudesDesvinculacion as tiene_abierta' => fn($q) => $q->enProceso()])
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'cedula']);
    }

    #[Computed]
    public function colaborador(): ?User
    {
        return $this->colaboradorId
            ? User::select('id', 'name', 'cedula', 'email')->withCount('equipos')->find($this->colaboradorId)
            : null;
    }

    /** Cuadrilla en la que el colaborador sigue activo (sin fecha de salida). */
    #[Computed]
    public function cuadrilla(): ?Cuadrilla
    {
        if (!$this->colaboradorId) {
            return null;
        }

        return Cuadrilla::query()
            ->select('id', 'cua_nombre')
            ->whereHas('usersActivos', fn($q) => $q->whereKey($this->colaboradorId))
            ->with(['usersActivos' => fn($q) => $q->select('users.id', 'users.name')->whereKeyNot($this->colaboradorId)])
            ->withCount('equiposActivos')
            ->first();
    }

    #[Computed]
    public function solicitudAbierta(): ?SolicitudDesvinculacion
    {
        return $this->colaboradorId
            ? SolicitudDesvinculacion::abiertasDe($this->colaboradorId)->latest()->first(['id', 'created_at'])
            : null;
    }

    #[Computed]
    public function puedeGestionarTthh(): bool
    {
        return Gate::allows('gestionarTalentoHumano', SolicitudDesvinculacion::class);
    }

    /* ---------------- Acciones ---------------- */

    public function seleccionarColaborador(int $id): void
    {
        $this->colaboradorId = User::whereKey($id)->where('estado', 1)->value('id');
        $this->reset('search');
        unset($this->colaborador, $this->cuadrilla, $this->solicitudAbierta);
    }

    public function limpiarColaborador(): void
    {
        $this->reset();
    }

    public function guardarSolicitudTTHH()
    {
        $this->validate(
            ['observaciones' => 'nullable|string|max:2000'],
            ['observaciones.max' => 'Las observaciones no pueden superar :max caracteres.']
        );

        if (!$this->colaborador) {
            $this->notificar('error', 'Selecciona un colaborador.');
            return;
        }

        if ($this->solicitudAbierta) {
            $this->notificar('warning', 'Ya existe una solicitud en curso', 'Solicitud #' . $this->solicitudAbierta->id . ' para este colaborador.');
            return;
        }

        // Solo Talento Humano puede marcar credencial/uniforme como devueltos
        $tthh = $this->puedeGestionarTthh;

        $solicitud = DB::transaction(fn() => SolicitudDesvinculacion::create([
            'user_id' => $this->colaborador->id,
            'cuadrilla_id' => $this->cuadrilla?->id,
            'devolver_credencial' => $tthh && $this->devolverCredencial,
            'devolver_uniforme' => $tthh && $this->devolverUniforme,
            'observaciones' => trim($this->observaciones) ?: null,
            'etapa' => SolicitudDesvinculacion::ETAPA_SISTEMAS,
        ]));

        $admins = User::role('Admin')->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new SolicitudDesvinculacionCreada($solicitud->setRelation('user', $this->colaborador)));
        }

        session()->flash('swal', [
            'icon' => 'success',
            'title' => 'Solicitud creada',
            'text' => 'Se notificó a Sistemas para la revisión de equipos.',
        ]);

        return $this->redirectRoute('admin.desvinculacion.index');
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $this->dispatch('swal', ['icon' => $icono, 'title' => $titulo, 'text' => $texto]);
    }

    public function render()
    {
        return view('livewire.crear-desvinculacion', ['minBusqueda' => self::MIN_BUSQUEDA]);
    }
}
