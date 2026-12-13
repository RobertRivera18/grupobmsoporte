@php $miembros = $cuadrilla->usersActivos; @endphp
@if ($miembros->isEmpty())
    <span class="inline-flex items-center gap-1 text-xs text-gray-400 italic"><i class="fas fa-user-slash text-[10px]"></i> Sin integrantes</span>
@else
    <div class="flex items-center gap-2" title="{{ $miembros->pluck('name')->implode(', ') }}">
        <div class="flex -space-x-2">
            @foreach ($miembros->take(3) as $m)
                <span class="w-7 h-7 rounded-full bg-red-100 text-red-700 ring-2 ring-white flex items-center justify-center text-[10px] font-bold uppercase">
                    {{ $iniciales($m->name) }}
                </span>
            @endforeach
            @if ($miembros->count() > 3)
                <span class="w-7 h-7 rounded-full bg-gray-100 text-gray-600 ring-2 ring-white flex items-center justify-center text-[10px] font-semibold">
                    +{{ $miembros->count() - 3 }}
                </span>
            @endif
        </div>
        <span class="text-xs text-gray-600 truncate max-w-[14rem]">
            {{ $miembros->take(2)->pluck('name')->implode(', ') }}{{ $miembros->count() > 2 ? '…' : '' }}
        </span>
    </div>
@endif
