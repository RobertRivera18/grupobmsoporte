<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditoriaRequest;
use App\Models\Auditoria;
use App\Models\AuditoriaProceso;
use App\Services\InformeAuditoriaService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditoriaController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Auditoria::class);

        return view('admin.auditorias.index');
    }

    public function create(): View
    {
        $this->authorize('create', Auditoria::class);

        return view('admin.auditorias.create', ['auditoria' => new Auditoria(['anio' => now()->year])]);
    }

    public function store(AuditoriaRequest $request): RedirectResponse
    {
        $auditoria = Auditoria::create($request->validated() + ['estado' => 'planificada']);

        return redirect()->route('admin.auditorias.show', $auditoria)
            ->with('swal', $this->toast('Auditoría creada. Ahora agrega los procesos a auditar.'));
    }

    public function show(Auditoria $auditoria): View
    {
        $this->authorize('view', $auditoria);

        return view('admin.auditorias.show', compact('auditoria'));
    }

    public function edit(Auditoria $auditoria): View
    {
        $this->authorize('update', $auditoria);

        return view('admin.auditorias.edit', compact('auditoria'));
    }

    public function update(AuditoriaRequest $request, Auditoria $auditoria): RedirectResponse
    {
        $auditoria->update($request->validated());

        return redirect()->route('admin.auditorias.show', $auditoria)
            ->with('swal', $this->toast('Auditoría actualizada.'));
    }

    public function cambiarEstado(Request $request, Auditoria $auditoria): RedirectResponse
    {
        $this->authorize('update', $auditoria);

        $data = $request->validate([
            'estado' => ['required', Rule::in(array_keys(Auditoria::ESTADOS))],
        ]);

        $auditoria->update($data);

        return back()->with('swal', $this->toast("Estado cambiado a «{$auditoria->estado_label}»."));
    }

    public function detalle(Auditoria $auditoria, AuditoriaProceso $proceso): View
    {
        abort_if($proceso->auditoria_id !== $auditoria->id, 404);
        $this->authorize('view', $proceso);

        $proceso->load(['area', 'auditor:id,name', 'responsable:id,name', 'normas']);

        return view('admin.auditorias.detalle', compact('auditoria', 'proceso'));
    }

    /** Descarga el informe Word del proceso. */
    public function informe(Auditoria $auditoria, AuditoriaProceso $proceso, InformeAuditoriaService $service): BinaryFileResponse|RedirectResponse
    {
        abort_if($proceso->auditoria_id !== $auditoria->id, 404);
        $this->authorize('view', $proceso);

        $informe = $proceso->informe;
        if (!$informe) {
            return back()->with('swal', ['icon' => 'warning', 'title' => 'Sin informe', 'text' => 'Guarde el informe antes de descargarlo.']);
        }

        try {
            $ruta = $service->generar($informe);

            return response()->download($ruta, basename($ruta))->deleteFileAfterSend();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('swal', ['icon' => 'error', 'title' => 'No se pudo generar el informe', 'text' => $e->getMessage()]);
        }
    }

    private function toast(string $texto): array
    {
        return [
            'icon' => 'success',
            'title' => $texto,
            'position' => 'top-end',
            'toast' => true,
            'timer' => 3500,
            'showConfirmButton' => false,
        ];
    }
}
