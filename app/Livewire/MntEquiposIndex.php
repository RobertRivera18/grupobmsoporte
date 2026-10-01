<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Mantenimientos;
use App\Models\Equipos;
use App\Models\MantenimientoDetalle;
use App\Models\MantenimientoImagen;
use App\Models\ServicioMantenimiento;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Intervention\Image\Drivers\Gd\Driver;


class MntEquiposIndex extends Component
{
    use WithPagination;
    use WithFileUploads;

    public $search = '';
    public $tipoFiltro = '';
    public $imagenes_nuevas = [];
    public $mantenimiento_id;
    public $equipo_id;
    public $tipo_mantenimiento = 'preventivo';
    public $prioridad = 'media';
    public $observaciones;
    public $servicios_seleccionados = [];
    public $modalOpen = false;
    public $isEdit = false;

    protected function rules()
    {
        return [
            'equipo_id' => 'required|exists:equipos,id',
            'tipo_mantenimiento' => 'required|in:preventivo,correctivo',
            'prioridad' => 'required|in:baja,media,alta,critica',
            'observaciones' => 'nullable|string|max:1000',
            'servicios_seleccionados' => 'required|array|min:1',
            'servicios_seleccionados.*' => 'exists:servicios_mantenimiento,id',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetForm();
        $this->modalOpen = true;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
    }


    #[On('equipoSelected')]
    public function updateEquipoId($id)
    {
        $this->equipo_id = $id;
    }

    public function resetForm()
    {
        $this->reset([
            'mantenimiento_id',
            'equipo_id',
            'tipo_mantenimiento',
            'prioridad',
            'observaciones',
            'servicios_seleccionados',
            'isEdit'
        ]);
        $this->resetValidation();
        $this->dispatch('resetEquipoSelector');
    }

    public function edit($id)
    {
        $mantenimiento = Mantenimientos::with('detalles')->findOrFail($id);

        $this->mantenimiento_id = $mantenimiento->id;
        $this->equipo_id = $mantenimiento->equipo_id;
        $this->tipo_mantenimiento = $mantenimiento->tipo_mantenimiento;
        $this->prioridad = $mantenimiento->prioridad;
        $this->observaciones = $mantenimiento->observaciones;
        $this->servicios_seleccionados = $mantenimiento->detalles->pluck('servicio_mantenimiento_id')->toArray();
        $this->isEdit = true;
        $this->modalOpen = true;
        $this->dispatch('setEquipoId', $mantenimiento->equipo_id);
    }

    public function create()
    {
        $this->openModal();
    }

    public function store()
    {
        $this->validate();

        $mantenimiento = Mantenimientos::create([
            'equipo_id' => $this->equipo_id,
            'tipo_mantenimiento' => $this->tipo_mantenimiento,
            'prioridad' => $this->prioridad,
            'observaciones' => $this->observaciones,
        ]);


        foreach ($this->servicios_seleccionados as $servicioId) {
            $mantenimiento->detalles()->create([
                'servicio_mantenimiento_id' => $servicioId,
                'completado' => true,
            ]);
        }
        $this->guardarImagenes($mantenimiento->id);

        session()->flash('message', 'Mantenimiento registrado con éxito.');
        $this->closeModal();
    }



    public function update()
    {
        $this->validate();

        if ($this->mantenimiento_id) {
            $mantenimiento = Mantenimientos::findOrFail($this->mantenimiento_id);

            $mantenimiento->update([
                'equipo_id' => $this->equipo_id,
                'tipo_mantenimiento' => $this->tipo_mantenimiento,
                'prioridad' => $this->prioridad,
                'observaciones' => $this->observaciones,
            ]);

            $mantenimiento->detalles()->delete();
            foreach ($this->servicios_seleccionados as $servicioId) {
                $mantenimiento->detalles()->create([
                    'servicio_mantenimiento_id' => $servicioId,
                    'completado' => true,
                ]);
            }
            $this->guardarImagenes($mantenimiento->id);

            session()->flash('message', 'Mantenimiento actualizado.');
            $this->closeModal();
        }
    }

    private function guardarImagenes($mantenimientoId)
    {
        if (!empty($this->imagenes_nuevas)) {
            $manager = new ImageManager(new Driver());
            foreach ($this->imagenes_nuevas as $imagen) {
                $img = $manager->read($imagen->getRealPath());
                $img->scaleDown(width: 1200, height: 1200);
                $img = $img->toJpeg(70);
                $ruta = 'mantenimientos/' . uniqid() . '.jpg';
                Storage::disk('public')->put($ruta, (string) $img);
                MantenimientoImagen::create([
                    'mantenimiento_id' => $mantenimientoId,
                    'ruta'             => $ruta,
                ]);
            }
        }
    }

    public function removeTempImage($index)
    {
        array_splice($this->imagenes_nuevas, $index, 1);
    }

    public function deleteImagenBD($imagenId)
    {
        $img = MantenimientoImagen::find($imagenId);
        if ($img) {
            Storage::disk('public')->delete($img->ruta);
            $img->delete();
        }
    }

    public function delete($id)
    {
        $mantenimiento = Mantenimientos::findOrFail($id);
        foreach ($mantenimiento->imagenes as $imagen) {
            if ($imagen->ruta && Storage::disk('public')->exists($imagen->ruta)) {
                Storage::disk('public')->delete($imagen->ruta);
            }
        }
        $mantenimiento->delete();
        session()->flash('message', 'Mantenimiento y sus imágenes asociadas eliminados.');
    }

    public function render()
    {
        $mantenimientos = Mantenimientos::with(['equipo', 'detalles.servicio'])
            ->whereHas('equipo', function ($q) {
                $q->where('datos', 1);
            })
            ->when($this->search, function ($query) {
                $query->whereHas('equipo', function ($q) {
                    $q->where('datos', 1)
                        ->where(function ($subQ) {
                            $subQ->where('nombre', 'like', '%' . $this->search . '%')
                                ->orWhere('serie', 'like', '%' . $this->search . '%');
                        });
                })->orWhere('observaciones', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(10);

        $equipos = Equipos::where('datos', 1)->orderBy('nombre')->get();
        $servicios = ServicioMantenimiento::where('area', 'sistemas')->get();
        return view('livewire.mnt-equipos-index', compact('mantenimientos', 'equipos', 'servicios'));
    }
}
