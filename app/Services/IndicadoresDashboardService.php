<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cálculo centralizado del Resumen Ejecutivo de Indicadores.
 *
 * Toda la lógica de cumplimiento (ratio, semáforo, meses aplicables) vive aquí para que
 * KPIs, matriz y gráficas usen exactamente la misma fórmula. Por cada año se ejecutan
 * solo dos consultas (indicadores + seguimientos) y el resto se agrega en memoria.
 */
class IndicadoresDashboardService
{
    public const ESTADO_META = 'meta';
    public const ESTADO_RIESGO = 'riesgo';
    public const ESTADO_CRITICO = 'critico';
    public const ESTADO_SIN_DATO = 'sin_dato';

    public const UMBRAL_RIESGO = 0.85;
    public const RATIO_MAX_DESCENDENTE = 2;
    public const SENTIDOS_DESCENDENTES = ['descendente', 'inverso'];

    public const SENTIDO_MANTENIMIENTO = 'mantenimiento';

    /**
     * Periodos por frecuencia. En `seguimientos.mes` se guarda el NÚMERO DE PERIODO
     * (trimestre 1..4, semestre 1..2, anual 1); aquí se traduce al mes de cierre
     * del calendario para poder comparar frecuencias distintas en una misma matriz.
     */
    private const PERIODOS = [
        'mensual' => [
            1 => ['Enero', 1], 2 => ['Febrero', 2], 3 => ['Marzo', 3], 4 => ['Abril', 4],
            5 => ['Mayo', 5], 6 => ['Junio', 6], 7 => ['Julio', 7], 8 => ['Agosto', 8],
            9 => ['Septiembre', 9], 10 => ['Octubre', 10], 11 => ['Noviembre', 11], 12 => ['Diciembre', 12],
        ],
        'bimestral' => [
            1 => ['1er Bimestre', 2], 2 => ['2do Bimestre', 4], 3 => ['3er Bimestre', 6],
            4 => ['4to Bimestre', 8], 5 => ['5to Bimestre', 10], 6 => ['6to Bimestre', 12],
        ],
        'trimestral' => [
            1 => ['1er Trimestre', 3], 2 => ['2do Trimestre', 6], 3 => ['3er Trimestre', 9], 4 => ['4to Trimestre', 12],
        ],
        'cuatrimestral' => [
            1 => ['1er Cuatrimestre', 4], 2 => ['2do Cuatrimestre', 8], 3 => ['3er Cuatrimestre', 12],
        ],
        'semestral' => [
            1 => ['1er Semestre', 6], 2 => ['2do Semestre', 12],
        ],
        'anual' => [
            1 => ['Resultado anual', 12],
        ],
    ];

    private const CACHE_TTL = 600;
    private const CACHE_VERSION_KEY = 'dashboard:ejecutivo:version';

    public function __construct(
        private readonly int $anio,
        private readonly ?int $areaId = null,
        private readonly ?int $frecuenciaId = null,
    ) {}

    /* -----------------------------------------------------------------
     |  Reglas de negocio (puras, reutilizables desde vistas y tests)
     | ----------------------------------------------------------------- */

    public static function esDescendente(?string $sentido): bool
    {
        return in_array(strtolower(trim($sentido ?? '')), self::SENTIDOS_DESCENDENTES, true);
    }

    /**
     * Ratio de cumplimiento (1 = 100 %).
     * Ascendente: valor / meta (requiere meta > 0).
     * Descendente: meta / valor con tope; valor <= 0 se considera cumplido.
     */
    public static function ratio(?float $meta, ?float $valor, bool $descendente): ?float
    {
        if ($valor === null) {
            return null;
        }

        if ($descendente) {
            if ($valor <= 0) {
                return 1.0;
            }

            return $meta === null ? null : min($meta / $valor, self::RATIO_MAX_DESCENDENTE);
        }

        return ($meta !== null && $meta > 0) ? $valor / $meta : null;
    }

    /** Ratio según el sentido del indicador (ascendente, descendente o mantenimiento). */
    public static function ratioPorSentido(?float $meta, ?float $valor, ?string $sentido): ?float
    {
        if (strtolower(trim($sentido ?? '')) !== self::SENTIDO_MANTENIMIENTO) {
            return self::ratio($meta, $valor, self::esDescendente($sentido));
        }

        // Mantenimiento: el ideal es igualar la meta; se penaliza la desviación en ambos sentidos.
        if ($valor === null || $meta === null) {
            return null;
        }
        if (abs($valor - $meta) < 0.0001) {
            return 1.0;
        }

        return $meta == 0.0 ? 0.0 : max(0.0, 1 - abs($valor - $meta) / abs($meta));
    }

    public static function estado(?float $ratio): string
    {
        return match (true) {
            $ratio === null                => self::ESTADO_SIN_DATO,
            $ratio >= 1                    => self::ESTADO_META,
            $ratio >= self::UMBRAL_RIESGO  => self::ESTADO_RIESGO,
            default                        => self::ESTADO_CRITICO,
        };
    }

    /** @return array<int, array{label: string, mes: int}> periodo => etiqueta y mes de cierre */
    public static function periodos(?string $frecuencia): array
    {
        $key = strtolower(trim($frecuencia ?? 'mensual'));
        $periodos = self::PERIODOS[$key] ?? self::PERIODOS['mensual'];

        return array_map(fn ($p) => ['label' => $p[0], 'mes' => $p[1]], $periodos);
    }

    /** Meses de cierre del calendario en los que la frecuencia reporta. */
    public static function mesesAplicables(?string $frecuencia): array
    {
        return array_values(array_column(self::periodos($frecuencia), 'mes'));
    }

    /** Convierte valores capturados como texto ("85,5", "90 %") en número. */
    public static function numero(mixed $valor): ?float
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_numeric($valor)) {
            return (float) $valor;
        }

        $limpio = str_replace([' ', '%', ','], ['', '', '.'], (string) $valor);

        return is_numeric($limpio) ? (float) $limpio : null;
    }

    /**
     * Último mes que ya debería estar reportado: año pasado = 12, año futuro = 0,
     * año en curso = mes anterior al actual (el mes en curso aún no cierra).
     */
    public static function mesCorte(int $anio): int
    {
        $hoy = now();

        return match (true) {
            $anio < $hoy->year => 12,
            $anio > $hoy->year => 0,
            default            => max($hoy->month - 1, 0),
        };
    }

    /* -----------------------------------------------------------------
     |  Caché
     | ----------------------------------------------------------------- */

    /** Invalida todo el panel cambiando la versión de las claves. */
    public static function flush(): void
    {
        Cache::forever(self::CACHE_VERSION_KEY, Str::random(10));
    }

    private static function remember(string $key, \Closure $callback): mixed
    {
        $version = Cache::rememberForever(self::CACHE_VERSION_KEY, fn () => Str::random(10));

        return Cache::remember("dashboard:ejecutivo:{$version}:{$key}", self::CACHE_TTL, $callback);
    }

    public static function aniosDisponibles(): array
    {
        return self::remember('anios', fn () => DB::table('indicadores_anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio')
            ->map(fn ($a) => (int) $a)
            ->all());
    }

    public static function catalogos(): array
    {
        return Cache::remember('dashboard:ejecutivo:catalogos', now()->addHour(), fn () => [
            'areas'       => DB::table('areas')->orderBy('nombre')->get(['id', 'nombre'])->all(),
            'frecuencias' => DB::table('frecuencias_indicadores')->orderBy('id')->get(['id', 'nombre'])->all(),
        ]);
    }

    /* -----------------------------------------------------------------
     |  Panel
     | ----------------------------------------------------------------- */

    public function panel(): array
    {
        $key = "panel:{$this->anio}:" . ($this->areaId ?? 'todas') . ':' . ($this->frecuenciaId ?? 'todas');

        return self::remember($key, fn () => $this->construirPanel());
    }

    private function construirPanel(): array
    {
        $actual = $this->cargarIndicadores($this->anio);
        $anterior = $this->cargarIndicadores($this->anio - 1);
        $resumenAnterior = $this->resumir($anterior);

        // Variación individual vs año anterior (en puntos porcentuales).
        $actual = $actual->map(function (array $ind) use ($anterior) {
            $previo = $anterior->get($ind['id']);
            $ind['ratio_anterior'] = $previo['ratio'] ?? null;
            $ind['variacion'] = ($ind['ratio'] !== null && $ind['ratio_anterior'] !== null)
                ? round(($ind['ratio'] - $ind['ratio_anterior']) * 100, 1)
                : null;

            return $ind;
        });

        $evaluados = $actual->filter(fn ($i) => $i['ratio'] !== null);

        return [
            'anio'        => $this->anio,
            'corte'       => self::mesCorte($this->anio),
            'indicadores' => $actual->all(),
            'resumen'     => $this->resumir($actual) + [
                'cumplimiento_anterior' => $resumenAnterior['cumplimiento'],
            ],
            'tendencia'          => $this->tendenciaMensual($actual),
            'tendencia_anterior' => $this->tendenciaMensual($anterior),
            'cobertura'          => $this->coberturaMensual($actual, self::mesCorte($this->anio)),
            'areas'              => $this->rankingAreas($actual),
            'mejores'  => $evaluados->sortByDesc('ratio')->take(5)->keys()->all(),
            'alertas'  => $evaluados->filter(fn ($i) => $i['ratio'] < 1)->sortBy('ratio')->take(5)->keys()->all(),
            'series_anterior' => $anterior->map(fn ($i) => [
                'valores' => array_values(array_map(fn ($m) => $m['valor'], $i['meses'])),
                'meta'    => $i['meta'],
            ])->all(),
        ];
    }

    private function cargarIndicadores(int $anio): Collection
    {
        $filas = DB::table('indicadores_anio as ia')
            ->join('indicadores as i', 'i.id', '=', 'ia.indicador_id')
            ->leftJoin('areas as a', 'a.id', '=', 'i.area_id')
            ->leftJoin('frecuencias_indicadores as f', 'f.id', '=', 'i.frecuencia_id')
            ->leftJoin('users as u', 'u.id', '=', 'i.responsable_id')
            ->where('ia.anio', $anio)
            ->when($this->areaId, fn ($q, $id) => $q->where('i.area_id', $id))
            ->when($this->frecuenciaId, fn ($q, $id) => $q->where('i.frecuencia_id', $id))
            ->orderBy('a.nombre')
            ->orderBy('i.nombre')
            ->get([
                'ia.id as ia_id',
                'ia.meta',
                'ia.resultado_obtenido',
                'ia.observacion',
                'ia.ultima_revision',
                'i.id',
                'i.nombre',
                'i.sentido',
                'i.forma_calculo',
                'i.accion_tomar',
                'i.area_id',
                'a.nombre as area',
                'f.nombre as frecuencia',
                'u.name as responsable',
            ]);

        if ($filas->isEmpty()) {
            return collect();
        }

        // orderBy('id') => si hubiera duplicados por mes, prevalece el último registrado.
        $seguimientos = DB::table('seguimientos')
            ->whereIn('indicador_anio_id', $filas->pluck('ia_id'))
            ->orderBy('id')
            ->get(['indicador_anio_id', 'mes', 'valor'])
            ->groupBy('indicador_anio_id');

        $corte = self::mesCorte($anio);

        return $filas->mapWithKeys(function ($f) use ($seguimientos, $corte) {
            $descendente = self::esDescendente($f->sentido);
            $meta = self::numero($f->meta);
            $periodos = self::periodos($f->frecuencia);
            $aplicables = array_column($periodos, 'mes');

            // periodo guardado -> mes de cierre del calendario
            $valores = [];
            foreach (($seguimientos->get($f->ia_id) ?? collect())->pluck('valor', 'mes') as $periodo => $valor) {
                if (isset($periodos[(int) $periodo])) {
                    $valores[$periodos[(int) $periodo]['mes']] = $valor;
                }
            }

            $meses = [];
            $esperados = 0;
            $reportados = 0;
            $ultimo = null;

            foreach (range(1, 12) as $m) {
                $aplica = in_array($m, $aplicables, true);
                $valor = $aplica ? self::numero($valores[$m] ?? null) : null;
                $ratio = self::ratioPorSentido($meta, $valor, $f->sentido);
                $vencido = $aplica && $m <= $corte;

                if ($vencido) {
                    $esperados++;
                    $reportados += $valor !== null ? 1 : 0;
                }
                if ($valor !== null) {
                    $ultimo = $m;
                }

                $meses[$m] = [
                    'aplica'  => $aplica,
                    'vencido' => $vencido,
                    'valor'   => $valor,
                    'ratio'   => $ratio,
                    'estado'  => self::estado($ratio),
                ];
            }

            $resultado = self::numero($f->resultado_obtenido);
            $ratio = self::ratioPorSentido($meta, $resultado, $f->sentido);
            $valoresReportados = array_filter(array_column($meses, 'valor'), fn ($v) => $v !== null);

            return [(int) $f->id => [
                'id'            => (int) $f->id,
                'nombre'        => $f->nombre,
                'area_id'       => (int) $f->area_id,
                'area'          => $f->area ?? 'Sin área',
                'frecuencia'    => $f->frecuencia ?? 'Mensual',
                'responsable'   => $f->responsable,
                'descendente'   => $descendente,
                'sentido'       => $f->sentido ?: 'ascendente',
                'forma_calculo' => $f->forma_calculo,
                'accion_tomar'  => $f->accion_tomar,
                'observacion'   => $f->observacion,
                'ultima_revision' => $f->ultima_revision,
                'meta'          => $meta,
                'resultado'     => $resultado,
                'ratio'         => $ratio,
                'estado'        => self::estado($ratio),
                'meses'         => $meses,
                'esperados'     => $esperados,
                'reportados'    => $reportados,
                'ultimo_mes'    => $ultimo,
                'promedio'      => $valoresReportados ? array_sum($valoresReportados) / count($valoresReportados) : null,
            ]];
        });
    }

    private function resumir(Collection $indicadores): array
    {
        $ratios = $indicadores->pluck('ratio')->filter(fn ($r) => $r !== null);
        $conteo = $indicadores->countBy('estado');
        $esperados = $indicadores->sum('esperados');
        $reportados = $indicadores->sum('reportados');

        return [
            'total'        => $indicadores->count(),
            'evaluados'    => $ratios->count(),
            'cumplimiento' => $ratios->isEmpty() ? null : round($ratios->avg() * 100, 1),
            'en_meta'      => $conteo[self::ESTADO_META] ?? 0,
            'en_riesgo'    => $conteo[self::ESTADO_RIESGO] ?? 0,
            'critico'      => $conteo[self::ESTADO_CRITICO] ?? 0,
            'sin_dato'     => $conteo[self::ESTADO_SIN_DATO] ?? 0,
            'esperados'    => $esperados,
            'reportados'   => $reportados,
            'cobertura'    => $esperados > 0 ? round($reportados / $esperados * 100, 1) : null,
        ];
    }

    /** Promedio del cumplimiento mensual (%) de todos los indicadores que reportaron ese mes. */
    private function tendenciaMensual(Collection $indicadores): array
    {
        return array_map(function ($m) use ($indicadores) {
            $ratios = $indicadores->pluck("meses.{$m}.ratio")->filter(fn ($r) => $r !== null);

            return $ratios->isEmpty() ? null : round($ratios->avg() * 100, 1);
        }, range(1, 12));
    }

    private function coberturaMensual(Collection $indicadores, int $corte): array
    {
        $reportados = [];
        $pendientes = [];

        foreach (range(1, 12) as $m) {
            if ($m > $corte) {
                $reportados[] = null;
                $pendientes[] = null;
                continue;
            }

            $vencidos = $indicadores->filter(fn ($i) => $i['meses'][$m]['vencido']);
            $ok = $vencidos->filter(fn ($i) => $i['meses'][$m]['valor'] !== null)->count();

            $reportados[] = $ok;
            $pendientes[] = $vencidos->count() - $ok;
        }

        return compact('reportados', 'pendientes');
    }

    private function rankingAreas(Collection $indicadores): array
    {
        return $indicadores
            ->groupBy('area_id')
            ->map(function (Collection $grupo) {
                $ratios = $grupo->pluck('ratio')->filter(fn ($r) => $r !== null);
                $promedio = $ratios->isEmpty() ? null : round($ratios->avg() * 100, 1);

                return [
                    'id'       => $grupo->first()['area_id'],
                    'nombre'   => $grupo->first()['area'],
                    'promedio' => $promedio,
                    'estado'   => self::estado($promedio === null ? null : $promedio / 100),
                    'total'    => $grupo->count(),
                    'en_meta'  => $grupo->where('estado', self::ESTADO_META)->count(),
                ];
            })
            ->sortByDesc(fn ($a) => $a['promedio'] ?? -INF)
            ->values()
            ->all();
    }
}
