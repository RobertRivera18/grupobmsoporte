<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MantenimientosEquiposController extends Controller
{
    public function index(){
        return view('admin.equipos.mantenimiento.index');
    }

    public function create(){
        return view('admin.equipos.mantenimiento.create');
    }
}
