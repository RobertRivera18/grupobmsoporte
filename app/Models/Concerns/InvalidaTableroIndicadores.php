<?php

namespace App\Models\Concerns;

use App\Services\IndicadoresDashboardService;

/**
 * Invalida la caché del Resumen Ejecutivo cuando cambian indicadores, metas o seguimientos.
 */
trait InvalidaTableroIndicadores
{
    protected static function bootInvalidaTableroIndicadores(): void
    {
        static::saved(fn () => IndicadoresDashboardService::flush());
        static::deleted(fn () => IndicadoresDashboardService::flush());
    }
}
