<div class="py-4 sm:py-6 max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4 sm:space-y-6"
    wire:loading.class="opacity-75 transition-opacity">

    @if (session()->has('message'))
        <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-xl shadow-sm flex items-center justify-between text-emerald-800 text-sm">
            <div class="flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-600 text-base"></i>
                <span>{{ session('message') }}</span>
            </div>
            <button type="button" wire:click="$set('session.message', null)" class="text-emerald-600 hover:text-emerald-800 font-bold">&times;</button>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-200 pb-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 flex items-center gap-2 sm:gap-3">
                <span class="p-2 bg-indigo-50 text-indigo-600 rounded-lg shadow-sm text-base sm:text-lg">
                    <i class="fas fa-calendar-alt"></i>
                </span>
                <span class="leading-snug">Control de Matrículas</span>
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">Supervisa y audita las fechas de matriculación de la flota.</p>
        </div>

        <div wire:loading
            class="text-xs font-medium text-indigo-600 bg-indigo-50 px-3 py-1.5 rounded-full flex items-center gap-2 self-start sm:self-auto">
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                </path>
            </svg>
            Actualizando...
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
        {{-- Vencidos --}}
        <div class="bg-white rounded-xl shadow-sm border border-l-4 border-red-500 p-4 sm:p-5 flex items-center justify-between">
            <div>
                <p class="text-[10px] sm:text-xs font-semibold text-gray-400 uppercase tracking-wider">Crítico</p>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-0.5 sm:mt-1">{{ $vencidos->count() }}</h3>
                <p class="text-xs sm:text-sm font-medium text-red-600 mt-0.5 flex items-center gap-1">
                    <i class="fas fa-exclamation-circle"></i> Vencidas
                </p>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-red-50 text-red-500 rounded-full flex items-center justify-center text-lg sm:text-xl shadow-inner flex-shrink-0">
                <i class="fas fa-times-circle"></i>
            </div>
        </div>

        {{-- Próximos --}}
        <div class="bg-white rounded-xl shadow-sm border border-l-4 border-amber-500 p-4 sm:p-5 flex items-center justify-between">
            <div>
                <p class="text-[10px] sm:text-xs font-semibold text-gray-400 uppercase tracking-wider">Preventivo</p>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-0.5 sm:mt-1">{{ $proximos->count() }}</h3>
                <p class="text-xs sm:text-sm font-medium text-amber-600 mt-0.5 flex items-center gap-1">
                    <i class="fas fa-clock"></i> Próximos ({{ $diasProximos }}d)
                </p>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center text-lg sm:text-xl shadow-inner flex-shrink-0">
                <i class="fas fa-bell"></i>
            </div>
        </div>

        {{-- Al Día --}}
        <div class="bg-white rounded-xl shadow-sm border border-l-4 border-emerald-500 p-4 sm:p-5 flex items-center justify-between sm:col-span-1">
            <div>
                <p class="text-[10px] sm:text-xs font-semibold text-gray-400 uppercase tracking-wider">Estable</p>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-0.5 sm:mt-1">{{ $alDia->total() }}</h3>
                <p class="text-xs sm:text-sm font-medium text-emerald-600 mt-0.5 flex items-center gap-1">
                    <i class="fas fa-shield-alt"></i> Al día / Seguros
                </p>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center text-lg sm:text-xl shadow-inner flex-shrink-0">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">Buscar vehículo</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="search"
                        class="w-full pl-10 rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 border"
                        placeholder="Placa, marca, modelo...">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">Ventana de alerta</label>
                <select wire:model.live="diasProximos"
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 border bg-white">
                    <option value="15">Próximos 15 días</option>
                    <option value="30">Próximos 30 días</option>
                    <option value="60">Próximos 60 días</option>
                    <option value="90">Próximos 90 días</option>
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-800 text-sm sm:text-base flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 flex-shrink-0"></span>
                Matrículas Vencidas
            </h3>
            <span class="text-xs font-bold bg-red-100 text-red-700 px-2.5 py-1 rounded-full">
                {{ $vencidos->count() }}
            </span>
        </div>
        <div class="overflow-x-auto w-full">
            <table class="w-full divide-y divide-gray-200 text-left text-sm whitespace-nowrap">
                <thead class="bg-gray-50 text-gray-500 uppercase font-semibold text-[11px] tracking-wider">
                    <tr>
                        <th class="px-4 sm:px-6 py-3">Placa</th>
                        <th class="px-4 sm:px-6 py-3">Vehículo</th>
                        <th class="px-4 sm:px-6 py-3">Color</th>
                        <th class="px-4 sm:px-6 py-3">Fecha Vencimiento</th>
                        <th class="px-4 sm:px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white text-gray-700">
                    @forelse($vencidos as $vehiculo)
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="px-4 sm:px-6 py-3.5 font-bold text-gray-900 font-mono">{{ $vehiculo->placa }}</td>
                            <td class="px-4 sm:px-6 py-3.5 font-medium">{{ $vehiculo->marca }} {{ $vehiculo->modelo }}</td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                                    <span class="w-2 h-2 rounded-full border border-gray-300 shadow-sm flex-shrink-0"
                                        style="background-color: {{ strtolower($vehiculo->color) }};"></span>
                                    {{ $vehiculo->color }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-red-100 text-red-800">
                                    {{ optional($vehiculo->fecha_matriculacion)->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 text-right space-x-1">
                                <a href="{{ route('admin.vehiculos.index') }}"
                                    class="inline-flex items-center gap-1 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                    <i class="fas fa-eye text-indigo-500"></i> <span class="hidden sm:inline">Ver</span>
                                </a>
                                @can('update', $vehiculo)
                                    <button type="button" wire:click="editar({{ $vehiculo->id }})"
                                        class="inline-flex items-center gap-1 bg-indigo-50 border border-indigo-300 hover:bg-indigo-100 text-indigo-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                        <i class="fas fa-edit text-indigo-600"></i> <span class="hidden sm:inline">Editar</span>
                                    </button>
                                @endcan
                                <button wire:click="renovarMatricula({{ $vehiculo->id }})"
                                    wire:confirm="¿Estás seguro de renovar la matrícula vencida de este vehículo por 1 año a partir de hoy?"
                                    class="inline-flex items-center gap-1 bg-green-50 border border-green-300 hover:bg-green-100 text-green-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                    <i class="fas fa-check-circle text-green-600"></i>
                                    <span class="hidden sm:inline">Renovar +1 Año</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 sm:px-6 py-10 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="w-10 h-10 rounded-full bg-green-50 text-green-500 flex items-center justify-center text-lg mb-1">
                                        <i class="fas fa-check"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-800">¡Todo en orden!</p>
                                    <p class="text-xs text-gray-500">No hay matrículas vencidas.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-800 text-sm sm:text-base flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 flex-shrink-0"></span>
                Próximos a Matricular
            </h3>
            <span class="text-xs font-bold bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full">
                {{ $proximos->count() }}
            </span>
        </div>
        <div class="overflow-x-auto w-full">
            <table class="w-full divide-y divide-gray-200 text-left text-sm whitespace-nowrap">
                <thead class="bg-gray-50 text-gray-500 uppercase font-semibold text-[11px] tracking-wider">
                    <tr>
                        <th class="px-4 sm:px-6 py-3">Placa</th>
                        <th class="px-4 sm:px-6 py-3">Vehículo</th>
                        <th class="px-4 sm:px-6 py-3">Color</th>
                        <th class="px-4 sm:px-6 py-3">Fecha Límite</th>
                        <th class="px-4 sm:px-6 py-3">Restante</th>
                        <th class="px-4 sm:px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white text-gray-700">
                    @forelse($proximos as $vehiculo)
                        @php
                            $diasRestantes = \Carbon\Carbon::today()->diffInDays($vehiculo->fecha_matriculacion, false);
                        @endphp
                        <tr class="hover:bg-amber-50/30 transition-colors">
                            <td class="px-4 sm:px-6 py-3.5 font-bold text-gray-950 font-mono">{{ $vehiculo->placa }}</td>
                            <td class="px-4 sm:px-6 py-3.5 font-medium">{{ $vehiculo->marca }} {{ $vehiculo->modelo }}</td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                                    <span class="w-2 h-2 rounded-full border border-gray-300 shadow-sm flex-shrink-0"
                                        style="background-color: {{ strtolower($vehiculo->color) }};"></span>
                                    {{ $vehiculo->color }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5">{{ optional($vehiculo->fecha_matriculacion)->format('d/m/Y') }}</td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-amber-100 text-amber-800">
                                    Faltan {{ $diasRestantes }} días
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 text-right space-x-1">
                                <a href="{{ route('admin.vehiculos.index') }}"
                                    class="inline-flex items-center gap-1 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                    <i class="fas fa-eye text-indigo-500"></i> <span class="hidden sm:inline">Ver</span>
                                </a>
                                @can('update', $vehiculo)
                                    <button type="button" wire:click="editar({{ $vehiculo->id }})"
                                        class="inline-flex items-center gap-1 bg-indigo-50 border border-indigo-300 hover:bg-indigo-100 text-indigo-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                        <i class="fas fa-edit text-indigo-600"></i> <span class="hidden sm:inline">Editar</span>
                                    </button>
                                @endcan
                                <button wire:click="renovarMatricula({{ $vehiculo->id }})"
                                    wire:confirm="¿Estás seguro de renovar la matrícula de este vehículo por 1 año más?"
                                    class="inline-flex items-center gap-1 bg-green-50 border border-green-300 hover:bg-green-100 text-green-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                    <i class="fas fa-check-circle text-green-600"></i>
                                    <span class="hidden sm:inline">Renovar +1 Año</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-10 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-lg mb-1">
                                        <i class="fas fa-shield-alt"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-800">Sin alertas pendientes</p>
                                    <p class="text-xs text-gray-500">No hay vehículos próximos en este rango.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-800 text-sm sm:text-base flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                Vehículos Matriculados (Al Día)
            </h3>
            <span class="text-xs font-bold bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full">
                {{ $alDia->total() }}
            </span>
        </div>
        <div class="overflow-x-auto w-full">
            <table class="w-full divide-y divide-gray-200 text-left text-sm whitespace-nowrap">
                <thead class="bg-gray-50 text-gray-500 uppercase font-semibold text-[11px] tracking-wider">
                    <tr>
                        <th class="px-4 sm:px-6 py-3">Placa</th>
                        <th class="px-4 sm:px-6 py-3">Vehículo</th>
                        <th class="px-4 sm:px-6 py-3">Color</th>
                        <th class="px-4 sm:px-6 py-3">Próxima Matrícula</th>
                        <th class="px-4 sm:px-6 py-3">Vigencia</th>
                        <th class="px-4 sm:px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white text-gray-700">
                    @forelse($alDia as $vehiculo)
                        @php
                            $diasVigencia = \Carbon\Carbon::today()->diffInDays($vehiculo->fecha_matriculacion, false);
                        @endphp
                        <tr class="hover:bg-emerald-50/30 transition-colors">
                            <td class="px-4 sm:px-6 py-3.5 font-bold text-gray-900 font-mono">{{ $vehiculo->placa }}</td>
                            <td class="px-4 sm:px-6 py-3.5 font-medium">{{ $vehiculo->marca }} {{ $vehiculo->modelo }}</td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                                    <span class="w-2 h-2 rounded-full border border-gray-300 shadow-sm flex-shrink-0"
                                        style="background-color: {{ strtolower($vehiculo->color) }};"></span>
                                    {{ $vehiculo->color }}
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5">
                                {{ optional($vehiculo->fecha_matriculacion)->format('d/m/Y') }}
                            </td>
                            <td class="px-4 sm:px-6 py-3.5">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-emerald-100 text-emerald-800">
                                    Vigente ({{ $diasVigencia }} días)
                                </span>
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 text-right space-x-1">
                                <a href="{{ route('admin.vehiculos.index') }}"
                                    class="inline-flex items-center gap-1 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                    <i class="fas fa-eye text-indigo-500"></i> <span class="hidden sm:inline">Ver</span>
                                </a>
                                @can('update', $vehiculo)
                                    <button type="button" wire:click="editar({{ $vehiculo->id }})"
                                        class="inline-flex items-center gap-1 bg-indigo-50 border border-indigo-300 hover:bg-indigo-100 text-indigo-700 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                        <i class="fas fa-edit text-indigo-600"></i> <span class="hidden sm:inline">Editar</span>
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-10 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <div class="w-10 h-10 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center text-lg mb-1">
                                        <i class="fas fa-car"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-800">Sin registros</p>
                                    <p class="text-xs text-gray-500">No se encontraron vehículos matriculados al día con ese criterio.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paginación --}}
        @if($alDia->hasPages())
            <div class="px-4 sm:px-6 py-3 border-t border-gray-100 bg-gray-50/50">
                {{ $alDia->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Editar Vehículo (App\Livewire\Concerns\EditaVehiculo) --}}
    @include('livewire.partials.vehiculo-edit-modal')
</div>
