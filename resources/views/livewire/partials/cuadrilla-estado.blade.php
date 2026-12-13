@php $publicada = $cuadrilla->estado == 1; @endphp
@if ($esAdmin)
    <label class="inline-flex items-center gap-2 cursor-pointer" title="Cambiar estado">
        <input type="checkbox" class="sr-only peer"
            wire:change="actualizarEstado({{ $cuadrilla->id }}, $event.target.checked)"
            wire:loading.attr="disabled" wire:target="actualizarEstado"
            @checked($publicada)>
        <span class="relative w-9 h-5 bg-gray-200 rounded-full peer peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-300
                     after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:shadow after:transition-all
                     peer-checked:after:translate-x-4"></span>
        <span @class(['text-xs font-medium', 'text-emerald-700' => $publicada, 'text-amber-700' => !$publicada])>
            {{ \App\Models\Cuadrilla::ESTADOS[$publicada ? 1 : 0] }}
        </span>
    </label>
@else
    <span @class([
        'inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border',
        'bg-emerald-50 text-emerald-700 border-emerald-200' => $publicada,
        'bg-amber-50 text-amber-700 border-amber-200' => !$publicada,
    ])>{{ \App\Models\Cuadrilla::ESTADOS[$publicada ? 1 : 0] }}</span>
@endif
