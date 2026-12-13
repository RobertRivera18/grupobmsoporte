<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cuadrilla extends Model
{
    /** tipo_equipo_id correspondiente a las líneas telefónicas (recargas). */
    public const TIPO_EQUIPO_LINEA = 4;

    public const CIUDADES = [
        1 => 'Guayaquil',
        2 => 'Quito',
    ];

    /** Rol => ciudad que puede gestionar. Los roles ausentes ven todas. */
    public const CIUDAD_POR_ROL = [
        'operador1' => 1,
        'operador2' => 2,
    ];

    public const EMPRESAS = [
        1 => 'Claro',
        2 => 'CNEL',
    ];

    /** Grupo asignado automáticamente según la ciudad (Guayaquil → R2, Quito → R1). */
    public const GRUPO_POR_CIUDAD = [
        1 => 2,
        2 => 1,
    ];

    public const ESTADOS = [
        0 => 'En revisión',
        1 => 'Publicada',
    ];

    protected $table = "cuadrillas";
    protected $fillable = [
        'cua_nombre',
        'cua_empresa',
        'cua_ciudad',
        'recargas',
        'grupo_id'
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'cuadrilla_user', 'cuadrilla_id', 'user_id')
            ->withPivot(['id', 'fecha_inicio', 'fecha_fin', 'motivo_salida'])
            ->withTimestamps();
    }

    public function usersActivos()
    {
        return $this->users()->wherePivotNull('fecha_fin');
    }

    public function equipos()
    {
        return $this->belongsToMany(Equipos::class, 'equipos_cuadrilla', 'cuadrilla_id', 'equipo_id');
    }

    public function equiposActivos()
    {
        return $this->equipos()->wherePivotNull('fecha_fin');
    }


    public function reportes()
    {
        return $this->belongsToMany(Report::class, 'reporte_recarga_detalles', 'cuadrilla_id', 'reporte_id')
            ->withPivot('valor_recarga', 'observacion')
            ->withTimestamps();
    }

    public function grupo()
    {
        return $this->belongsTo(Grupo::class, 'grupo_id');
    }
    public function tecnologias()
    {
        return $this->belongsToMany(Tecnologia::class, 'cuadrilla_tecnologia', 'cuadrilla_id', 'tecnologia_id')
            ->withTimestamps();
    }
    public function inventarios()
    {
        return $this->hasMany(InventarioControl::class, 'cuadrilla_id');
    }

    public function getCiudadNombreAttribute(): string
    {
        return self::CIUDADES[(int) $this->cua_ciudad] ?? 'Sin ciudad';
    }

    public function getEmpresaNombreAttribute(): string
    {
        return self::EMPRESAS[(int) $this->cua_empresa] ?? 'Sin empresa';
    }

    public function usersHistoricos()
    {
        return $this->users()->wherePivotNotNull('fecha_fin');
    }

    public function actas()
    {
        return $this->hasMany(ActaFirmada::class, 'cuadrilla_id');
    }

    /**
     * Motivos por los que no debe eliminarse físicamente (se perdería historial
     * por los ON DELETE CASCADE o fallaría por llaves foráneas).
     *
     * @return array<string>
     */
    public function bloqueosParaEliminar(): array
    {
        $this->loadCount(['users', 'equipos', 'reportes', 'inventarios', 'actas']);

        return array_values(array_filter([
            $this->users_count ? "{$this->users_count} registro(s) de colaboradores" : null,
            $this->equipos_count ? "{$this->equipos_count} registro(s) de equipos" : null,
            $this->reportes_count ? "{$this->reportes_count} reporte(s) de recargas" : null,
            $this->inventarios_count ? "{$this->inventarios_count} registro(s) de inventario" : null,
            $this->actas_count ? "{$this->actas_count} acta(s) firmada(s)" : null,
        ]));
    }

    /* ---------------------------------------------------------------
     |  Scopes del módulo de recargas
     * --------------------------------------------------------------- */

    /** Cuadrillas con al menos una línea activa asignada. */
    public function scopeConLineaActiva($query)
    {
        return $query->whereHas('equiposActivos', fn($q) => $q->where('equipos.tipo_equipo_id', self::TIPO_EQUIPO_LINEA));
    }

    /** Eager loading necesario para listar cuadrillas en los reportes de recargas. */
    public function scopeConDatosRecarga($query)
    {
        return $query->with([
            'equiposActivos' => fn($q) => $q->where('equipos.tipo_equipo_id', self::TIPO_EQUIPO_LINEA),
            'usersActivos:users.id,users.name',
        ]);
    }

    /** Restringe por ciudad según el rol del usuario (operador1 / operador2). */
    public function scopeVisiblesParaRol($query, ?string $rol)
    {
        $ciudad = self::CIUDAD_POR_ROL[$rol] ?? null;

        return $query->when($ciudad, fn($q) => $q->where('cua_ciudad', $ciudad));
    }

    /** Búsqueda por nombre, ciudad, serie de línea o integrante. */
    public function scopeBuscarRecarga($query, ?string $term)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . $term . '%';
        $ciudades = array_keys(array_filter(
            self::CIUDADES,
            fn($nombre) => stripos($nombre, $term) !== false
        ));

        return $query->where(function ($q) use ($like, $ciudades) {
            $q->where('cua_nombre', 'like', $like)
                ->when($ciudades, fn($q) => $q->orWhereIn('cua_ciudad', $ciudades))
                ->orWhereHas('equiposActivos', fn($e) => $e->where('equipos.serie', 'like', $like))
                ->orWhereHas('usersActivos', fn($u) => $u->where('users.name', 'like', $like));
        });
    }
}
