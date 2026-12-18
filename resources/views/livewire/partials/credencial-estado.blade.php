@if ($acta->firmada)
    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
        <i class="fas fa-circle-check text-[10px]"></i> Firmada
    </span>
@else
    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">
        <i class="fas fa-hourglass-half text-[10px]"></i> Pendiente
    </span>
@endif
