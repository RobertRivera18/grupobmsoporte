<?php

use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CredencialesController;
use App\Http\Controllers\Admin\CuadrillaController;
use App\Http\Controllers\Admin\DesvinculacionController;
use App\Http\Controllers\Admin\DevolucionIndumentariaController;
use App\Http\Controllers\Admin\EntregaIndumentariaController;
use App\Http\Controllers\Admin\EquiposController;
use App\Http\Controllers\Admin\GestionInventarioController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\IncidenteController;
use App\Http\Controllers\Admin\IndumentariaController;
use App\Http\Controllers\Admin\IngresoIndumentariaController;
use App\Http\Controllers\Admin\KardexIndumentariaController;
use App\Http\Controllers\Admin\TipoEquipoController;
use App\Http\Controllers\Admin\SalidaEquiposController;
use App\Http\Controllers\Admin\TrasladosController;
use App\Http\Controllers\TipoContratoController;
use App\Http\Controllers\Admin\VehiculoController;
use App\Http\Controllers\Admin\MantenimientosVehiculosController;
use App\Http\Controllers\Admin\RevisionesVehiculares;
use App\Livewire\ExecutiveDashboard;
use App\Livewire\DesvinculacionBodega;
use App\Http\Controllers\Admin\MantenimientosEquiposController;
use App\Livewire\MntEquiposShow;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return view('admin.dashboard');
})->middleware(['can:Acceso al Dashboard'])
    ->name('admin.dashboard');

Route::resource('/categories', CategoryController::class)
    ->middleware(['can:Gestion de Categorias'])
    ->except('show')
    ->names('admin.categories');

Route::resource('/posts', PostController::class)
    ->middleware(['can:Gestion de Articulos'])
    ->names('admin.posts');

Route::resource('/roles', RoleController::class)
    ->middleware(['can:Gestion de roles'])
    ->names('admin.roles');

Route::resource('/permissions', PermissionController::class)
    ->middleware(['can:Gestion de permisos'])
    ->names('admin.permissions');

Route::resource('/users', UserController::class)
    ->middleware(['can:Gestion de Usuarios'])
    ->names('admin.users');

Route::get('/equipos/asignacion', [EquiposController::class, 'asignacionEquipos'])
    ->middleware(['can:Gestion de Equipos-Usuarios'])
    ->name('admin.asignacion');

Route::get('/equipos/historialEquipo/{equipo}', [EquiposController::class, 'historial'])
    ->name('admin.historial');

Route::resource('/equipos', EquiposController::class)
    ->middleware(['can:Gestion de equipos'])
    ->names('admin.equipos');

    Route::resource('/cuadrillas', CuadrillaController::class)
    ->only(['index', 'create', 'edit', 'destroy'])
    ->middleware(['can:Gestion de cuadrillas'])
    ->names('admin.cuadrillas');

Route::get('/equipostecnicos', [EquiposController::class, 'equipostecnicos'])
    ->middleware(['can:Gestion de Equipos-Cuadrillas'])
    ->name('admin.tecnicos');

Route::get('/credenciales', [CredencialesController::class, 'index'])
    ->middleware(['can:Gestion de Credenciales'])
    ->name('admin.credenciales.index');

Route::get('/credenciales/{acta}/acta', [CredencialesController::class, 'acta'])
    ->middleware(['can:Gestion de Credenciales'])
    ->name('admin.credenciales.acta');

Route::get('/credenciales/{acta}/firma', [CredencialesController::class, 'firma'])
    ->middleware(['can:Gestion de Credenciales'])
    ->name('admin.credenciales.firma');


Route::resource('/tickets', TicketController::class)
    ->middleware(['can:Gestion de Tickets'])
    ->names('admin.tickets');


Route::patch('/admin/tickets/{ticket}/edit/estado', [TicketController::class, 'cambiarEstado'])
    ->middleware(['can:Gestion de Tickets'])
    ->name('admin.tickets.estado');

Route::resource('/tipoequipos', TipoEquipoController::class)
    ->middleware(['can:Gestion de Tipos de Equipos'])
    ->names('admin.tipoequipos');

Route::resource('/reportes', ReportController::class)
    ->only(['index', 'create', 'edit', 'update'])
    ->names('admin.reportes')
    ->middleware(['can:Gestion de Reportes']);

Route::resource('/tipocontratos', TipoContratoController::class)
    ->middleware(['can:Gestion de Tipos de Contratos'])
    ->names('admin.tipocontratos');



Route::get(
    '/areas/{area}/indicadores/{indicador}',
    [AreaController::class, 'showIndicador']
)->name('admin.areas.indicadores.show')
->middleware(['can:Indicadores']);

Route::resource('/areas', AreaController::class)
    ->names('admin.areas')
    ->middleware(['can:Indicadores']);
Route::resource('/incidentes', IncidenteController::class)
->middleware(['can:Incidentes'])
    ->names('admin.incidentes');



Route::get('/indumentarias/exportar', [IndumentariaController::class, 'exportar'])
    ->middleware(['can:Gestion EPP'])
    ->name('admin.indumentarias.exportar');

// La eliminación se realiza desde el componente Livewire Admin\IndumentariaIndex.
Route::resource('/indumentarias', IndumentariaController::class)
    ->except(['show', 'destroy'])
    ->middleware(['can:Gestion EPP'])
    ->names('admin.indumentarias');


//Ruta para ingresos 
Route::prefix('indumentarias')
    ->middleware('can:Ingresos')
    ->group(function () {

        Route::get('/ingresos', [IngresoIndumentariaController::class, 'index'])
            ->name('admin.indumentarias.ingresos.index');

        Route::post('/ingresos', [IngresoIndumentariaController::class, 'store'])
            ->name('admin.indumentarias.ingresos.store');
    });



//Ruta para Entregas 
Route::prefix('indumentarias')->group(function () {
    Route::get('/entregas', [EntregaIndumentariaController::class, 'index'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.entregas.index');

    Route::post('/entregas', [EntregaIndumentariaController::class, 'store'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.entregas.store');

    Route::get('/entregas/{entrega}/acta', [EntregaIndumentariaController::class, 'acta'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.entregas.acta');
});


Route::prefix('indumentarias')->group(function () {
    Route::get('/devoluciones', [DevolucionIndumentariaController::class, 'index'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.devoluciones.index');

    Route::post('/devoluciones', [DevolucionIndumentariaController::class, 'store'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.devoluciones.store');

    Route::get('/devoluciones/{devolucion}/acta', [DevolucionIndumentariaController::class, 'acta'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.devoluciones.acta');

    Route::get('/devoluciones/pendientes/{user}', [DevolucionIndumentariaController::class, 'pendientes'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.devoluciones.pendientes');
});


//Ruta para traslados 
Route::prefix('indumentarias')
    ->middleware('can:Traslados')
    ->group(function () {

        Route::get('/traslados', [TrasladosController::class, 'index'])
            ->name('admin.indumentarias.traslados.index');

        Route::post('/traslados', [TrasladosController::class, 'store'])
            ->name('admin.indumentarias.traslados.store');
    });


// Ruta para Kárdex
Route::prefix('indumentarias')->group(function () {
    Route::get('/kardex', [KardexIndumentariaController::class, 'index'])
        ->middleware(['can:Gestion EPP'])
        ->name('admin.indumentarias.kardex.index');
});

// Auditorías internas
Route::middleware(['can:Auditorias'])->group(function () {
    Route::get('/auditorias/{auditoria}/procesos/{proceso}', [AuditoriaController::class, 'detalle'])
        ->name('admin.auditorias.procesos.detalle');

    Route::get('/auditorias/{auditoria}/procesos/{proceso}/informe', [AuditoriaController::class, 'informe'])
        ->name('admin.auditorias.procesos.informe');

    Route::patch('/auditorias/{auditoria}/estado', [AuditoriaController::class, 'cambiarEstado'])
        ->name('admin.auditorias.cambiarEstado');

    // La eliminación se hace desde el componente Livewire del listado.
    Route::resource('/auditorias', AuditoriaController::class)
        ->except(['destroy'])
        ->names('admin.auditorias');
});

Route::get('calendar', [CalendarController::class, 'index'])
    ->middleware(['can:Auditorias'])
    ->name('admin.calendar.index');
    

//Ruta para solicitud permiso equipo
Route::get('/salidaequipos/{salidaequipo}/acta', [SalidaEquiposController::class, 'acta'])
    ->name('admin.salidas.acta');
Route::resource('/salidaequipos', SalidaEquiposController::class)
    ->names('admin.salidas');

//Ruta Gestion de Vehiculos
Route::get('/vehiculos/{vehiculo}/inspeccionar', [VehiculoController::class, 'inspeccionar'])
    ->name('admin.vehiculos.inspeccionar')->middleware(['can:Gestion Vehiculos']);
Route::resource('/vehiculos', VehiculoController::class)
    ->names('admin.vehiculos')->middleware(['can:Gestion Vehiculos']);;
Route::resource('mantenimientos', MantenimientosVehiculosController::class)
    ->names('admin.mantenimientos')->middleware(['can:Gestion Vehiculos']);;
Route::resource('revisiones', RevisionesVehiculares::class)
    ->parameters([
        'revisiones' => 'vehiculoinspeccion'
    ])
    ->names('admin.revisiones')->middleware(['can:Gestion Vehiculos']);
    
Route::post('revisiones/{vehiculoinspeccion}/export-word', [RevisionesVehiculares::class, 'exportWord'])
    ->name('admin.revisiones.exportWord');
    
Route::get('revisiones/{vehiculoinspeccion}/export-word', [RevisionesVehiculares::class, 'exportWord'])
    ->name('admin.revisiones.exportWord.get');
Route::resource('tecnicos', GestionInventarioController::class)->names('admin.tecnicos')->middleware(['can:Inventarios Tecnicos']);

Route::get('matriculas', [VehiculoController::class, 'matriculas'])
    ->name('admin.matriculas')
    ->middleware(['can:Gestion Vehiculos']);



Route::resource('desvinculacion', DesvinculacionController::class)
    ->only(['index', 'create', 'show', 'edit'])
    ->names('admin.desvinculacion');
    
Route::get('desvinculacion/{desvinculacion}/acta-liberacion', [DesvinculacionController::class, 'generarActaLiberacion'])
    ->name('admin.desvinculacion.acta-liberacion')
    ->middleware(['can:Gestion Desvinculacion']);



Route::get('/desvinculaciones/{solicitud}/bodega', DesvinculacionBodega::class)
    ->name('admin.desvinculacion.bodega')
    ->middleware(['can:Gestion Desvinculacion']);

Route::resource('desvinculacion', DesvinculacionController::class)
    ->names('admin.desvinculacion')
    ->middleware(['can:Gestion Desvinculacion']);

Route::get('/dashboard/ejecutivo', ExecutiveDashboard::class)
    ->middleware(['can:Acceso Dashboard Ejecutivo'])
    ->name('admin.dashboard.ejecutivo');

/*
|--------------------------------------------------------------------------
| Módulo de Mantenimientos de Equipos a Usuarios
|--------------------------------------------------------------------------
*/
Route::resource('/mantenimientoEquipos', MantenimientosEquiposController::class)
    ->names('admin.mantenimientoEquipos');
// Route::get('/mantenimientos/{id}', MntEquiposShow::class)->name('mantenimientos.show');