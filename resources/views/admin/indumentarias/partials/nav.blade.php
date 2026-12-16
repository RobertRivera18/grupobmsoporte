{{-- Navegación entre las secciones del módulo de indumentaria. --}}
@php
    $secciones = [
        ['Catálogo', 'admin.indumentarias.index', 'admin.indumentarias.index', 'fa-shirt', null],
        ['Ingresos', 'admin.indumentarias.ingresos.index', 'admin.indumentarias.ingresos.*', 'fa-dolly', null],
        ['Entregas', 'admin.indumentarias.entregas.index', 'admin.indumentarias.entregas.*', 'fa-hand-holding', 'Gestion de Articulos'],
        ['Devoluciones', 'admin.indumentarias.devoluciones.index', 'admin.indumentarias.devoluciones.*', 'fa-rotate-left', 'Gestion de Articulos'],
        ['Traslados', 'admin.indumentarias.traslados.index', 'admin.indumentarias.traslados.*', 'fa-truck-ramp-box', 'Gestion de Articulos'],
        ['Kárdex', 'admin.indumentarias.kardex.index', 'admin.indumentarias.kardex.*', 'fa-clipboard-list', 'Gestion de Articulos'],
    ];
@endphp

<nav class="-mx-1 mb-5 overflow-x-auto" aria-label="Secciones de indumentaria">
    <ul class="flex min-w-max gap-1 border-b border-gray-200 px-1">
        @foreach ($secciones as [$nombre, $ruta, $patron, $icono, $permiso])
            @if (!$permiso || auth()->user()->can($permiso))
                @php $activa = request()->routeIs($patron); @endphp
                <li>
                    <a href="{{ route($ruta) }}" @if ($activa) aria-current="page" @endif
                        @class([
                            '-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium transition',
                            'border-indigo-600 text-indigo-700' => $activa,
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' => !$activa,
                        ])>
                        <i class="fas {{ $icono }} text-xs"></i> {{ $nombre }}
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</nav>
