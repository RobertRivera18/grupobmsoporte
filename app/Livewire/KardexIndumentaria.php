<?php

namespace App\Livewire;

use App\Models\DevolucionIndumentaria;
use App\Models\EntregaIndumentaria;
use App\Models\Ubicacion;
use App\Models\User;
use App\Services\StockIndumentariaService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kárdex de indumentaria por colaborador: saldo por prenda (lo que tiene en
 * su poder) y la línea de tiempo de entregas y devoluciones.
 */
class KardexIndumentaria extends Component
{
    public string $search = '';

    #[Url(as: 'colaborador')]
    public ?int $colaboradorId = null;

    public function seleccionarColaborador(int $id): void
    {
        $this->colaboradorId = User::whereKey($id)->exists() ? $id : null;
        $this->reset('search');
        unset($this->colaborador, $this->saldo, $this->movimientos);
    }

    public function limpiarColaborador(): void
    {
        $this->reset(['colaboradorId', 'search']);
    }

    #[Computed]
    public function colaborador(): ?User
    {
        return $this->colaboradorId ? User::find($this->colaboradorId, ['id', 'name', 'cedula']) : null;
    }

    #[Computed]
    public function colaboradores(): Collection
    {
        $texto = trim($this->search);
        if (mb_strlen($texto) < 2) {
            return collect();
        }

        $like = '%' . addcslashes($texto, '%_\\') . '%';

        return User::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('cedula', 'like', $like))
            // Primero quienes tienen movimientos de indumentaria.
            ->withCount('entregasIndumentaria')
            ->orderByDesc('entregas_indumentaria_count')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'cedula']);
    }

    #[Computed]
    public function saldo(): Collection
    {
        return $this->colaboradorId
            ? app(StockIndumentariaService::class)->saldoColaborador($this->colaboradorId)
            : collect();
    }

    /** Entregas y devoluciones del colaborador, de la más reciente a la más antigua. */
    #[Computed]
    public function movimientos(): Collection
    {
        if (!$this->colaboradorId) {
            return collect();
        }

        $con = ['ubicacion:id,nombre', 'detalles.indumentaria:id,nombre,color,talla'];

        $entregas = EntregaIndumentaria::with($con)->where('user_id', $this->colaboradorId)->get()
            ->map(fn ($e) => ['tipo' => 'entrega', 'fecha' => $e->fecha_entrega, 'modelo' => $e]);

        $devoluciones = DevolucionIndumentaria::with($con)->where('user_id', $this->colaboradorId)->get()
            ->map(fn ($d) => ['tipo' => 'devolucion', 'fecha' => $d->fecha_devolucion, 'modelo' => $d]);

        return $entregas->concat($devoluciones)
            ->sortByDesc(fn ($m) => [\Illuminate\Support\Carbon::make($m['fecha'])?->timestamp ?? 0, $m['modelo']->created_at?->timestamp ?? 0])
            ->values();
    }

    public function render()
    {
        return view('livewire.kardex-indumentaria', [
            'bodegasVisibles' => Ubicacion::visiblesPara()->pluck('id')->all(),
        ]);
    }
}
