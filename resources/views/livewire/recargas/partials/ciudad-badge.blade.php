<span @class([
    'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium border',
    'bg-amber-50 text-amber-700 border-amber-200' => $cuadrilla->cua_ciudad == 1,
    'bg-purple-50 text-purple-700 border-purple-200' => $cuadrilla->cua_ciudad == 2,
    'bg-gray-50 text-gray-500 border-gray-200' => !in_array((int) $cuadrilla->cua_ciudad, [1, 2]),
])>
    <i class="fas fa-location-dot text-[9px]"></i>
    {{ $cuadrilla->ciudad_nombre }}
</span>
