<span @class([
    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold',
    'bg-red-50 text-red-700' => $empresa === 'Claro',
    'bg-sky-50 text-sky-700' => $empresa === 'CNEL',
    'bg-gray-100 text-gray-600' => !in_array($empresa, ['Claro', 'CNEL'], true),
])>
    <i class="fas fa-building text-[10px]"></i> {{ $empresa ?: '—' }}
</span>
