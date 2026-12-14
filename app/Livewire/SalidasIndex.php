<?php

namespace App\Livewire;

use App\Models\SalidaEquipo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SalidasIndex extends Component
{
    use WithPagination;

    private const POR_PAGINA = 15;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $estado = '';

    public function updating($propiedad): void
    {
        if (in_array($propiedad, ['search', 'estado'], true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset('search', 'estado');
        $this->resetPage();
    }

    private function base(): Builder
    {
        return SalidaEquipo::query()->visiblesPara(Auth::user());
    }

    private function conteos(): array
    {
        $conteos = $this->base()
            ->toBase()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(fn($n) => (int) $n)
            ->all();

        return ['' => array_sum($conteos)] + $conteos;
    }

    public function render()
    {
        $esRevisor = SalidaEquipo::esRevisor(Auth::user());
        $texto = trim($this->search);

        $salidas = $this->base()
            ->with([
                'equipo:id,nombre,marca,modelo,serie',
                'user:id,name',
                'aprobador:id,name',
            ])
            ->when(array_key_exists($this->estado, SalidaEquipo::ESTADOS), fn($q) => $q->where('estado', $this->estado))
            ->when($texto !== '', function ($query) use ($texto, $esRevisor) {
                $like = "%{$texto}%";
                $query->where(function ($q) use ($like, $esRevisor) {
                    $q->whereHas('equipo', fn($e) => $e->where('nombre', 'like', $like)->orWhere('serie', 'like', $like));
                    if ($esRevisor) {
                        $q->orWhereHas('user', fn($u) => $u->where('name', 'like', $like));
                    }
                });
            })
            // Pendientes primero: es lo que requiere acción
            ->orderByRaw('estado = ? DESC', [SalidaEquipo::PENDIENTE])
            ->latest()
            ->paginate(self::POR_PAGINA);

        return view('livewire.salidas-index', [
            'salidas' => $salidas,
            'conteos' => $this->conteos(),
            'esRevisor' => $esRevisor,
            'hayFiltros' => $texto !== '' || $this->estado !== '',
        ]);
    }
}
