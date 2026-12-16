<?php

namespace App\Services;

use App\Models\DevolucionIndumentaria;
use App\Models\EntregaIndumentaria;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Genera las actas Word (OpenTBS) de entrega y devolución de indumentaria.
 * Las plantillas tienen filas fijas indexadas: detalle.articulo_0 … _9.
 */
class ActaIndumentariaService
{
    private const MAX_FILAS = 10;

    /** @return string Ruta del .docx generado (el llamador lo descarga y borra). */
    public function entrega(EntregaIndumentaria $entrega): string
    {
        $entrega->loadMissing(['empleado', 'ubicacion', 'detalles.indumentaria']);

        // El acta consolida nuevo + usado por prenda.
        $filas = $entrega->detalles
            ->groupBy('indumentaria_id')
            ->map(fn (Collection $items) => [
                'articulo' => $items->first()->indumentaria?->nombre ?? '—',
                'talla'    => $items->first()->indumentaria?->talla ?? '',
                'cantidad' => $items->sum('cantidad'),
            ])
            ->values();

        return $this->generar(
            'acta_entrega_indumentaria.docx',
            "acta_entrega_indumentaria_{$entrega->id}.docx",
            [
                'empleado.nombre'  => $entrega->empleado?->name ?? '',
                'empleado.cedula'  => $entrega->empleado?->cedula ?? '',
                'ubicacion.nombre' => $entrega->ubicacion?->nombre ?? '',
                'fecha'            => $entrega->fecha_entrega?->format('d/m/Y') ?? '',
                'observacion'      => $entrega->observacion ?: '—',
            ],
            $filas,
            ['articulo', 'talla', 'cantidad'],
        );
    }

    public function devolucion(DevolucionIndumentaria $devolucion): string
    {
        $devolucion->loadMissing(['usuario', 'ubicacion', 'detalles.indumentaria']);

        // Reutilizable = buen estado; baja = mal estado.
        $filas = $devolucion->detalles
            ->groupBy('indumentaria_id')
            ->flatMap(function (Collection $items) {
                $base = [
                    'articulo' => $items->first()->indumentaria?->nombre ?? '—',
                    'talla'    => $items->first()->indumentaria?->talla ?? '',
                ];

                return array_filter([
                    ($c = $items->sum('cantidad_reutilizable')) > 0 ? $base + ['cantidad' => $c, 'estado' => 'Buen estado'] : null,
                    ($c = $items->sum('cantidad_baja')) > 0 ? $base + ['cantidad' => $c, 'estado' => 'Mal estado'] : null,
                ]);
            })
            ->values();

        return $this->generar(
            'acta_devolucion_indumentaria.docx',
            "acta_devolucion_indumentaria_{$devolucion->id}.docx",
            [
                'empleado.nombre'  => $devolucion->usuario?->name ?? '',
                'empleado.cedula'  => $devolucion->usuario?->cedula ?? '',
                'ubicacion.nombre' => $devolucion->ubicacion?->nombre ?? '',
                'fecha'            => $devolucion->fecha_devolucion?->format('d/m/Y') ?? '',
                'observacion'      => $devolucion->observacion ?: '—',
            ],
            $filas,
            ['articulo', 'talla', 'cantidad', 'estado'],
        );
    }

    private function generar(string $plantilla, string $nombreArchivo, array $campos, Collection $filas, array $columnas): string
    {
        $rutaPlantilla = public_path("templates/{$plantilla}");

        if (!is_file($rutaPlantilla)) {
            throw new RuntimeException("No se encontró la plantilla {$plantilla}.");
        }

        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        $tbs = new \clsTinyButStrong;
        $tbs->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $tbs->LoadTemplate($rutaPlantilla, OPENTBS_ALREADY_UTF8);

        foreach ($campos as $campo => $valor) {
            $tbs->MergeField($campo, $valor);
        }

        // Filas fijas de la plantilla: se llenan las que hay y se vacían las sobrantes.
        for ($i = 0; $i < self::MAX_FILAS; $i++) {
            foreach ($columnas as $col) {
                $tbs->MergeField("detalle.{$col}_{$i}", $filas[$i][$col] ?? '');
            }
        }

        $destino = storage_path('app/' . $nombreArchivo);
        $tbs->Show(OPENTBS_FILE, $destino);

        return $destino;
    }
}
