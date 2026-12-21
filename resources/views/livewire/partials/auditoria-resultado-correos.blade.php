{{-- Contenido de la ventana de resultado. Requiere $resultados y $prefijo. --}}
@if ($prefijo)
    <p class="mb-3 text-sm text-gray-600">{{ $prefijo }}</p>
@endif
<ul class="space-y-2 text-left text-sm">
    @foreach ($resultados as $r)
        @php($ok = $r['estado'] === 'enviado')
        <li @class(['flex items-start gap-3 rounded-xl p-3', 'bg-emerald-50 text-emerald-700' => $ok, 'bg-rose-50 text-rose-700' => !$ok])>
            <i class="fas {{ $ok ? 'fa-circle-check' : 'fa-triangle-exclamation' }} mt-0.5"></i>
            <span class="min-w-0">
                <b>{{ $r['nombre'] }}</b> ({{ $r['rol'] }})<br>
                {{ match ($r['estado']) {
                    'enviado' => 'Enviado a ' . $r['correo'],
                    'error'   => 'No se pudo enviar a ' . $r['correo'],
                    default   => 'No tiene correo registrado',
                } }}
            </span>
        </li>
    @endforeach
</ul>
