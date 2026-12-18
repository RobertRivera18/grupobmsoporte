<?php

namespace App\Services;

use App\Models\Actas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

/**
 * Archivos del módulo de credenciales: acta Word (OpenTBS), foto adjunta y
 * comprobante firmado. Todo se guarda en el disco "public".
 */
class ActaCredencialService
{
    private const PLANTILLA = 'acta.docx';
    private const CARPETA_IMAGENES = 'actas/imagenes';
    private const CARPETA_FIRMAS = 'actas/actaCredencial';
    private const ANCHO_MAX_IMAGEN = 1200;

    /** @return string Ruta del .docx generado (el llamador lo descarga y borra). */
    public function generarActa(Actas $acta): string
    {
        $acta->loadMissing('user');

        if (!$acta->user) {
            throw new RuntimeException('El acta no tiene un colaborador asociado.');
        }

        $rutaPlantilla = public_path('templates/' . self::PLANTILLA);
        if (!is_file($rutaPlantilla)) {
            throw new RuntimeException('No se encontró la plantilla ' . self::PLANTILLA . '.');
        }

        require_once app_path('Libraries/tbs_class.php');
        require_once app_path('Libraries/tbs_plugin_opentbs.php');

        $tbs = new \clsTinyButStrong;
        $tbs->Plugin(TBS_INSTALL, OPENTBS_PLUGIN);
        $tbs->LoadTemplate($rutaPlantilla, OPENTBS_ALREADY_UTF8);

        $fecha = $acta->fecha_entrega ?? now();

        $tbs->MergeField('pro.colaborador', $acta->user->name ?: 'Sin nombre');
        $tbs->MergeField('pro.cedula', $acta->user->cedula ?: 'Sin cédula');
        $tbs->MergeField('pro.fecha', $fecha->format('d/m/Y'));

        $destino = storage_path('app/' . $this->nombreDescarga($acta));
        $tbs->Show(OPENTBS_FILE, $destino);

        if (!is_file($destino)) {
            throw new RuntimeException('El archivo no se generó correctamente.');
        }

        return $destino;
    }

    public function nombreDescarga(Actas $acta, string $extension = 'docx'): string
    {
        $nombre = Str::slug($acta->user?->name ?? 'colaborador', '_');
        $fecha = ($acta->fecha_entrega ?? now())->format('d_m_Y');

        return "acta_credencial_{$nombre}_{$fecha}.{$extension}";
    }

    /** Comprime y redimensiona la foto. Devuelve la ruta relativa en el disco public. */
    public function guardarImagen(UploadedFile $imagen): string
    {
        $jpeg = (new ImageManager(new Driver()))
            ->read($imagen->getRealPath())
            ->scaleDown(width: self::ANCHO_MAX_IMAGEN)
            ->toJpeg(75);

        $ruta = self::CARPETA_IMAGENES . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($ruta, (string) $jpeg);

        return $ruta;
    }

    /** Guarda el comprobante firmado y reemplaza el anterior si existía. */
    public function guardarFirma(Actas $acta, UploadedFile $archivo): void
    {
        $nombre = 'firmada_' . Str::slug($acta->user?->name ?? 'colaborador', '_') . '_' . now()->format('Ymd_His')
            . '.' . strtolower($archivo->getClientOriginalExtension());

        $nueva = $archivo->storeAs(self::CARPETA_FIRMAS, $nombre, 'public');
        $anterior = $acta->ruta_firma;

        $acta->update(['ruta_firma' => $nueva]);

        if ($anterior && $anterior !== $nueva) {
            Storage::disk('public')->delete($anterior);
        }
    }
}
