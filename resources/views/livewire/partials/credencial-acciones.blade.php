@php($movil = $movil ?? false)
@php($btn = 'inline-flex items-center gap-1.5 rounded-lg p-2 text-gray-400 transition')
<div @class(['flex items-center gap-0.5', 'justify-end' => !$movil, 'justify-between rounded-xl bg-gray-50 px-1' => $movil])>
    <a href="{{ route('admin.credenciales.acta', $acta) }}" title="Descargar acta para firma"
        class="{{ $btn }} hover:bg-indigo-50 hover:text-indigo-600">
        <i class="fas fa-file-word"></i>@if ($movil)<span class="text-xs">Acta</span>@endif
    </a>

    <button type="button" wire:click="abrirFirma({{ $acta->id }})"
        title="{{ $acta->firmada ? 'Reemplazar comprobante firmado' : 'Subir comprobante firmado' }}"
        class="{{ $btn }} hover:bg-amber-50 hover:text-amber-600">
        <i class="fas fa-file-arrow-up"></i>@if ($movil)<span class="text-xs">{{ $acta->firmada ? 'Reemplazar' : 'Subir firma' }}</span>@endif
    </button>

    @if ($acta->firmada)
        <a href="{{ route('admin.credenciales.firma', $acta) }}" title="Descargar comprobante firmado"
            class="{{ $btn }} hover:bg-emerald-50 hover:text-emerald-600">
            <i class="fas fa-file-signature"></i>@if ($movil)<span class="text-xs">Firmada</span>@endif
        </a>
    @endif

    <button type="button" title="Eliminar acta"
        x-on:click="Swal.fire({
            title: '¿Eliminar esta credencial?',
            html: @js('Acta de <b>' . e($acta->user?->name) . '</b>.<br><small>También se borrarán la foto y el comprobante firmado.</small>'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#e11d48',
            reverseButtons: true,
        }).then((r) => { if (r.isConfirmed) $wire.eliminar({{ $acta->id }}) })"
        class="{{ $btn }} hover:bg-rose-50 hover:text-rose-600">
        <i class="fas fa-trash text-xs"></i>@if ($movil)<span class="text-xs">Eliminar</span>@endif
    </button>
</div>
