<?php

namespace App\Livewire;

use App\Models\Equipos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EquiposTable extends Component
{
    use WithPagination;

    private const CIUDADES = [1 => 'Guayaquil', 2 => 'Quito'];
    private const ESTADOS = ['libre' => 'Libres', 'asignado' => 'Asignados', 'defecto' => 'Con defecto'];
    private const ORDENABLES = ['nombre', 'marca', 'modelo', 'serie', 'created_at'];
    private const POR_PAGINA = [20, 40, 80, 150];

    /* ========================= FILTROS ========================= */
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filtroCiudad = '';

    #[Url(except: '')]
    public string $filtroEstado = '';

    #[Url(except: '')]
    public string $filtroMarca = '';

    public int $perPage = 40;

    /* ========================= ORDEN ========================= */
    #[Url(except: 'created_at')]
    public string $sortField = 'created_at';

    #[Url(except: 'desc')]
    public string $sortDirection = 'desc';

    /* ========================= MODAL ========================= */
    public bool $openModal = false;
    public string $observacion = '';
    public ?int $equipoIdSeleccionado = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filtroCiudad', 'filtroEstado', 'filtroMarca', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function sortBy(string $field): void
    {
        if (!in_array($field, self::ORDENABLES, true)) {
            return;
        }

        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->resetPage();
    }

    /** Clic en una tarjeta de estado: activa o quita el filtro. */
    public function filtrarEstado(string $estado): void
    {
        $this->filtroEstado = $this->filtroEstado === $estado ? '' : $estado;
        $this->resetPage();
    }

    public function filtrarCiudad(string $ciudad): void
    {
        $this->filtroCiudad = $this->filtroCiudad === $ciudad ? '' : $ciudad;
        $this->resetPage();
    }

    public function quitarFiltro(string $filtro): void
    {
        if (in_array($filtro, ['search', 'filtroCiudad', 'filtroEstado', 'filtroMarca'], true)) {
            $this->reset($filtro);
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'filtroCiudad', 'filtroEstado', 'filtroMarca']);
        $this->resetPage();
    }

    /* ========================= ACCIONES ========================= */
    public function delete(int $equipoId): void
    {
        // Recomendado: $this->authorize('delete', $equipo);
        $equipo = Equipos::findOrFail($equipoId);

        if ($this->estaAsignado($equipo)) {
            $this->avisar('warning', 'No se puede eliminar', 'Primero libera la asignación del equipo.');
            return;
        }

        $equipo->delete();
        Cache::forget('equipos_marcas_distintas');
        $this->avisar('success', '¡Eliminado!', 'El equipo ha sido eliminado.');
    }

    public function cambiarEstado(int $equipoId): void
    {
        // Recomendado: $this->authorize('update', $equipo);
        $equipo = Equipos::findOrFail($equipoId);

        if ($this->estaAsignado($equipo)) {
            $this->avisar('warning', 'Equipo asignado', 'Primero libera la asignación del equipo.');
            return;
        }

        if ((int) $equipo->estado !== 1) {
            Equipos::whereKey($equipoId)->update(['estado' => 1, 'observacion' => null]);
            $this->avisar('success', 'Equipo activado', 'El equipo vuelve a estar disponible.');
            return;
        }

        $this->resetValidation();
        $this->equipoIdSeleccionado = $equipoId;
        $this->observacion = '';
        $this->openModal = true;
    }

    public function confirmarDesactivacion(): void
    {
        $this->observacion = trim($this->observacion);
        $this->validate(
            ['observacion' => 'required|string|min:5|max:255'],
            [
                'observacion.required' => 'Escribe el motivo de la desactivación.',
                'observacion.min' => 'El motivo debe tener al menos :min caracteres.',
                'observacion.max' => 'El motivo no puede superar :max caracteres.',
            ]
        );

        $equipo = Equipos::findOrFail($this->equipoIdSeleccionado);

        if ($this->estaAsignado($equipo)) {
            $this->cerrarModal();
            $this->avisar('warning', 'Equipo asignado', 'Fue asignado mientras editabas.');
            return;
        }

        Equipos::whereKey($equipo->getKey())->update(['estado' => 0, 'observacion' => $this->observacion]);

        $this->cerrarModal();
        $this->avisar('success', 'Equipo desactivado', 'Motivo guardado correctamente.');
    }

    public function cerrarModal(): void
    {
        $this->openModal = false;
        $this->reset(['observacion', 'equipoIdSeleccionado']);
        $this->resetValidation();
    }

    /* ========================= EXPORTACIÓN ========================= */
    public function generarExcelEquipos()
    {
        try {
            $templatePath = public_path('templates/formatoStockEquipos.xlsx');
            if (!file_exists($templatePath)) {
                throw new \RuntimeException("Plantilla de Excel no encontrada en: {$templatePath}");
            }

            $equipos = $this->ordenar($this->conRelaciones($this->consulta()))->get();

            if ($equipos->isEmpty()) {
                $this->avisar('info', 'Sin datos', 'No hay equipos para exportar con estos filtros.');
                return null;
            }

            $spreadsheet = IOFactory::load($templatePath);
            $sheet = $spreadsheet->getActiveSheet();

            $filas = $equipos->values()->map(fn($equipo, $i) => [
                $i + 1,
                $equipo->nombre,
                $equipo->marca,
                $equipo->modelo,
                $equipo->serie,
                $this->obtenerAsignacion($equipo),
                self::CIUDADES[(int) $equipo->ciudad] ?? '-',
                $equipo->observacion ?: '-',
            ])->all();

            $sheet->fromArray($filas, null, 'C9');

            foreach (range('C', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $fileName = 'reporteEquiposStock_' . now()->format('Y-m-d_His') . '.xlsx';
            $path = tempnam(sys_get_temp_dir(), 'equipos_');
            (new Xlsx($spreadsheet))->save($path);

            return response()->download($path, $fileName)->deleteFileAfterSend();
        } catch (\Throwable $e) {
            Log::error('Error generando Excel de equipos', ['exception' => $e]);
            $this->avisar('error', 'Error', 'No se pudo generar el Excel. Contacta a soporte si el problema persiste.');
            return null;
        }
    }

    /* ========================= CONSULTAS ========================= */
    private function consulta(array $omitir = []): Builder
    {
        $texto = trim($this->search);

        return Equipos::query()
            ->when($texto !== '', function (Builder $query) use ($texto) {
                $like = '%' . addcslashes($texto, '%_\\') . '%';

                $query->where(function (Builder $q) use ($like) {
                    $q->where('nombre', 'like', $like)
                        ->orWhere('marca', 'like', $like)
                        ->orWhere('modelo', 'like', $like)
                        ->orWhere('serie', 'like', $like)
                        ->orWhereHas('users', fn($u) => $u->where('name', 'like', $like))
                        ->orWhereHas('cuadrillaActiva', fn($c) => $c->where('cua_nombre', 'like', $like));
                });
            })
            ->when(
                $this->filtroCiudad !== '' && !in_array('ciudad', $omitir, true),
                fn(Builder $q) => $q->where('ciudad', $this->filtroCiudad)
            )
            ->when($this->filtroMarca !== '', fn(Builder $q) => $q->where('marca', $this->filtroMarca))
            ->when(
                $this->filtroEstado !== '' && !in_array('estado', $omitir, true),
                fn(Builder $q) => $this->aplicarEstado($q, $this->filtroEstado)
            );
    }

    /** Estados excluyentes: un equipo con defecto no cuenta como libre ni asignado. */
    private function aplicarEstado(Builder $query, string $estado): Builder
    {
        return match ($estado) {
            'defecto' => $query->where('estado', 0),
            'libre' => $query->where('estado', 1)
                ->whereDoesntHave('users')
                ->whereDoesntHave('cuadrillaActiva'),
            'asignado' => $query->where('estado', 1)
                ->where(fn(Builder $q) => $q->whereHas('users')->orWhereHas('cuadrillaActiva')),
            default => $query,
        };
    }

    private function conRelaciones(Builder $query): Builder
    {
        return $query->with(['users:id,name', 'cuadrillaActiva']);
    }

    private function ordenar(Builder $query): Builder
    {
        $campo = in_array($this->sortField, self::ORDENABLES, true) ? $this->sortField : 'created_at';
        $direccion = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($campo, $direccion)->orderByDesc('id');
    }

    /* ========================= MÉTRICAS ========================= */
    #[Computed]
    public function metricas(): array
    {
        $base = $this->consulta(['estado']);

        $datos = ['total' => (clone $base)->count()];

        foreach (array_keys(self::ESTADOS) as $estado) {
            $datos[$estado] = $this->aplicarEstado(clone $base, $estado)->count();
        }

        return $datos;
    }

    #[Computed]
    public function porCiudad(): array
    {
        $totales = $this->consulta(['ciudad'])
            ->toBase()
            ->selectRaw('ciudad, COUNT(*) as total')
            ->groupBy('ciudad')
            ->pluck('total', 'ciudad');

        return collect(self::CIUDADES)
            ->map(fn($nombre, $id) => ['nombre' => $nombre, 'total' => (int) ($totales[$id] ?? 0)])
            ->all();
    }

    #[Computed]
    public function marcas()
    {
        return Cache::remember('equipos_marcas_distintas', 300, fn() => Equipos::query()
            ->whereNotNull('marca')
            ->where('marca', '!=', '')
            ->distinct()
            ->orderBy('marca')
            ->pluck('marca'));
    }

    /* ========================= AUXILIARES ========================= */
    private function estaAsignado(Equipos $equipo): bool
    {
        return $equipo->users()->exists() || $equipo->cuadrillaActiva()->exists();
    }

    private function obtenerAsignacion(Equipos $equipo): string
    {
        if ((int) $equipo->estado === 0) {
            return 'Equipo con defecto';
        }

        return $equipo->users->first()?->name
            ?? $equipo->cuadrillaActiva->first()?->cua_nombre
            ?? 'Equipo Libre';
    }

    private function avisar(string $icon, string $title, string $text): void
    {
        $this->dispatch('swal', icon: $icon, title: $title, text: $text);
    }

    public function render()
    {
        $porPagina = in_array($this->perPage, self::POR_PAGINA, true) ? $this->perPage : 40;

        return view('livewire.equipos-table', [
            'equipos' => $this->ordenar($this->conRelaciones($this->consulta()))->paginate($porPagina),
            'ciudades' => self::CIUDADES,
            'estados' => self::ESTADOS,
            'opcionesPorPagina' => self::POR_PAGINA,
        ]);
    }
}