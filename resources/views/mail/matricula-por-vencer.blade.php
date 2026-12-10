<x-mail::message>
# {{ $titulo }}

Estimado(a) equipo de **Sistemas**,

Le informamos que la matrícula del siguiente vehículo vence **{{ $plazo }}**.

<x-mail::panel>

## 🚗 Datos del Vehículo

**Placa:** {{ $placa }}

**Marca:** {{ $marca ?? 'N/D' }}

**Modelo:** {{ $modelo ?? 'N/D' }}

**Color:** {{ $color ?? 'N/D' }}

**Fecha de vencimiento de matrícula:** {{ $fechaMatricula }}

**Días restantes:** {{ $diasRestantes }}

</x-mail::panel>

<x-mail::button :url="$url" :color="$diasRestantes === 1 ? 'error' : 'success'">
Ver Matrículas
</x-mail::button>

Por favor, gestione la renovación de la matrícula antes de la fecha de vencimiento para evitar multas o inconvenientes con el vehículo.

Atentamente,

**Departamento de TICs** **Grupo BM**
</x-mail::message>
