<?php

namespace App\Services;

use App\Models\DevolucionDetalleIndumentaria;
use App\Models\EntregaDetalleIndumentaria;
use App\Models\Indumentaria;
use App\Models\InventarioIndumentaria;
use App\Models\InventarioIndumentariaUsada;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Operaciones de stock compartidas por ingresos, entregas, devoluciones y
 * traslados. Todas deben llamarse dentro de una transacción (lockForUpdate).
 */
class StockIndumentariaService
{
    public const NUEVO = 'nuevo';
    public const USADO = 'usado';
    public const TIPOS = [self::NUEVO => 'Nuevo', self::USADO => 'Usado'];

    /** @return class-string<InventarioIndumentaria|InventarioIndumentariaUsada> */
    public function modelo(string $tipo): string
    {
        return $tipo === self::USADO ? InventarioIndumentariaUsada::class : InventarioIndumentaria::class;
    }

    /**
     * Resta stock. Lanza ValidationException (vuelve al formulario con los datos)
     * si no hay inventario o no alcanza. $campo indica dónde mostrar el error.
     */
    public function descontar(int $indumentariaId, int $ubicacionId, string $tipo, int $cantidad, string $campo = 'items'): void
    {
        $inventario = $this->modelo($tipo)::where('indumentaria_id', $indumentariaId)
            ->where('ubicacion_id', $ubicacionId)
            ->lockForUpdate()
            ->first();

        $disponible = (int) ($inventario?->stock ?? 0);

        if ($disponible < $cantidad) {
            $prenda = $this->etiquetaPrenda($indumentariaId);
            $bodega = Ubicacion::whereKey($ubicacionId)->value('nombre') ?? 'la bodega';

            throw ValidationException::withMessages([
                $campo => "Stock insuficiente de {$prenda} (" . mb_strtolower(self::TIPOS[$tipo]) . ") en {$bodega}: "
                    . "disponible {$disponible}, solicitado {$cantidad}.",
            ]);
        }

        $inventario->decrement('stock', $cantidad);
    }

    /** Suma stock (crea el registro de inventario si la bodega no lo tenía). */
    public function sumar(int $indumentariaId, int $ubicacionId, string $tipo, int $cantidad): void
    {
        if ($cantidad <= 0) {
            return;
        }

        $inventario = $this->modelo($tipo)::where('indumentaria_id', $indumentariaId)
            ->where('ubicacion_id', $ubicacionId)
            ->lockForUpdate()
            ->first();

        if ($inventario) {
            $inventario->increment('stock', $cantidad);
        } else {
            $this->modelo($tipo)::create([
                'indumentaria_id' => $indumentariaId,
                'ubicacion_id'    => $ubicacionId,
                'stock'           => $cantidad,
            ]);
        }
    }

    /**
     * Agrupa líneas repetidas (misma prenda y tipo) para validar el stock
     * sobre el total pedido y no línea por línea.
     *
     * @param  array<int, array{id:int, tipo?:string, cantidad:int}>  $items
     */
    public function consolidar(array $items, string $campoId = 'id'): Collection
    {
        return collect($items)
            ->groupBy(fn ($i) => $i[$campoId] . '|' . ($i['tipo'] ?? self::NUEVO))
            ->map(fn (Collection $grupo) => [
                'id'       => (int) $grupo->first()[$campoId],
                'tipo'     => $grupo->first()['tipo'] ?? self::NUEVO,
                'cantidad' => (int) $grupo->sum('cantidad'),
            ])
            ->values();
    }

    /**
     * Stock por bodega para los formularios:
     * [ubicacion_id => [indumentaria_id => [nuevo, usado]]]
     */
    public function mapaStock(Collection|array $ubicacionIds): array
    {
        $mapa = [];

        foreach ([0 => InventarioIndumentaria::class, 1 => InventarioIndumentariaUsada::class] as $pos => $modelo) {
            $modelo::query()
                ->whereIn('ubicacion_id', $ubicacionIds)
                ->where('stock', '>', 0)
                ->get(['indumentaria_id', 'ubicacion_id', 'stock'])
                ->each(function ($inv) use (&$mapa, $pos) {
                    $mapa[$inv->ubicacion_id][$inv->indumentaria_id] ??= [0, 0];
                    $mapa[$inv->ubicacion_id][$inv->indumentaria_id][$pos] = (int) $inv->stock;
                });
        }

        return $mapa;
    }

    /** Datos comunes de los formularios de movimientos (bodegas visibles, catálogo y stock). */
    public function datosFormulario(): array
    {
        $ubicaciones = Ubicacion::visiblesPara()->orderBy('nombre')->get(['id', 'nombre']);

        return [
            'ubicaciones' => $ubicaciones,
            'catalogo'    => $this->catalogo(),
            'stock'       => $this->mapaStock($ubicaciones->pluck('id')),
        ];
    }

    /** Catálogo compacto para los selectores: [id => {n: etiqueta, t: tipo}] */
    public function catalogo(): array
    {
        return Indumentaria::orderBy('nombre')->orderBy('talla')
            ->get(['id', 'nombre', 'tipo', 'color', 'talla'])
            ->mapWithKeys(fn (Indumentaria $i) => [$i->id => [
                'n' => $this->etiqueta($i),
                't' => $i->tipo_label,
            ]])
            ->all();
    }

    public function etiqueta(Indumentaria $i): string
    {
        $extra = array_filter([$i->color, $i->talla ? "Talla {$i->talla}" : null]);

        return $i->nombre . ($extra ? ' · ' . implode(' · ', $extra) : '');
    }

    private function etiquetaPrenda(int $id): string
    {
        $i = Indumentaria::find($id, ['id', 'nombre', 'color', 'talla']);

        return $i ? "«{$this->etiqueta($i)}»" : "la prenda #{$id}";
    }

    /* ------------------------------------------------------------------
     |  Saldo en poder del colaborador
     * ------------------------------------------------------------------ */

    /**
     * Prendas que el colaborador tiene en su poder, por indumentaria:
     * entregado (todas las entregas) − devuelto (todas las devoluciones).
     * Las entregas históricas se crean con la misma cantidad que la devolución
     * que las origina, así que se compensan entre sí.
     *
     * @return Collection<int, array{id:int, nombre:string, entregado:int, devuelto:int, pendiente:int, entregado_real:int}>
     */
    public function saldoColaborador(int $userId, ?array $indumentariaIds = null): Collection
    {
        $filtro = fn (Builder $q) => $q->when($indumentariaIds !== null, fn ($qq) => $qq->whereIn('indumentaria_id', $indumentariaIds));

        $entregas = $filtro(EntregaDetalleIndumentaria::query())
            ->join('entregas_indumentaria as e', 'e.id', '=', 'entrega_indumentaria_detalle.entrega_id')
            ->where('e.user_id', $userId)
            ->groupBy('indumentaria_id')
            ->selectRaw('indumentaria_id, SUM(cantidad) AS total, SUM(CASE WHEN e.es_historica = 0 THEN cantidad ELSE 0 END) AS reales')
            ->get()->keyBy('indumentaria_id');

        $devoluciones = $filtro(DevolucionDetalleIndumentaria::query())
            ->join('devoluciones_indumentaria as d', 'd.id', '=', 'devolucion_indumentaria_detalle.devolucion_id')
            ->where('d.user_id', $userId)
            ->groupBy('indumentaria_id')
            ->selectRaw('indumentaria_id, SUM(cantidad) AS total')
            ->pluck('total', 'indumentaria_id');

        $ids = $entregas->keys()->merge($devoluciones->keys())->unique();
        $prendas = Indumentaria::whereKey($ids)->get(['id', 'nombre', 'color', 'talla'])->keyBy('id');

        return $ids->map(function ($id) use ($entregas, $devoluciones, $prendas) {
            $entregado = (int) ($entregas[$id]->total ?? 0);
            $devuelto = (int) ($devoluciones[$id] ?? 0);

            return [
                'id'             => (int) $id,
                'nombre'         => $prendas->has($id) ? $this->etiqueta($prendas[$id]) : "#{$id}",
                'entregado'      => $entregado,
                'entregado_real' => (int) ($entregas[$id]->reales ?? 0),
                'devuelto'       => $devuelto,
                'pendiente'      => max(0, $entregado - $devuelto),
            ];
        })->sortBy('nombre')->values();
    }
}
