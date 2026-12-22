<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CalendarioAuditoriasService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request, CalendarioAuditoriasService $calendario): View
    {
        $eventos = $calendario->eventos($request->user());

        return view('admin.calendar.index', [
            'eventos'   => $eventos,
            'estados'   => $calendario->estados(),
            'auditores' => $eventos->pluck('extendedProps.auditor', 'extendedProps.auditorId')->sort(),
        ]);
    }
}
