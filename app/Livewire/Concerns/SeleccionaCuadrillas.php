<?php

namespace App\Livewire\Concerns;

use App\Models\Cuadrilla;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lógica compartida de búsqueda, filtro por ciudad y selección de cuadrillas
 * para los formularios de reportes de recargas (crear / editar).
 */
trait SeleccionaCuadrillas
{
    public string $search = '';

    /** '' = todas, o el id de ciudad. */
    public string $ciudad = '';

    /** IDs marcados (Livewire los envía como string desde los checkbox). */
    public array $seleccionadas = [];

    /** Consulta de cuadrillas elegibles para el usuario (sin búsqueda ni filtro de ciudad). */
    abstract protected function cuadrillasBase(): Builder;

    /** Consulta con búsqueda y filtro de ciudad aplicados. */
    protected function cuadrillasFiltradas(): Builder
    {
        return $this->cuadrillasBase()
            ->buscarRecarga($this->search)
            ->when($this->ciudad !== '', fn($q) => $q->where('cua_ciudad', (int) $this->ciudad))
            ->orderBy('cua_ciudad')
            ->orderBy('cua_nombre');
    }

    /** @return array<int> */
    protected function idsSeleccionados(): array
    {
        return array_values(array_unique(array_map('intval', $this->seleccionadas)));
    }

    /** @return array<int> */
    protected function idsVisibles(): array
    {
        return $this->cuadrillasFiltradas()->pluck('cuadrillas.id')->map(fn($id) => (int) $id)->all();
    }

    public function filtrarCiudad(string $ciudad): void
    {
        $this->ciudad = array_key_exists((int) $ciudad, Cuadrilla::CIUDADES) ? $ciudad : '';
    }

    /** Marca todas las visibles; si ya estaban todas marcadas, las desmarca. */
    public function toggleVisibles(): void
    {
        $visibles = $this->idsVisibles();
        $actuales = $this->idsSeleccionados();

        $todasMarcadas = $visibles && !array_diff($visibles, $actuales);

        $nuevas = $todasMarcadas
            ? array_diff($actuales, $visibles)
            : array_unique([...$actuales, ...$visibles]);

        $this->seleccionadas = array_map('strval', array_values($nuevas));
    }

    public function deseleccionarTodas(): void
    {
        $this->seleccionadas = [];
    }

    public function limpiarFiltros(): void
    {
        $this->reset('search', 'ciudad');
    }

    /** Conteo de cuadrillas por ciudad (respeta la búsqueda, no el filtro de ciudad). */
    protected function conteoPorCiudad(): array
    {
        $conteo = $this->cuadrillasBase()
            ->buscarRecarga($this->search)
            ->selectRaw('cua_ciudad, COUNT(*) as total')
            ->groupBy('cua_ciudad')
            ->pluck('total', 'cua_ciudad')
            ->all();

        return ['' => array_sum($conteo)] + array_map(
            fn($id) => (int) ($conteo[$id] ?? 0),
            array_combine(array_keys(Cuadrilla::CIUDADES), array_keys(Cuadrilla::CIUDADES))
        );
    }

    /** Estado del checkbox de cabecera: 'all' | 'some' | 'none'. */
    protected function estadoSeleccionVisible($cuadrillas): string
    {
        if ($cuadrillas->isEmpty()) {
            return 'none';
        }

        $marcadas = $cuadrillas->pluck('id')->intersect($this->idsSeleccionados())->count();

        return match (true) {
            $marcadas === 0 => 'none',
            $marcadas === $cuadrillas->count() => 'all',
            default => 'some',
        };
    }
}
