{{-- Etiqueta con el estado del último correo. Requiere $correo (array|null). --}}
@php($fecha = $correo ? \Illuminate\Support\Carbon::parse($correo['fecha'])->format('d/m/Y H:i') : null)
@php([$clase, $icono, $texto] = match ($correo['estado'] ?? null) {
    'enviado'    => ['bg-emerald-50 text-emerald-700', 'fa-circle-check', "Correo enviado {$fecha}"],
    'error'      => ['bg-rose-50 text-rose-700', 'fa-triangle-exclamation', "Falló el correo {$fecha}"],
    'sin_correo' => ['bg-amber-50 text-amber-700', 'fa-triangle-exclamation', 'No tiene correo registrado'],
    default      => ['bg-gray-100 text-gray-600', 'fa-envelope', 'Sin registro de envío'],
})
<span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $clase }}" title="{{ $correo['destino'] ?? '' }}">
    <i class="fas {{ $icono }} text-[10px]"></i> {{ $texto }}
</span>
