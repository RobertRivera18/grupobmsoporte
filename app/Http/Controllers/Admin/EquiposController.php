<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuadrilla;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Equipos;
use App\Models\TipoEquipo;
use App\Models\User;

class EquiposController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //$equipos = Equipos::latest('id')->paginate();
        return view('admin.equipos.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tipoEquipos = TipoEquipo::all();
        return view('admin.equipos.create', compact('tipoEquipos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge(['mac' => $this->normalizarMac($request->input('mac'))]);

        $data = $request->validate($this->reglas(), $this->mensajes());

        Equipos::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Bien hecho!',
            'text' => 'Equipo creado con éxito',
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3000,
            'showConfirmButton' => false
        ]);
        return redirect()->route('admin.equipos.index');
    }


    /**
     * Display the specified resource.
     */
    public function show(Equipos $equipo)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Equipos $equipo)
    {
        $tipoEquipos = TipoEquipo::all();
        return view('admin.equipos.edit', compact('equipo', 'tipoEquipos'));
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Equipos $equipo)
    {
        $request->merge(['mac' => $this->normalizarMac($request->input('mac'))]);

        $data = $request->validate($this->reglas($equipo), $this->mensajes());

        $equipo->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Bien hecho!',
            'text' => 'Equipo Actualizado con éxito',
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3000,
            'showConfirmButton' => false
        ]);

        return redirect()->route('admin.equipos.index');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Equipos $equipo)
    {
        $equipo->delete();
        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Bien hecho!',
            'text' => 'Equipo Eliminado con éxito',
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3000,
            'showConfirmButton' => false
        ]);
        return redirect()->route('admin.equipos.index');
    }

    public function asignacionEquipos()
    {
        $users = User::all();
        return view('admin.equipos.asignacion', compact('users'));
    }

    public function equipostecnicos()
    {
        $cuadrillas = Cuadrilla::all();
        return view('admin.equipos.tecnicos', compact('cuadrillas'));
    }

    public function historial(Equipos $equipo)
    {
        return view('admin.equipos.historial', compact('equipo'));
    }

    /** Reglas compartidas por crear y editar. Al editar se ignora el propio equipo en los campos únicos. */
    private function reglas(?Equipos $equipo = null): array
    {
        $unico = fn(string $campo) => Rule::unique('equipos', $campo)->ignore($equipo?->id);

        return [
            'nombre' => 'required|string|max:255',
            'marca' => 'required|string|max:255',
            'modelo' => 'required|string|max:255',
            'serie' => ['required', 'string', 'max:255', $unico('serie')],
            'mac' => ['nullable', 'string', 'regex:/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $unico('mac')],
            'user_id' => 'nullable',
            'ciudad' => 'required|integer|in:1,2',
            'datos' => 'required|integer|in:1,2,3',
            'tipo_equipo_id' => 'required|integer|exists:tipo_equipos,id',
        ];
    }

    private function mensajes(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del equipo.',
            'marca.required' => 'Escribe la marca del equipo.',
            'modelo.required' => 'Escribe el modelo del equipo.',
            'serie.required' => 'Escribe la serie o IMEI del equipo.',
            'serie.unique' => 'Ya existe un equipo registrado con esta serie/IMEI.',
            'mac.regex' => 'La MAC debe tener 12 caracteres hexadecimales (ej.: AA:BB:CC:DD:EE:FF).',
            'mac.unique' => 'Ya existe un equipo registrado con esta dirección MAC.',
            'ciudad.required' => 'Selecciona la ciudad.',
            'ciudad.in' => 'Selecciona una ciudad válida.',
            'datos.required' => 'Selecciona para quién es el equipo.',
            'datos.in' => 'Selecciona un destino válido.',
            'tipo_equipo_id.required' => 'Selecciona el tipo de equipo.',
            'tipo_equipo_id.exists' => 'El tipo de equipo seleccionado no existe.',
        ];
    }

    /**
     * Deja la MAC como AA:BB:CC:DD:EE:FF. Vacía → null.
     * Si no tiene 12 hexadecimales se devuelve tal cual para que la validación la rechace.
     */
    private function normalizarMac(?string $mac): ?string
    {
        $mac = trim((string) $mac);
        if ($mac === '') {
            return null;
        }

        $hex = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $mac));

        return strlen($hex) === 12 ? implode(':', str_split($hex, 2)) : strtoupper($mac);
    }
}
