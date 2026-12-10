<?php

namespace App\Notifications;

use App\Models\Vehiculo;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MatriculaPorVencer extends Notification
{
    use Queueable;

    public $vehiculo;
    public $diasRestantes;

    public function __construct(Vehiculo $vehiculo, int $diasRestantes)
    {
        $this->vehiculo = $vehiculo;
        $this->diasRestantes = $diasRestantes;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $placa = $this->vehiculo->placa;
        $plazo = $this->diasRestantes === 1 ? 'mañana (1 día)' : "en {$this->diasRestantes} días";

        $titulo = $this->diasRestantes === 1
            ? "🚨 La matrícula del vehículo {$placa} vence mañana"
            : "⚠️ La matrícula del vehículo {$placa} vence en {$this->diasRestantes} días";

        return (new MailMessage)
            ->subject($titulo)
            ->markdown('mail.matricula-por-vencer', [
                'titulo'          => $titulo,
                'plazo'           => $plazo,
                'diasRestantes'   => $this->diasRestantes,
                'placa'           => $placa,
                'marca'           => $this->vehiculo->marca,
                'modelo'          => $this->vehiculo->modelo,
                'color'           => $this->vehiculo->color,
                'fechaMatricula'  => $this->vehiculo->fecha_matriculacion->format('d/m/Y'),
                'url'             => route('admin.matriculas'),
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'vehiculo_id'         => $this->vehiculo->id,
            'placa'               => $this->vehiculo->placa,
            'fecha_matriculacion' => $this->vehiculo->fecha_matriculacion->format('Y-m-d'),
            'dias_restantes'      => $this->diasRestantes,
        ];
    }
}
