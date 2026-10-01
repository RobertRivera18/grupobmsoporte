<div class="relative">
    <label class="block text-sm font-medium text-slate-700 mb-1">Equipo</label>

    @if($selectedEquipoId)
        <div class="flex items-center justify-between p-2.5 border border-slate-300 rounded-lg bg-slate-50 text-sm">
            <span class="font-medium text-slate-800">{{ $selectedEquipoNombre }}</span>
            <button type="button" wire:click="resetSelection" class="text-xs text-rose-600 hover:text-rose-800 font-semibold px-2 py-1 bg-rose-50 hover:bg-rose-100 rounded">
                Cambiar
            </button>
        </div>
    @else
        <div class="relative">
            <input 
                type="text" 
                wire:model.live.debounce.300ms="search" 
                wire:focus="$set('isOpen', true)"
                placeholder="Buscar por nombre, marca o N° serie..." 
                class="w-full text-sm border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500"
            >

            @if($isOpen)
                <!-- Overlay invisible para cerrar el menú al hacer clic afuera -->
                <div class="fixed inset-0 z-10" wire:click="$set('isOpen', false)"></div>

                <!-- Lista de resultados -->
                <div class="absolute z-20 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    @forelse($equipos as $eq)
                        <button 
                            type="button" 
                            wire:click="selectEquipo({{ $eq->id }})" 
                            class="w-full text-left px-4 py-2 text-sm hover:bg-indigo-50 flex flex-col border-b border-slate-100 last:border-0 transition-colors"
                        >
                            <span class="font-medium text-slate-900">{{ $eq->nombre }} <span class="text-xs text-slate-500">({{ $eq->marca ?? 'Sin Marca' }})</span></span>
                            <span class="text-xs text-indigo-600 font-mono">Serie: {{ $eq->serie ?? 'N/A' }}</span>
                        </button>
                    @empty
                        <div class="px-4 py-3 text-xs text-slate-400 text-center">
                            {{ strlen($search) < 1 ? 'Escribe al menos 1 carácter para buscar...' : 'No se encontraron equipos.' }}
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    @endif
</div>