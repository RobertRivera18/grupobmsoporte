<?php

namespace App\Livewire;

use App\Models\SolicitudDesvinculacion;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use PhpOffice\PhpWord\TemplateProcessor;

class DesvinculacionBodega extends Component
{
    use AuthorizesRequests;

    private const VALOR_MAX = 99999999.99; // decimal(10,2)

    #[Locked]
    public SolicitudDesvinculacion $solicitud;

    /** Filas en edición: [['concepto' => string, 'valor' => numeric]] */
    public array $descuentos = [];

    public function mount(SolicitudDesvinculacion $solicitud): void
    {
        $this->authorize('verBodega', $solicitud);

        $this->solicitud = $solicitud->load(['user:id,name,cedula', 'cuadrilla:id,cua_nombre']);
        $this->cargarDescuentos();
    }

    private function cargarDescuentos(): void
    {
        $this->descuentos = $this->solicitud->descuentos()
            ->orderBy('id')
            ->get(['concepto', 'valor'])
            ->map(fn($d) => ['concepto' => $d->concepto, 'valor' => (string) $d->valor])
            ->all();
    }

    #[Computed]
    public function puedeGestionar(): bool
    {
        return auth()->user()->can('gestionarBodega', $this->solicitud);
    }

    /** Total en vivo de lo que se ve en pantalla. */
    #[Computed]
    public function total(): float
    {
        return round(collect($this->descuentos)->sum(fn($d) => is_numeric($d['valor'] ?? null) ? (float) $d['valor'] : 0), 2);
    }

    protected function rules(): array
    {
        return [
            'descuentos' => ['array', 'max:50'],
            'descuentos.*.concepto' => ['required', 'string', 'max:255'],
            'descuentos.*.valor' => ['required', 'numeric', 'min:0.01', 'max:' . self::VALOR_MAX],
        ];
    }

    protected function messages(): array
    {
        return [
            'descuentos.*.concepto.required' => 'Indica el concepto.',
            'descuentos.*.valor.required' => 'Indica el valor.',
            'descuentos.*.valor.numeric' => 'Valor no válido.',
            'descuentos.*.valor.min' => 'Debe ser mayor a 0.',
        ];
    }

    public function agregarFila(): void
    {
        $this->authorize('gestionarBodega', $this->solicitud);
        $this->descuentos[] = ['concepto' => '', 'valor' => ''];
    }

    public function eliminarFila(int $index): void
    {
        $this->authorize('gestionarBodega', $this->solicitud);
        unset($this->descuentos[$index]);
        $this->descuentos = array_values($this->descuentos);
        $this->resetValidation();
    }

    public function guardar(bool $silencioso = false): bool
    {
        $this->authorize('gestionarBodega', $this->solicitud);

        foreach ($this->descuentos as $i => $fila) {
            $this->descuentos[$i]['concepto'] = trim((string) ($fila['concepto'] ?? ''));
        }
        $this->validate();

        DB::transaction(function () {
            $this->solicitud->descuentos()->delete();
            $this->solicitud->descuentos()->createMany(array_map(fn($d) => [
                'concepto' => $d['concepto'],
                'valor' => round((float) $d['valor'], 2),
            ], $this->descuentos));
        });

        if (!$silencioso) {
            $this->notificar('success', 'Descuentos guardados');
        }

        return true;
    }

    public function generarActaLiberacion()
    {
        $this->authorize('verBodega', $this->solicitud);

        // Quien gestiona guarda antes de generar; el acta siempre sale de lo guardado en BD
        if ($this->puedeGestionar) {
            $this->guardar(silencioso: true);
        }

        $plantilla = public_path('templates/acta_liberacionBodega.docx');
        if (!File::exists($plantilla)) {
            $this->notificar('error', 'Plantilla no encontrada', 'Falta public/templates/acta_liberacionBodega.docx');
            return;
        }

        $usuario = $this->solicitud->user;
        if (!$usuario) {
            $this->notificar('error', 'La solicitud no tiene un colaborador asociado.');
            return;
        }

        $guardados = $this->solicitud->descuentos()->orderBy('id')->get(['concepto', 'valor']);
        $dinero = fn($v) => '$ ' . number_format((float) $v, 2);

        $filas = $guardados->map(fn($d) => [
            'concepto' => mb_strtoupper(trim($d->concepto)),
            'valor' => $dinero($d->valor),
        ])->all() ?: [['concepto' => 'SIN DESCUENTOS REGISTRADOS', 'valor' => $dinero(0)]];

        $template = new TemplateProcessor($plantilla);
        $template->setValue('fecha', now('America/Guayaquil')->locale('es')->isoFormat('D [de] MMMM [de] YYYY'));
        $template->setValue('cedula', $usuario->cedula ?? 'N/A');
        $template->setValue('nombres', mb_strtoupper($usuario->name ?? 'N/A'));
        $template->setValue('total_descuentos', $dinero($guardados->sum('valor')));
        $template->cloneRowAndSetValues('concepto', $filas);

        File::ensureDirectoryExists(storage_path('app/tmp'));
        $nombre = 'acta_liberacion_bodega_' . Str::slug($usuario->name ?? 'colaborador', '_') . '_' . now()->format('Ymd_His') . '.docx';
        $ruta = storage_path('app/tmp/' . $nombre);
        $template->saveAs($ruta);

        return response()->download($ruta, $nombre)->deleteFileAfterSend();
    }

    private function notificar(string $icono, string $titulo, string $texto = ''): void
    {
        $payload = ['icon' => $icono, 'title' => $titulo, 'text' => $texto];

        if ($icono === 'success') {
            $payload += ['toast' => true, 'position' => 'top-end', 'timer' => 3000, 'showConfirmButton' => false];
        }

        $this->dispatch('swal', $payload);
    }

    public function render()
    {
        return view('livewire.desvinculacion-bodega')
            ->layout('layouts.admin', [
                'breadcrumbs' => [
                    ['name' => 'Home', 'url' => route('admin.dashboard')],
                    ['name' => 'Desvinculaciones', 'url' => route('admin.desvinculacion.index')],
                    ['name' => 'Bodega · Solicitud #' . $this->solicitud->id],
                ],
            ]);
    }
}
