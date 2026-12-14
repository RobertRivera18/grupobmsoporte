<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalidaEquipo;

class SalidaEquiposController extends Controller
{
    public function index()
    {
        return view('admin.salidas.index');
    }

    public function create()
    {
        return view('admin.salidas.create');
    }

    public function edit(SalidaEquipo $salidaequipo)
    {
        abort_unless($salidaequipo->puedeVer(auth()->user()), 403);

        return view('admin.salidas.edit', compact('salidaequipo'));
    }
}
