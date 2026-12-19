{{--
    Campos compartidos por crear y editar equipos.
    Variables: $tipoEquipos (requerido), $equipo (opcional: null al crear).
    Debe incluirse dentro de un elemento con x-data que exponga `mac`, `macLimpia`, `macValida` y `formatearMac()`.
--}}
@php
    $equipo = $equipo ?? null;
    $valor = fn($campo, $defecto = null) => old($campo, $equipo?->{$campo} ?? $defecto);

    $inputBase = 'w-full rounded-lg shadow-sm text-sm';
    $inputOk = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputError = 'border-red-400 focus:border-red-500 focus:ring-red-500 bg-red-50';
    $clase = fn($campo) => $inputBase . ' ' . ($errors->has($campo) ? $inputError : $inputOk);

    $destinos = [1 => 'Administrativos', 2 => 'Técnicos Claro / IMEI', 3 => 'Equipos técnicos medidores'];
    $ciudades = [1 => 'Guayaquil', 2 => 'Quito'];
@endphp

@if ($errors->any())
    <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
        <i class="fas fa-circle-exclamation mt-0.5"></i>
        <div>
            <p class="font-semibold">Revisa los campos marcados</p>
            <p>Hay {{ $errors->count() }} {{ $errors->count() === 1 ? 'campo' : 'campos' }} por corregir.</p>
        </div>
    </div>
@endif

{{-- Sección 1: Identificación --}}
<section class="bg-white rounded-xl shadow-sm border border-gray-200">
    <header class="px-6 py-4 border-b border-gray-100">
        <h2 class="flex items-center gap-2 font-semibold text-gray-800">
            <i class="fas fa-tag text-indigo-500"></i>
            Identificación
        </h2>
        <p class="text-xs text-gray-500 mt-0.5">Qué equipo es y cómo se clasifica.</p>
    </header>

    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1.5">
                Nombre del equipo <span class="text-red-500">*</span>
            </label>
            <input id="nombre" type="text" name="nombre" value="{{ $valor('nombre') }}" @if (!$equipo) autofocus @endif
                autocomplete="off" placeholder="Ej.: Laptop contabilidad 03" class="{{ $clase('nombre') }}">
            @error('nombre')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="tipo_equipo_id" class="block text-sm font-medium text-gray-700 mb-1.5">
                Tipo de equipo <span class="text-red-500">*</span>
            </label>
            <select id="tipo_equipo_id" name="tipo_equipo_id" class="{{ $clase('tipo_equipo_id') }}">
                <option value="" disabled @selected(!$valor('tipo_equipo_id'))>Selecciona un tipo…</option>
                @foreach ($tipoEquipos as $tipo)
                    <option value="{{ $tipo->id }}" @selected($valor('tipo_equipo_id') == $tipo->id)>
                        {{ ucfirst($tipo->nombre) }}
                    </option>
                @endforeach
            </select>
            @error('tipo_equipo_id')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="datos" class="block text-sm font-medium text-gray-700 mb-1.5">
                Equipo para <span class="text-red-500">*</span>
            </label>
            <select id="datos" name="datos" class="{{ $clase('datos') }}">
                <option value="" disabled @selected(!$valor('datos'))>Selecciona el destino…</option>
                @foreach ($destinos as $id => $destino)
                    <option value="{{ $id }}" @selected($valor('datos') == $id)>{{ $destino }}</option>
                @endforeach
            </select>
            @error('datos')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>

{{-- Sección 2: Datos técnicos --}}
<section class="bg-white rounded-xl shadow-sm border border-gray-200">
    <header class="px-6 py-4 border-b border-gray-100">
        <h2 class="flex items-center gap-2 font-semibold text-gray-800">
            <i class="fas fa-microchip text-indigo-500"></i>
            Datos técnicos
        </h2>
        <p class="text-xs text-gray-500 mt-0.5">Fabricante e identificadores únicos del equipo.</p>
    </header>

    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label for="marca" class="block text-sm font-medium text-gray-700 mb-1.5">
                Marca <span class="text-red-500">*</span>
            </label>
            <input id="marca" type="text" name="marca" value="{{ $valor('marca') }}" autocomplete="off"
                placeholder="Ej.: Lenovo, HP, Samsung" class="{{ $clase('marca') }}">
            @error('marca')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="modelo" class="block text-sm font-medium text-gray-700 mb-1.5">
                Modelo <span class="text-red-500">*</span>
            </label>
            <input id="modelo" type="text" name="modelo" value="{{ $valor('modelo') }}" autocomplete="off"
                placeholder="Ej.: ThinkPad E14 Gen 4" class="{{ $clase('modelo') }}">
            @error('modelo')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="serie" class="block text-sm font-medium text-gray-700 mb-1.5">
                Serie / IMEI <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 pointer-events-none">
                    <i class="fas fa-barcode"></i>
                </span>
                <input id="serie" type="text" name="serie" value="{{ $valor('serie') }}" autocomplete="off"
                    placeholder="Número de serie o IMEI" class="{{ $clase('serie') }} pl-10 font-mono">
            </div>
            @error('serie')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @else
                <p class="mt-1 text-xs text-gray-500">Debe ser único; no puede repetirse con otro equipo.</p>
            @enderror
        </div>

        <div>
            <label for="mac" class="flex items-center justify-between text-sm font-medium text-gray-700 mb-1.5">
                <span>Dirección MAC</span>
                <span class="text-xs font-normal text-gray-400 bg-gray-100 rounded-full px-2 py-0.5">Opcional</span>
            </label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 pointer-events-none">
                    <i class="fas fa-network-wired"></i>
                </span>
                <input id="mac" type="text" name="mac" x-model="mac" @input="formatearMac()"
                    autocomplete="off" spellcheck="false" maxlength="17" placeholder="AA:BB:CC:DD:EE:FF"
                    class="{{ $clase('mac') }} pl-10 pr-10 font-mono uppercase">
                <span class="absolute inset-y-0 right-0 flex items-center pr-3" x-show="mac.length" x-cloak>
                    <i class="fas" :class="macValida ? 'fa-circle-check text-green-500' : 'fa-circle-exclamation text-amber-500'"></i>
                </span>
            </div>
            @error('mac')
                <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
            @else
                <p class="mt-1 text-xs text-gray-500" x-show="!mac.length || macValida">
                    Solo para equipos con red (laptops, PCs, impresoras). Déjala vacía si no aplica.
                </p>
                <p class="mt-1 text-xs text-amber-600" x-show="mac.length && !macValida" x-cloak>
                    Faltan <span x-text="12 - macLimpia.length"></span> caracteres hexadecimales.
                </p>
            @enderror
        </div>
    </div>
</section>

{{-- Sección 3: Ubicación --}}
<section class="bg-white rounded-xl shadow-sm border border-gray-200">
    <header class="px-6 py-4 border-b border-gray-100">
        <h2 class="flex items-center gap-2 font-semibold text-gray-800">
            <i class="fas fa-location-dot text-indigo-500"></i>
            Ubicación
        </h2>
        <p class="text-xs text-gray-500 mt-0.5">Ciudad donde se encuentra el equipo.</p>
    </header>

    <div class="p-6">
        <span class="block text-sm font-medium text-gray-700 mb-2">
            Ciudad <span class="text-red-500">*</span>
        </span>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($ciudades as $id => $ciudad)
                <label
                    class="relative flex items-center gap-3 rounded-lg border p-4 cursor-pointer transition hover:border-indigo-300 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 has-[:checked]:ring-1 has-[:checked]:ring-indigo-500 {{ $errors->has('ciudad') ? 'border-red-400' : 'border-gray-200' }}">
                    <input type="radio" name="ciudad" value="{{ $id }}" class="text-indigo-600 focus:ring-indigo-500"
                        @checked($valor('ciudad', 1) == $id)>
                    <i class="fas fa-city text-gray-400"></i>
                    <span class="text-sm font-medium text-gray-800">{{ $ciudad }}</span>
                </label>
            @endforeach
        </div>
        @error('ciudad')
            <p class="mt-1 text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
        @enderror
    </div>
</section>
