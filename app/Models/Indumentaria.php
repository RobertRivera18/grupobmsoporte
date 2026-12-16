<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Indumentaria extends Model
{
    protected $fillable = ['nombre', 'tipo', 'color', 'talla', 'image'];

    /** Carpeta (en el disco "public") donde se guardan las imágenes. */
    public const CARPETA_IMAGENES = 'indumentarias';

    /** Caché con las opciones de filtro del listado (tipos, colores, tallas). */
    public const CACHE_FILTROS = 'indumentarias.opciones_filtro';

    /** Tipos admitidos: valor guardado => etiqueta visible. */
    public const TIPOS = [
        'camisas'     => 'Camisa',
        'camisetas'   => 'Camiseta',
        'buzos'       => 'Buzo',
        'chompa'      => 'Chompa',
        'chaleco'     => 'Chaleco',
        'impermeable' => 'Impermeable',
        'pantalon'    => 'Pantalón',
        'medias'      => 'Medias',
        'casco'       => 'Casco',
        'gorra'       => 'Gorra',
        'bolso'       => 'Bolso',
        'lonchera'    => 'Lonchera',
    ];

    public const TALLAS_LETRA    = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
    public const TALLAS_PANTALON = ['28', '30', '32', '34', '36', '38', '40', '42', '44'];

    /** Tipos que se miden con tallas de letra. */
    private const TIPOS_CON_TALLA_LETRA = ['camisas', 'camisetas', 'buzos', 'chompa', 'chaleco', 'impermeable'];

    protected static function booted(): void
    {
        // Las opciones de filtro dependen de los datos: se invalidan ante cualquier cambio.
        $limpiarCache = fn () => Cache::forget(self::CACHE_FILTROS);

        static::saved($limpiarCache);
        static::deleted(function (Indumentaria $indumentaria) use ($limpiarCache) {
            $limpiarCache();
            $indumentaria->eliminarImagen();
        });
    }

    /* =============================
     | CATÁLOGOS
     =============================*/

    /** Tallas válidas por tipo (vacío = el tipo no maneja talla). */
    public static function tallasPorTipo(): array
    {
        $mapa = array_fill_keys(array_keys(self::TIPOS), []);

        foreach (self::TIPOS_CON_TALLA_LETRA as $tipo) {
            $mapa[$tipo] = self::TALLAS_LETRA;
        }
        $mapa['pantalon'] = [...self::TALLAS_LETRA, ...self::TALLAS_PANTALON];

        return $mapa;
    }

    public static function etiquetaTipo(?string $tipo): string
    {
        return self::TIPOS[$tipo] ?? ($tipo ? ucfirst($tipo) : 'Sin tipo');
    }

    /* =============================
     | RELACIONES
     =============================*/

    // 🆕 Inventario nuevo
    public function inventarios()
    {
        return $this->hasMany(InventarioIndumentaria::class);
    }

    // ♻️ Inventario usado
    public function inventariosUsados()
    {
        return $this->hasMany(InventarioIndumentariaUsada::class);
    }

    public function entregasDetalle()
    {
        return $this->hasMany(EntregaDetalleIndumentaria::class);
    }

    public function devolucionesDetalle()
    {
        return $this->hasMany(DevolucionDetalleIndumentaria::class, 'indumentaria_id');
    }

    public function ingresos()
    {
        return $this->hasMany(IngresoIndumentaria::class);
    }

    public function egresos()
    {
        return $this->hasMany(EgresoIndumentaria::class);
    }

    public function traspasosDetalle()
    {
        return $this->hasMany(TraspasoDetalleIndumentaria::class);
    }

    /**
     * Relaciones con historial (kárdex). Todas tienen ON DELETE CASCADE en BD,
     * así que borrar una prenda con movimientos destruiría ese historial.
     */
    public const RELACIONES_MOVIMIENTOS = [
        'ingresos'            => 'ingreso(s)',
        'egresos'             => 'egreso(s)',
        'entregasDetalle'     => 'entrega(s)',
        'devolucionesDetalle' => 'devolución(es)',
        'traspasosDetalle'    => 'traslado(s)',
    ];

    /** Resumen legible de los movimientos que impiden eliminarla ("3 entrega(s), 1 ingreso(s)"). */
    public function resumenMovimientos(): ?string
    {
        $partes = [];

        foreach (self::RELACIONES_MOVIMIENTOS as $relacion => $etiqueta) {
            $total = $this->{$relacion}()->count();
            if ($total > 0) {
                $partes[] = "{$total} {$etiqueta}";
            }
        }

        return $partes ? implode(', ', $partes) : null;
    }

    /* =============================
     | ACCESSORS
     =============================*/

    // 🆕 Total inventario nuevo (usa withSum si viene precargado)
    public function getStockNuevoAttribute(): int
    {
        return array_key_exists('total_nuevo', $this->attributes)
            ? (int) $this->attributes['total_nuevo']
            : (int) $this->inventarios->sum('stock');
    }

    // ♻️ Total inventario usado
    public function getStockUsadoAttribute(): int
    {
        return array_key_exists('total_usado', $this->attributes)
            ? (int) $this->attributes['total_usado']
            : (int) $this->inventariosUsados->sum('stock');
    }

    // 📊 Total general
    public function getStockTotalAttribute(): int
    {
        return $this->stock_nuevo + $this->stock_usado;
    }

    /**
     * URL pública de la imagen. Las prendas antiguas guardaban la imagen en
     * public/indumentarias (al editar) o en storage/app/public (al crear);
     * se resuelven ambas ubicaciones.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (!$this->image) {
                return null;
            }

            if (Storage::disk('public')->exists($this->image)) {
                return asset('storage/' . $this->image);
            }

            return is_file(public_path($this->image)) ? asset($this->image) : null;
        });
    }

    /** Ruta absoluta del archivo de imagen (disco public o carpeta legacy), o null si no existe. */
    protected function imagePath(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (!$this->image) {
                return null;
            }

            if (Storage::disk('public')->exists($this->image)) {
                return Storage::disk('public')->path($this->image);
            }

            return is_file(public_path($this->image)) ? public_path($this->image) : null;
        });
    }

        protected function tipoLabel(): Attribute
    {
        return Attribute::get(fn () => self::etiquetaTipo($this->tipo));
    }

    /* =============================
     | IMAGEN
     =============================*/

    /** Borra el archivo de imagen, esté en el disco public o en la carpeta legacy de public/. */
    public function eliminarImagen(): void
    {
        if (!$this->image) {
            return;
        }

        Storage::disk('public')->delete($this->image);

        $legacy = public_path($this->image);
        if (str_starts_with($this->image, self::CARPETA_IMAGENES . '/') && is_file($legacy)) {
            @unlink($legacy);
        }
    }
}
