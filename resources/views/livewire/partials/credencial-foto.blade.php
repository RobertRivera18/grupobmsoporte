@if ($acta->imagen_path)
    <a href="{{ asset('storage/' . $acta->imagen_path) }}" target="_blank" rel="noopener" title="Ver foto adjunta"
        class="block h-10 w-10 shrink-0 overflow-hidden rounded-full ring-2 ring-white shadow-sm transition hover:ring-indigo-200">
        <img src="{{ asset('storage/' . $acta->imagen_path) }}" alt="Foto de {{ $acta->user?->name }}" loading="lazy" class="h-full w-full object-cover">
    </a>
@else
    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-sm font-semibold uppercase text-gray-500" title="Sin foto adjunta">
        {{ mb_substr($acta->user?->name ?? '?', 0, 1) }}
    </span>
@endif
