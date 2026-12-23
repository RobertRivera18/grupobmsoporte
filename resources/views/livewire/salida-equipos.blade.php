<div class="max-w-3xl mx-auto space-y-5">

    {{-- Encabezado --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Nueva solicitud de salida</h1>
        <p class="text-sm text-gray-500">Elige uno de tus equipos asignados, indica las fechas y el motivo. Un administrador la revisará.</p>
    </div>

    @if ($this->equipos->isEmpty())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-12 text-center">
            <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3"><i class="fas fa-box-open"></i></div>
            <p class="text-sm font-semibold text-gray-900">No tienes equipos asignados</p>
            <p class="text-xs text-gray-500 mt-1">Solo puedes solicitar la salida de equipos que estén a tu nombre.</p>
            <a href="{{ route('admin.salidas.index') }}" class="mt-3 inline-block text-sm text-indigo-600 hover:underline">Ver mis solicitudes</a>
        </div>
    @else
        <form wire:submit="solicitarSalida" class="bg-white rounded-xl border border-gray-100 shadow-sm divide-y divide-gray-100">

            {{-- Solicitante --}}
            <div class="px-5 py-4 flex items-center gap-3">
                <span class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold uppercase shrink-0">
                    {{ collect(preg_split('/\s+/', trim(auth()->user()->name)))->take(2)->map(fn($p) => mb_substr($p, 0, 1))->implode('') }}
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Solicitante</p>
                    <p class="text-sm font-medium text-gray-900 truncate">{{ auth()->user()->name }}</p>
                </div>
            </div>

            {{-- Paso 1: equipo --}}
            <fieldset class="px-5 py-5">
                <legend class="flex items-center gap-2 text-sm font-semibold text-gray-900 mb-3">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] flex items-center justify-center">1</span>
                    Equipo
                </legend>

                <div class="grid sm:grid-cols-2 gap-3" role="radiogroup">
                    @foreach ($this->equipos as $equipo)
                        @php
                            $ocupado = (bool) $equipo->en_curso;
                            $seleccionado = $equipo_id === $equipo->id;
                        @endphp
                        <label wire:key="eq-{{ $equipo->id }}"
                            @class([
                                'relative flex items-start gap-3 p-3.5 rounded-xl border transition',
                                'border-indigo-500 ring-1 ring-indigo-500 bg-indigo-50/50' => $seleccionado,
                                'border-gray-200 hover:border-gray-300 cursor-pointer' => !$seleccionado && !$ocupado,
                                'border-gray-100 bg-gray-50 opacity-60 cursor-not-allowed' => $ocupado,
                            ])>
                            <input type="radio" wire:model.live="equipo_id" value="{{ $equipo->id }}" @disabled($ocupado) class="sr-only">
                            <span @class([
                                'w-9 h-9 rounded-lg flex items-center justify-center shrink-0',
                                'bg-indigo-600 text-white' => $seleccionado,
                                'bg-slate-100 text-slate-500' => !$seleccionado,
                            ])><i class="fas fa-laptop text-sm"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-gray-900 truncate">{{ $equipo->nombre }}</span>
                                <span class="block text-xs text-gray-500 truncate">{{ collect([$equipo->marca, $equipo->modelo])->filter()->join(' · ') ?: '—' }}</span>
                                <span class="block text-[11px] font-mono text-gray-500">{{ $equipo->serie ?: 'Sin serie' }}</span>
                            </span>
                            @if ($ocupado)
                                <span class="absolute top-2 right-2 text-[10px] font-medium px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">En curso</span>
                            @elseif ($seleccionado)
                                <i class="fas fa-circle-check text-indigo-600 absolute top-2.5 right-2.5"></i>
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('equipo_id')
                    <p class="mt-2 text-xs text-red-600"><i class="fas fa-circle-exclamation"></i> {{ $message }}</p>
                @enderror
            </fieldset>

            {{-- Paso 2: fechas --}}
            <fieldset class="px-5 py-5">
                <legend class="flex items-center gap-2 text-sm font-semibold text-gray-900 mb-3">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] flex items-center justify-center">2</span>
                    Fechas
                </legend>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="fecha_salida" class="block text-xs font-medium text-gray-600 mb-1">Fecha de salida</label>
                        <input id="fecha_salida" type="date" wire:model.blur="fecha_salida_solicitada" min="{{ today()->toDateString() }}"
                            @class([
                                'w-full text-sm rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500',
                                'border-red-300' => $errors->has('fecha_salida_solicitada'),
                                'border-gray-200' => !$errors->has('fecha_salida_solicitada'),
                            ])>
                        @error('fecha_salida_solicitada')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="fecha_retorno" class="block text-xs font-medium text-gray-600 mb-1">Retorno estimado</label>
                        <input id="fecha_retorno" type="date" wire:model.blur="fecha_retorno_estimada"
                            min="{{ $fecha_salida_solicitada ?: today()->toDateString() }}" @disabled($indefinido)
                            @class([
                                'disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed',
                                'w-full text-sm rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500',
                                'border-red-300' => $errors->has('fecha_retorno_estimada'),
                                'border-gray-200' => !$errors->has('fecha_retorno_estimada'),
                            ])>
                        @error('fecha_retorno_estimada')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <label class="mt-3 flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" wire:model.live="indefinido" class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">Por tiempo indefinido</span>
                        <span class="block text-xs text-gray-500">Permiso permanente para sacar el equipo, sin fecha de retorno.</span>
                    </span>
                </label>
                @if ($fecha_salida_solicitada && $fecha_retorno_estimada && !$errors->hasAny(['fecha_salida_solicitada', 'fecha_retorno_estimada']))
                    @php
                        $dias = \Illuminate\Support\Carbon::parse($fecha_salida_solicitada)->diffInDays(\Illuminate\Support\Carbon::parse($fecha_retorno_estimada)) + 1;
                    @endphp
                    <p class="mt-2 text-xs text-gray-500"><i class="far fa-calendar text-gray-400"></i> El equipo estará fuera <b class="text-gray-700">{{ (int) $dias }} día(s)</b>.</p>
                @endif
            </fieldset>

            {{-- Paso 3: motivo --}}
            <fieldset class="px-5 py-5" x-data="{ largo: @js(mb_strlen($motivo)) }">
                <legend class="flex items-center gap-2 text-sm font-semibold text-gray-900 mb-3">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] flex items-center justify-center">3</span>
                    Motivo
                </legend>
                <textarea wire:model="motivo" rows="4" maxlength="{{ $motivoMax }}" x-on:input="largo = $event.target.value.length"
                    placeholder="Ej.: Trabajo en campo en la obra X durante la semana…"
                    @class([
                        'w-full text-sm rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500',
                        'border-red-300' => $errors->has('motivo'),
                        'border-gray-200' => !$errors->has('motivo'),
                    ])></textarea>
                <div class="mt-1 flex justify-between gap-2 text-xs">
                    <span class="text-red-600">@error('motivo'){{ $message }}@enderror</span>
                    <span class="text-gray-400 tabular-nums shrink-0" x-text="largo + ' / {{ $motivoMax }}'"></span>
                </div>
            </fieldset>

            {{-- Acciones --}}
            <div class="px-5 py-4 bg-gray-50/60 rounded-b-xl flex items-center justify-end gap-2">
                <a href="{{ route('admin.salidas.index') }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cancelar</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="solicitarSalida"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm disabled:opacity-50">
                    <i class="fas fa-paper-plane" wire:loading.remove wire:target="solicitarSalida"></i>
                    <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="solicitarSalida"></i>
                    Enviar solicitud
                </button>
            </div>
        </form>
    @endif
</div>
