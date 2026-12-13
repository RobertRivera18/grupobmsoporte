@if ($cuadrilla->usersActivos->isEmpty())
    <span class="text-xs text-gray-400 italic">Sin integrantes</span>
@else
    <div class="flex flex-wrap gap-1">
        @foreach ($cuadrilla->usersActivos as $user)
            <span class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 text-xs px-2 py-0.5 rounded-full">
                <span class="w-4 h-4 rounded-full bg-gray-300 text-[9px] font-bold text-gray-600 flex items-center justify-center uppercase">{{ mb_substr($user->name, 0, 1) }}</span>
                {{ $user->name }}
            </span>
        @endforeach
    </div>
@endif
