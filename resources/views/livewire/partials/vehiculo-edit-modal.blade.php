{{-- Requiere el trait App\Livewire\Concerns\EditaVehiculo en el componente --}}
<x-dialog-modal wire:model="modalEditarVehiculo">
    <x-slot name="title">
        <i class="fas fa-car text-indigo-600 mr-2"></i> Editar vehículo {{ $placa }}
    </x-slot>

    <x-slot name="content">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <x-label value="Placa" />
                <x-input type="text" class="w-full mt-1 uppercase" wire:model="placa" />
                @error('placa') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <x-label value="Marca" />
                <x-input type="text" class="w-full mt-1" wire:model="marca" />
                @error('marca') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <x-label value="Modelo" />
                <x-input type="text" class="w-full mt-1" wire:model="modelo" />
                @error('modelo') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <x-label value="Color" />
                <x-input type="text" class="w-full mt-1" wire:model="color" />
                @error('color') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="md:col-span-2">
                <x-label value="Fecha de matriculación (vencimiento)" />
                <x-input type="date" class="w-full mt-1" wire:model="fecha_matriculacion" />
                @error('fecha_matriculacion') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                <p class="text-xs text-gray-500 mt-1">
                    Se enviará un aviso por correo 5 días y 1 día antes de esta fecha.
                </p>
            </div>
        </div>
    </x-slot>

    <x-slot name="footer">
        <x-secondary-button wire:click="$set('modalEditarVehiculo', false)">
            Cancelar
        </x-secondary-button>

        <x-button class="ml-3" wire:click="actualizar" wire:loading.attr="disabled" wire:target="actualizar">
            <i class="fas fa-save mr-2"></i> Guardar cambios
        </x-button>
    </x-slot>
</x-dialog-modal>
