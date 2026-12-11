<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AreaRequest;
use App\Models\Area;
use App\Models\Indicador;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AreaController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', Area::class);

        return view('admin.areas.index');
    }

    public function create()
    {
        Gate::authorize('create', Area::class);

        return view('admin.areas.create', [
            'area' => new Area(),
            'responsables' => $this->responsables(),
        ]);
    }

    public function store(AreaRequest $request)
    {
        $area = Area::create($request->validated());

        return $this->redirectConToast("Área «{$area->nombre}» creada con éxito");
    }

    public function show(Area $area)
    {
        Gate::authorize('view', $area);

        $area->load('responsable:id,name,email')->loadCount('indicadores');

        return view('admin.areas.show', compact('area'));
    }

    public function edit(Area $area)
    {
        Gate::authorize('update', $area);

        return view('admin.areas.edit', [
            'area' => $area->loadCount('indicadores'),
            'responsables' => $this->responsables($area->responsable_id),
        ]);
    }

    public function update(AreaRequest $request, Area $area)
    {
        $area->update($request->validated());

        return $this->redirectConToast("Área «{$area->nombre}» actualizada con éxito");
    }

    public function showIndicador(Area $area, Indicador $indicador)
    {
        // El indicador debe pertenecer al área de la URL (scopeBindings no sirve: pluraliza "indicadors").
        abort_unless((int) $indicador->area_id === (int) $area->id, 404);
        Gate::authorize('view', $area);

        $indicador->setRelation('area', $area)->load(['anios', 'frecuencia']);

        return view('admin.indicadores.show', compact('indicador'));
    }

    /** Usuarios activos; incluye al responsable actual aunque esté inactivo. */
    private function responsables(?int $actualId = null)
    {
        return User::query()
            ->where(fn ($q) => $q->where('estado', 1)->when($actualId, fn ($q) => $q->orWhere('id', $actualId)))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function redirectConToast(string $mensaje)
    {
        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Bien hecho!',
            'text' => $mensaje,
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3000,
            'showConfirmButton' => false,
        ]);

        return redirect()->route('admin.areas.index');
    }
}
