<?php

namespace App\Http\Requests;

use App\Models\Ubicacion;
use App\Services\StockIndumentariaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base de los formularios de movimientos (ingresos, entregas, devoluciones,
 * traslados): líneas items[i][id|tipo|cantidad] y bodegas permitidas.
 */
abstract class MovimientoIndumentariaRequest extends FormRequest
{
    public const MAX_LINEAS = 50;

    public function authorize(): bool
    {
        return true; // El acceso lo controla el middleware de la ruta.
    }

    /** Ids de bodega a los que el usuario tiene acceso. */
    public function ubicacionesPermitidas(): array
    {
        return once(fn () => Ubicacion::visiblesPara($this->user())->pluck('id')->all());
    }

    protected function prepareForValidation(): void
    {
        // Descarta líneas totalmente vacías (la última fila del formulario suele quedar en blanco).
        $items = collect((array) $this->input('items', []))
            ->filter(fn ($i) => is_array($i) && filled($i['id'] ?? null))
            ->values()
            ->all();

        $this->merge([
            'items'       => $items,
            'observacion' => filled($this->input('observacion')) ? trim((string) $this->input('observacion')) : null,
        ]);
    }

    protected function reglasItems(bool $conTipo = true): array
    {
        return array_filter([
            'items'            => ['required', 'array', 'min:1', 'max:' . self::MAX_LINEAS],
            'items.*.id'       => ['required', 'integer', Rule::exists('indumentarias', 'id')],
            'items.*.tipo'     => $conTipo ? ['required', Rule::in(array_keys(StockIndumentariaService::TIPOS))] : null,
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'observacion'      => ['nullable', 'string', 'max:1000'],
        ]);
    }

    protected function reglaUbicacion(): array
    {
        return ['required', 'integer', Rule::in($this->ubicacionesPermitidas())];
    }

    public function attributes(): array
    {
        return [
            'user_id'          => 'colaborador',
            'ubicacion_id'     => 'bodega',
            'items'            => 'prendas',
            'items.*.id'       => 'prenda',
            'items.*.tipo'     => 'tipo de inventario',
            'items.*.cantidad' => 'cantidad',
            'observacion'      => 'observación',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'      => 'Agrega al menos una prenda.',
            'items.min'           => 'Agrega al menos una prenda.',
            'items.max'           => 'Máximo ' . self::MAX_LINEAS . ' líneas por registro.',
            'items.*.cantidad.min' => 'Cada cantidad debe ser al menos 1.',
            'ubicacion_id.in'     => 'Selecciona una bodega válida.',
            'user_id.required'    => 'Selecciona el colaborador.',
        ];
    }
}
