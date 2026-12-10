<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehiculo;
use Illuminate\Http\Request;

class VehiculoController extends Controller
{
    public function index()
    {
        return view('admin.vehiculos.index');
    }

    public function show($id)
    {
        $vehiculo = Vehiculo::with(['movimientos' => function ($query) {
            $query->latest();
        }])->findOrFail($id);

        return view('admin.vehiculos.show', compact('vehiculo'));
    }
    public function inspeccionar(Vehiculo $vehiculo)
    {
        return view('admin.vehiculos.inspeccionar', compact('vehiculo'));
    }

        public function matriculas()
    {
        $vencidos = Vehiculo::matriculaVencida()->get();
        $proximos = Vehiculo::proximosAMatricular(30)->get();
        return view('admin.vehiculos.matriculas', compact('vencidos', 'proximos'));
    }
}
