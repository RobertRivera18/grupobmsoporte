<?php

namespace App\Services;

use App\Models\InformeAuditoria;
use App\Models\InformeNoConformidad;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;

/**
 * Genera el informe Word de un proceso de auditoría a partir de la plantilla
 * templates/nueva.docx (PhpWord TemplateProcessor).
 */
class InformeAuditoriaService
{
    private const PLANTILLA = 'nueva.docx';

    /** @return string Ruta del .docx generado (el llamador lo descarga y borra). */
    public function generar(InformeAuditoria $informe): string
    {
        $informe->loadMissing(['noConformidades.norma', 'auditoriaProceso.area', 'auditoriaProceso.auditoria']);

        $rutaPlantilla = public_path('templates/' . self::PLANTILLA);
        if (!is_file($rutaPlantilla)) {
            throw new RuntimeException('No se encontró la plantilla ' . self::PLANTILLA . '.');
        }

        $proceso = $informe->auditoriaProceso;
        $auditoria = $proceso?->auditoria;

        $tpl = new TemplateProcessor($rutaPlantilla);

        $tpl->setValue('fecha', now()->format('d/m/Y'));
        $tpl->setValue('area', $this->texto($proceso?->area?->nombre ?? 'N/A'));
        $tpl->setValue('fecha_inicio', $auditoria?->fecha_inicio?->format('d/m/Y') ?? 'N/A');
        $tpl->setValue('fecha_informe', $informe->updated_at?->format('d/m/Y') ?? 'N/A');
        $tpl->setValue('resumen', $this->texto($informe->resumen));
        $tpl->setValue('descripcion', $this->htmlAWord($informe->descripcion));

        $hallazgos = $informe->noConformidades->values();

        if ($hallazgos->isNotEmpty()) {
            $tpl->cloneRow('no', $hallazgos->count());

            foreach ($hallazgos as $i => $nc) {
                $n = $i + 1;
                $tpl->setValue("no#{$n}", $n);
                $tpl->setValue("descripcion_nc#{$n}", $this->texto($nc->descripcion));
                $tpl->setValue("evidencia#{$n}", $this->texto($nc->evidencia));
                $tpl->setValue("reg_iso#{$n}", $this->texto($nc->norma?->codigo ?? 'N/A'));
                $tpl->setValue("tipo#{$n}", InformeNoConformidad::TIPOS[$nc->tipo]['label'] ?? 'Hallazgo');
            }
        } else {
            $tpl->setValue('no', '—');
            $tpl->setValue('descripcion_nc', 'No se registraron hallazgos.');
            $tpl->setValue('evidencia', '—');
            $tpl->setValue('reg_iso', '—');
            $tpl->setValue('tipo', '—');
        }

        $destino = storage_path('app/' . $this->nombreArchivo($informe));
        $tpl->saveAs($destino);

        return $destino;
    }

    public function nombreArchivo(InformeAuditoria $informe): string
    {
        $proceso = $informe->auditoriaProceso;
        $area = Str::slug($proceso?->area?->nombre ?? 'area', '_');
        $anio = $proceso?->auditoria?->anio ?? now()->year;

        return "informe_auditoria_{$anio}_{$area}.docx";
    }

    private function texto(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Convierte el HTML de Quill a texto plano con saltos de línea de Word. */
    private function htmlAWord(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $html = str_replace(["\r\n", "\r"], "\n", $html);
        $html = preg_replace('/<\/(p|div|h[1-6])>|<br\s*\/?>/i', "\n", $html);
        $html = preg_replace('/<li[^>]*>/i', "\n• ", $html);
        $html = preg_replace('/<\/?(ul|ol|li)[^>]*>/i', "\n", $html);

        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = trim(preg_replace("/\n{2,}/", "\n", $texto));

        return str_replace("\n", '</w:t><w:br/><w:t>', $this->texto($texto));
    }
}
