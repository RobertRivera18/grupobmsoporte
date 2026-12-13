<?php

namespace App\Services;

use App\Models\Cuadrilla;
use App\Models\Report;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelRecargasService
{
    private const VALOR_RECARGA = Report::VALOR_RECARGA;

    /** Primera fila de datos (la 8 es la cabecera de la tabla en la plantilla). */
    private const FILA_INICIO = 9;

    /** Columnas que se fusionan verticalmente por cuadrilla (G = integrantes, una fila por cada uno). */
    private const COLUMNAS_FUSIONADAS = ['C', 'D', 'E', 'F', 'H', 'I'];

    private const FORMATO_MONEDA = '"$"#,##0.00';

    /**
     * Genera el Excel filtrando opcionalmente por las cuadrillas seleccionadas.
     *
     * @param array $cuadrillasIds Arreglo de IDs de las cuadrillas seleccionadas
     */
    public function generar(array $cuadrillasIds = [])
    {
        $cuadrillas = $this->obtenerCuadrillas($cuadrillasIds);

        if ($cuadrillas->isEmpty()) {
            throw new \Exception('No hay cuadrillas seleccionadas o válidas para generar el Excel.');
        }

        $spreadsheet = IOFactory::load(public_path('templates/formatoListadoRecargas.xlsx'));
        $sheet = $spreadsheet->getActiveSheet();

        $this->limpiarAreaDatos($sheet);
        $this->generarEncabezado($sheet);

        $ultimaFila = $this->llenarDetalle($sheet, $cuadrillas);

        $this->darFormatoDetalle($sheet, $ultimaFila);
        $this->generarTotales($sheet, $ultimaFila);

        return $this->guardarExcel($spreadsheet);
    }

    private function obtenerCuadrillas(array $cuadrillasIds = [])
    {
        $soloLineas = fn($q) => $q->where('equipos.tipo_equipo_id', Cuadrilla::TIPO_EQUIPO_LINEA);

        return Cuadrilla::with([
            'equiposActivos' => $soloLineas,
            'usersActivos:users.id,users.name',
        ])
            ->where('estado', 1)
            ->whereHas('equiposActivos', $soloLineas)
            ->when($cuadrillasIds, fn($q) => $q->whereIn('id', $cuadrillasIds))
            ->orderByRaw('FIELD(cua_ciudad, 1, 2)')
            ->orderBy('cua_nombre')
            ->get();
    }

    /**
     * La plantilla trae celdas combinadas y formato en filas de datos (p. ej. E65:G65)
     * que chocan con las fusiones generadas. Se eliminan antes de escribir.
     */
    private function limpiarAreaDatos(Worksheet $sheet): void
    {
        foreach (array_keys($sheet->getMergeCells()) as $rango) {
            [$inicio] = explode(':', $rango);
            if ((int) preg_replace('/\D/', '', $inicio) >= self::FILA_INICIO) {
                $sheet->unmergeCells($rango);
            }
        }

        $ultima = max($sheet->getHighestRow(), self::FILA_INICIO);
        for ($fila = self::FILA_INICIO; $fila <= $ultima; $fila++) {
            foreach (range('C', 'I') as $col) {
                $sheet->getCell("{$col}{$fila}")->setValue(null);
            }
        }
    }

    private function generarEncabezado(Worksheet $sheet): void
    {
        $fechaInicio = now()->setDate(now()->year, now()->month, 23);
        $fechaFin = (clone $fechaInicio)->addMonth();

        $sheet->setCellValue('C4', 'LISTADO DE LINEAS DE RECARGAS MENSUALES PERIODO '
            . $fechaInicio->format('d/m/Y') . ' AL ' . $fechaFin->format('d/m/Y'));

        $sheet->getStyle('C4')->getFont()->setBold(true);
        $sheet->getStyle('C4')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
    }

    /** @return int Última fila escrita */
    private function llenarDetalle(Worksheet $sheet, $cuadrillas): int
    {
        $fila = self::FILA_INICIO;

        foreach ($cuadrillas->values() as $i => $cuadrilla) {
            $inicio = $fila;
            $lineas = $cuadrilla->equiposActivos->pluck('serie')->filter()->implode("\n") ?: 'Sin línea';
            $integrantes = $cuadrilla->usersActivos->pluck('name');
            if ($integrantes->isEmpty()) {
                $integrantes = collect(['Sin integrantes']);
            }

            foreach ($integrantes as $nombre) {
                $sheet->setCellValue("G{$fila}", $nombre);
                $fila++;
            }
            $fin = $fila - 1;

            // Los datos de la cuadrilla van solo en la primera fila del bloque.
            $sheet->setCellValue("C{$inicio}", $i + 1);
            $sheet->setCellValue("D{$inicio}", $cuadrilla->ciudad_nombre);
            $sheet->setCellValueExplicit("E{$inicio}", $lineas, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("F{$inicio}", $cuadrilla->cua_nombre);
            $sheet->setCellValue("H{$inicio}", self::VALOR_RECARGA);
            $sheet->setCellValue("I{$inicio}", $cuadrilla->recargas == 1 ? 'Recarga Realizada' : 'Recarga No Realizada');

            if ($fin > $inicio) {
                foreach (self::COLUMNAS_FUSIONADAS as $col) {
                    $sheet->mergeCells("{$col}{$inicio}:{$col}{$fin}");
                }
            }
        }

        return $fila - 1;
    }

    /** Aplica bordes, alineación y formatos a todo el detalle generado (independiente de la plantilla). */
    private function darFormatoDetalle(Worksheet $sheet, int $ultimaFila): void
    {
        $rango = 'C' . self::FILA_INICIO . ":I{$ultimaFila}";

        $sheet->getStyle($rango)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'font' => ['size' => 10],
        ]);

        $desde = self::FILA_INICIO;
        $sheet->getStyle("C{$desde}:C{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$desde}:F{$ultimaFila}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("E{$desde}:E{$ultimaFila}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("H{$desde}:H{$ultimaFila}")->getNumberFormat()->setFormatCode(self::FORMATO_MONEDA);
        $sheet->getStyle("H{$desde}:H{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Anchos suficientes para que no se corten nombres de cuadrilla e integrantes.
        $sheet->getColumnDimension('F')->setWidth(30);
        $sheet->getColumnDimension('G')->setWidth(46);
        $sheet->getColumnDimension('I')->setWidth(22);
    }

    private function generarTotales(Worksheet $sheet, int $ultimaFila): void
    {
        $fila = $ultimaFila + 2;
        $desde = self::FILA_INICIO;

        $sheet->setCellValue("G{$fila}", 'TOTAL');
        $sheet->setCellValue("H{$fila}", "=SUM(H{$desde}:H{$ultimaFila})");

        $sheet->getStyle("G{$fila}:H{$fila}")->applyFromArray([
            'font' => ['bold' => true],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);
        $sheet->getStyle("H{$fila}")->getNumberFormat()->setFormatCode(self::FORMATO_MONEDA);
    }

    private function guardarExcel(Spreadsheet $spreadsheet)
    {
        $nombreArchivo = 'reporteRecargas_' . now()->format('Y-m-d_His') . '.xlsx';
        $directorio = storage_path('app/public/temp');

        if (!file_exists($directorio)) {
            mkdir($directorio, 0755, true);
        }

        $rutaArchivo = $directorio . '/' . $nombreArchivo;
        (new Xlsx($spreadsheet))->save($rutaArchivo);

        return response()->download($rutaArchivo, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
