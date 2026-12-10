<?php

namespace App\Console\Commands;

use App\Models\Vehiculo;
use App\Notifications\MatriculaPorVencer;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class NotificarMatriculasPorVencer extends Command
{
    protected $signature = 'vehiculos:notificar-matriculas';

    protected $description = 'Envía correo cuando la matrícula de un vehículo vence en 5 días y en 1 día';

    /** Días de anticipación con los que se notifica. */
    protected array $diasAviso = [5, 1];

    /** Correo que recibe las alertas. */
    protected string $correo = 'asistentesistemas@corpbm.com';

    public function handle(): int
    {
        $enviados = 0;

        foreach ($this->diasAviso as $dias) {
            $fecha = Carbon::today()->addDays($dias);

            $vehiculos = Vehiculo::whereDate('fecha_matriculacion', $fecha)->get();

            foreach ($vehiculos as $vehiculo) {
                Notification::route('mail', $this->correo)
                    ->notify(new MatriculaPorVencer($vehiculo, $dias));

                $this->info("Notificado: {$vehiculo->placa} (vence en {$dias} día(s), {$fecha->format('d/m/Y')})");
                $enviados++;
            }
        }

        $this->info("Total de notificaciones enviadas: {$enviados}");

        return self::SUCCESS;
    }
}
