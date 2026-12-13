<span @class([
    'inline-flex items-center gap-1 font-medium px-2 py-0.5 rounded-md text-xs',
    'bg-red-50 text-red-700' => $cuadrilla->cua_empresa == 1,
    'bg-blue-50 text-blue-700' => $cuadrilla->cua_empresa == 2,
    'bg-gray-50 text-gray-500' => !in_array((int) $cuadrilla->cua_empresa, [1, 2]),
])>{{ $cuadrilla->empresa_nombre }}</span>
