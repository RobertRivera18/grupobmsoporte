{{-- Checkbox de cabecera tri-estado. Variable: $estado ('all'|'some'|'none').
     El wire:key cambia con el estado para que Alpine reinicialice "indeterminate". --}}
<input type="checkbox" wire:key="check-header-{{ $estado }}" wire:click="toggleVisibles"
    wire:loading.attr="disabled" wire:target="toggleVisibles"
    aria-label="Seleccionar todas las cuadrillas visibles"
    title="{{ $estado === 'all' ? 'Desmarcar visibles' : 'Marcar visibles' }}"
    @checked($estado === 'all')
    x-data x-init="$el.indeterminate = {{ $estado === 'some' ? 'true' : 'false' }}"
    class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
