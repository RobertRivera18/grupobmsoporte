<?php

namespace App\Services;

use App\Models\Indumentaria;
use App\Models\Ubicacion;
use App\Models\User;
use GdImage;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel del inventario de indumentaria: una pestaña por bodega (Quito primero),
 * solo con las prendas que tienen stock en esa bodega, agrupadas por tipo,
 * con foto, subtotal por tipo y total de la bodega.
 */
class ExportIndumentariaService
{
    /** Alto de la foto en px y de la fila de prenda en pt (60 pt ≈ 80 px). */
    private const ALTO_FOTO   = 72;
    private const ANCHO_FOTO  = 104;
    private const ALTO_FILA   = 60;
    private const ANCHO_COL_A = 16; // caracteres ≈ 117 px

    private const AZUL_OSCURO = '1F3864';
    private const GRIS        = 'D9D9D9';
    private const CREMA       = 'FFF6F2';
    private const CELESTE     = 'DDEBF7';

    /** Miniaturas ya procesadas, compartidas entre pestañas. */
    private array $miniaturas = [];

    public function generar(?User $user = null): Spreadsheet
    {
        $libro = new Spreadsheet();
        $libro->removeSheetByIndex(0);
        $libro->getProperties()
            ->setCreator(config('app.name'))
            ->setTitle('Inventario de indumentaria por bodega');
        $libro->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // operador2 solo ve Quito.
        $bodegas = Ubicacion::visiblesPara($user)
            ->orderByRaw('nombre = ? desc', ['Quito'])
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        foreach ($bodegas as $bodega) {
            $this->hojaBodega($libro->createSheet(), $bodega, $this->prendasDe($bodega->id));
        }

        if ($libro->getSheetCount() === 0) {
            $libro->createSheet()->setTitle('Sin datos')->setCellValue('A1', 'No hay bodegas disponibles.');
        }

        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    /** Prendas con stock en la bodega, agrupadas por etiqueta de tipo. */
    private function prendasDe(int $ubicacionId): Collection
    {
        $soloBodega = fn ($q) => $q->where('ubicacion_id', $ubicacionId);

        return Indumentaria::query()
            ->withSum(['inventarios as nuevo' => $soloBodega], 'stock')
            ->withSum(['inventariosUsados as usado' => $soloBodega], 'stock')
            ->get(['id', 'nombre', 'tipo', 'color', 'talla', 'image'])
            ->filter(fn ($p) => ((int) $p->nuevo + (int) $p->usado) > 0)
            ->sortBy([
                fn ($a, $b) => strcmp(mb_strtoupper(Indumentaria::etiquetaTipo($a->tipo)), mb_strtoupper(Indumentaria::etiquetaTipo($b->tipo))),
                fn ($a, $b) => strcmp(mb_strtoupper($a->nombre), mb_strtoupper($b->nombre)),
                fn ($a, $b) => strnatcmp((string) $a->talla, (string) $b->talla),
            ])
            ->groupBy(fn ($p) => mb_strtoupper(Indumentaria::etiquetaTipo($p->tipo)));
    }

    private function hojaBodega(Worksheet $hoja, Ubicacion $bodega, Collection $grupos): void
    {
        $nombreBodega = mb_strtoupper($bodega->nombre);
        $hoja->setTitle(mb_substr('Bodega ' . $bodega->nombre, 0, 31));
        $hoja->setShowGridlines(false);

        foreach (['A' => self::ANCHO_COL_A, 'B' => 14, 'C' => 70, 'D' => 10, 'E' => 10, 'F' => 10] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }

        // Encabezado
        $hoja->fromArray(['FOTO', 'CÓDIGO', "DETALLE DE UNIFORME - {$nombreBodega}", 'NUEVO', 'USADO', 'TOTAL'], null, 'A1');
        $hoja->getStyle('A1:F1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => $this->relleno(self::AZUL_OSCURO),
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getRowDimension(1)->setRowHeight(24);

        $fila = 2;
        $subtotales = [];

        foreach ($grupos as $tipo => $prendas) {
            // Título del grupo
            $hoja->mergeCells("B{$fila}:F{$fila}");
            $hoja->setCellValue("B{$fila}", "TIPO - {$tipo}");
            $hoja->getStyle("B{$fila}:F{$fila}")->applyFromArray([
                'font'      => ['bold' => true],
                'fill'      => $this->relleno(self::GRIS),
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders'   => $this->bordes(),
            ]);
            $fila++;

            $desde = $fila;
            foreach ($prendas as $p) {
                $hoja->setCellValue("B{$fila}", 'IND-' . str_pad((string) $p->id, 3, '0', STR_PAD_LEFT));
                $hoja->setCellValue("C{$fila}", $this->detalle($p));
                $hoja->setCellValue("D{$fila}", (int) $p->nuevo);
                $hoja->setCellValue("E{$fila}", (int) $p->usado);
                $hoja->setCellValue("F{$fila}", "=D{$fila}+E{$fila}");
                $hoja->getRowDimension($fila)->setRowHeight(self::ALTO_FILA);
                $this->insertarFoto($hoja, $p, "A{$fila}");
                $fila++;
            }
            $hasta = $fila - 1;

            $hoja->getStyle("A{$desde}:F{$hasta}")->applyFromArray([
                'fill'      => $this->relleno(self::CREMA),
                'borders'   => $this->bordes(),
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $hoja->getStyle("C{$desde}:C{$hasta}")->getAlignment()->setWrapText(true);
            $hoja->getStyle("A{$desde}:B{$hasta}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $hoja->getStyle("D{$desde}:F{$hasta}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $hoja->getStyle("F{$desde}:F{$hasta}")->getFont()->setBold(true);

            // Subtotal del tipo
            $hoja->setCellValue("C{$fila}", "SUBTOTAL {$tipo}");
            foreach (['D', 'E', 'F'] as $col) {
                $hoja->setCellValue("{$col}{$fila}", "=SUM({$col}{$desde}:{$col}{$hasta})");
            }
            $hoja->getStyle("C{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $hoja->getStyle("C{$fila}:F{$fila}")->applyFromArray([
                'font'    => ['bold' => true, 'size' => 12],
                'fill'    => $this->relleno(self::CELESTE),
                'borders' => $this->bordes(),
            ]);
            $hoja->getStyle("D{$fila}:F{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $subtotales[] = $fila;

            $fila += 2; // fila en blanco entre grupos
        }

        if ($subtotales === []) {
            $hoja->mergeCells("A2:F2");
            $hoja->setCellValue('A2', "La bodega {$bodega->nombre} no tiene prendas con stock.");
            $hoja->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $hoja->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('6B7280');
            return;
        }

        // Total de la bodega (suma de subtotales)
        $hoja->setCellValue("C{$fila}", "TOTAL BODEGA {$nombreBodega}");
        foreach (['D', 'E', 'F'] as $col) {
            $hoja->setCellValue("{$col}{$fila}", '=' . implode('+', array_map(fn ($f) => "{$col}{$f}", $subtotales)));
        }
        $hoja->getStyle("C{$fila}:F{$fila}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => $this->relleno(self::AZUL_OSCURO),
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getStyle("C{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $hoja->getRowDimension($fila)->setRowHeight(22);

        $hoja->getStyle("D2:F{$fila}")->getNumberFormat()->setFormatCode('#,##0');

        // Encabezado fijo en pantalla y repetido al imprimir
        $hoja->freezePane('A2');
        $hoja->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 1)
            ->setPrintArea("A1:F{$fila}");
        $hoja->getPageMargins()->setLeft(0.4)->setRight(0.4);
        $hoja->getHeaderFooter()
            ->setOddHeader("&L&BInventario de indumentaria - Bodega {$bodega->nombre}&R" . now()->format('d/m/Y H:i'))
            ->setOddFooter('&RPágina &P de &N');
    }

    /** "NOMBRE COLOR X TALLA Y" sin repetir color/talla si ya forman parte del nombre. */
    private function detalle(Indumentaria $p): string
    {
        $texto = mb_strtoupper(trim($p->nombre));

        foreach (['COLOR' => $p->color, 'TALLA' => $p->talla] as $etiqueta => $valor) {
            $valor = mb_strtoupper(trim((string) $valor));
            if ($valor !== '' && !str_contains($texto, "{$etiqueta} {$valor}")) {
                $texto .= " {$etiqueta} {$valor}";
            }
        }

        return $texto;
    }

    private function insertarFoto(Worksheet $hoja, Indumentaria $prenda, string $celda): void
    {
        $gd = $this->miniatura($prenda->image_path);
        if (!$gd) {
            $hoja->setCellValue($celda, 'Sin foto');
            $hoja->getStyle($celda)->getFont()->setSize(8)->setItalic(true)->getColor()->setRGB('9CA3AF');
            return;
        }

        // Escala al alto de la fila sin pasarse del ancho de la columna, y centra.
        $escala = min(self::ALTO_FOTO / imagesy($gd), self::ANCHO_FOTO / imagesx($gd));
        $ancho  = (int) round(imagesx($gd) * $escala);
        $alto   = (int) round(imagesy($gd) * $escala);
        $anchoColumna = (int) round(self::ANCHO_COL_A * 7 + 5);

        $foto = new MemoryDrawing();
        $foto->setName($prenda->nombre);
        $foto->setImageResource($gd);
        $foto->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
        $foto->setMimeType(MemoryDrawing::MIMETYPE_PNG);
        $foto->setResizeProportional(false);
        $foto->setWidth($ancho);
        $foto->setHeight($alto);
        $foto->setCoordinates($celda);
        $foto->setOffsetX(max(0, intdiv($anchoColumna - $ancho, 2)));
        $foto->setOffsetY(max(0, intdiv((int) round(self::ALTO_FILA * 4 / 3) - $alto, 2)));
        $foto->setWorksheet($hoja);
    }

    /**
     * Miniatura PNG (jpg, png, gif o webp) a doble resolución del tamaño mostrado,
     * para que se vea nítida sin inflar el archivo. Null si no hay imagen legible.
     */
    private function miniatura(?string $ruta): ?GdImage
    {
        if (!$ruta) {
            return null;
        }
        if (array_key_exists($ruta, $this->miniaturas)) {
            return $this->miniaturas[$ruta];
        }

        $origen = @imagecreatefromstring((string) @file_get_contents($ruta));
        if (!$origen) {
            return $this->miniaturas[$ruta] = null;
        }

        [$w, $h] = [imagesx($origen), imagesy($origen)];
        $escala = min(1, (self::ALTO_FOTO * 2) / $h, (self::ANCHO_FOTO * 2) / $w);
        [$nw, $nh] = [max(1, (int) round($w * $escala)), max(1, (int) round($h * $escala))];

        $destino = imagecreatetruecolor($nw, $nh);
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 255, 255, 255, 127));
        imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($origen);

        return $this->miniaturas[$ruta] = $destino;
    }

    private function relleno(string $rgb): array
    {
        return ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rgb]];
    }

    private function bordes(): array
    {
        return ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => '808080']]];
    }
}
