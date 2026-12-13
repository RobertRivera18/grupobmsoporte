<div class="flex flex-wrap gap-1">
    @forelse ($cuadrilla->equiposActivos as $equipo)
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-mono bg-slate-100 text-slate-700 border border-slate-200">
            <i class="fas fa-sim-card text-[9px] text-slate-400"></i>{{ $equipo->serie }}
        </span>
    @empty
        <span class="text-xs text-gray-400 italic">N/A</span>
    @endforelse
</div>
