<?php

namespace App\Services;

use App\Models\SalidaEquipo;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use ZipArchive;

/**
 * Genera el acta Word de una salida de equipo a partir de
 * templates/acta_salida_equipo.docx (salidaEquiposAdministrativo.docx con variables).
 */
class ActaSalidaEquipoService
{
    private const PLANTILLA = 'acta_salida_equipo.docx';

    /** @return string Ruta del .docx generado (el llamador lo descarga y borra). */
    public function generar(SalidaEquipo $salida): string
    {
        $salida->loadMissing(['equipo', 'user']);

        $plantilla = public_path('templates/' . self::PLANTILLA);
        if (!is_file($plantilla)) {
            throw new RuntimeException('No se encontró la plantilla ' . self::PLANTILLA . '.');
        }

        $equipo = $salida->equipo;

        $tpl = new TemplateProcessor($plantilla);
        $tpl->setValues([
            'fecha' => $salida->created_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'descripcion' => $this->texto(Str::upper((string) $equipo?->nombre)),
            'marca' => $this->texto(Str::upper((string) $equipo?->marca)),
            'modelo' => $this->texto($equipo?->modelo),
            'serie' => $this->texto($equipo?->serie),
            'solicitante' => $this->texto($salida->user?->name),
            'periodo' => $this->periodo($salida),
        ]);

        // Nombre único en disco: dos descargas simultáneas no deben pisarse
        $carpeta = storage_path('app/tmp');
        File::ensureDirectoryExists($carpeta);
        $destino = $carpeta . '/' . Str::uuid() . '.docx';
        $tpl->saveAs($destino);

        if (!$salida->autorizada) {
            $this->quitarFirma($destino);
        }

        return $destino;
    }

    public function nombreArchivo(SalidaEquipo $salida): string
    {
        return "acta_salida_equipo_{$salida->id}_" . Str::slug($salida->user?->name ?? 'usuario', '_') . '.docx';
    }

    /** La firma de TIC es la única imagen del cuerpo; sin aprobación no debe aparecer. */
    private function quitarFirma(string $ruta): void
    {
        $zip = new ZipArchive();
        $listo = false;

        if ($zip->open($ruta) === true) {
            $xml = preg_replace('/<w:drawing>.*?<\/w:drawing>/s', '', (string) $zip->getFromName('word/document.xml'), -1, $quitadas);
            $listo = $xml && $quitadas > 0 && $zip->addFromString('word/document.xml', $xml);
            $listo = $zip->close() && $listo;
        }

        if (!$listo) {
            File::delete($ruta);
            throw new RuntimeException('No se pudo preparar el acta sin firma.');
        }
    }

    private function periodo(SalidaEquipo $salida): string
    {
        $desde = $salida->fecha_salida_solicitada?->format('d/m/Y') ?? 'N/A';

        return $salida->indefinida
            ? "a partir del {$desde} por tiempo indefinido"
            : "del {$desde} al {$salida->fecha_retorno_estimada->format('d/m/Y')}";
    }

    private function texto(?string $valor): string
    {
        $valor = trim((string) $valor);

        return htmlspecialchars($valor === '' ? 'N/A' : $valor, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
