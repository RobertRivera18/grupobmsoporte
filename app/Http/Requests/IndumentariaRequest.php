<?php

namespace App\Http\Requests;

use App\Models\Indumentaria;
use App\Models\Ubicacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IndumentariaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $indumentaria = $this->route('indumentaria');

        return $indumentaria
            ? $this->user()->can('update', $indumentaria)
            : $this->user()->can('create', Indumentaria::class);
    }

    /** ¿El usuario puede fijar el stock a mano? */
    public function puedeEditarStock(): bool
    {
        return $this->user()->can('editarStock', Indumentaria::class);
    }

    /** Ids de bodega a los que el usuario tiene acceso. */
    public function ubicacionesPermitidas(): array
    {
        return once(fn () => Ubicacion::visiblesPara($this->user())->pluck('id')->all());
    }

    protected function prepareForValidation(): void
    {
        $limpiar = fn ($valor) => ($v = trim(preg_replace('/\s+/u', ' ', (string) $valor))) === '' ? null : $v;

        $tipo = $limpiar($this->input('tipo'));

        $this->merge([
            'nombre'       => $limpiar($this->input('nombre')),
            'tipo'         => $tipo !== null ? mb_strtolower($tipo) : null,
            'color'        => $limpiar($this->input('color')),
            'talla'        => $limpiar($this->input('talla')),
            'ubicaciones'  => array_values(array_unique(array_map('intval', (array) $this->input('ubicaciones', [])))),
            'quitar_imagen' => $this->boolean('quitar_imagen'),
        ]);
    }

    public function rules(): array
    {
        $tallas = Indumentaria::tallasPorTipo()[$this->input('tipo')] ?? [];

        $rules = [
            'nombre'        => ['required', 'string', 'max:255'],
            'tipo'          => ['required', 'string', Rule::in(array_keys(Indumentaria::TIPOS))],
            'color'         => ['nullable', 'string', 'max:50'],
            // Si el tipo maneja tallas, solo se aceptan las del catálogo.
            'talla'         => $tallas
                ? ['nullable', 'string', Rule::in($tallas)]
                : ['nullable', 'string', 'max:20'],
            'image'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_imagen' => ['boolean'],
            'ubicaciones'   => ['required', 'array', 'min:1'],
            'ubicaciones.*' => ['integer', Rule::in($this->ubicacionesPermitidas())],
        ];

        if ($this->puedeEditarStock()) {
            $rules += [
                'stock_nuevo'   => ['nullable', 'array'],
                'stock_nuevo.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'stock_usado'   => ['nullable', 'array'],
                'stock_usado.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            ];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validarDuplicado($validator),
            fn (Validator $validator) => $this->validarBodegasConStock($validator),
        ];
    }

    /** No se permite registrar dos veces la misma prenda (nombre + tipo + color + talla). */
    private function validarDuplicado(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['nombre', 'tipo', 'color', 'talla'])) {
            return;
        }

        $existe = Indumentaria::query()
            ->where('nombre', $this->input('nombre'))
            ->where('tipo', $this->input('tipo'))
            ->where(fn ($q) => $this->input('color') === null ? $q->whereNull('color') : $q->where('color', $this->input('color')))
            ->where(fn ($q) => $this->input('talla') === null ? $q->whereNull('talla') : $q->where('talla', $this->input('talla')))
            ->when($this->route('indumentaria'), fn ($q, $actual) => $q->whereKeyNot($actual->getKey()))
            ->exists();

        if ($existe) {
            $validator->errors()->add('nombre', 'Ya existe una indumentaria con el mismo nombre, tipo, color y talla.');
        }
    }

    /**
     * Al editar, quitar una bodega borra su inventario: solo se permite si
     * no le queda stock (nuevo ni usado), para no perder existencias.
     */
    private function validarBodegasConStock(Validator $validator): void
    {
        $indumentaria = $this->route('indumentaria');

        if (!$indumentaria || $validator->errors()->has('ubicaciones*')) {
            return;
        }

        $quitadas = array_diff($this->ubicacionesPermitidas(), $this->input('ubicaciones', []));
        if (!$quitadas) {
            return;
        }

        $conStock = Ubicacion::whereKey($quitadas)
            ->where(fn ($q) => $q
                ->whereHas('inventarios', fn ($i) => $i->where('indumentaria_id', $indumentaria->id)->where('stock', '>', 0))
                ->orWhereHas('inventariosUsados', fn ($i) => $i->where('indumentaria_id', $indumentaria->id)->where('stock', '>', 0)))
            ->pluck('nombre');

        if ($conStock->isNotEmpty()) {
            $validator->errors()->add('ubicaciones',
                'No puedes quitar ' . $conStock->join(', ', ' ni ') . ': todavía tiene(n) stock. Trasládalo o regístralo como salida primero.');
        }
    }

    public function attributes(): array
    {
        return [
            'nombre'        => 'nombre',
            'tipo'          => 'tipo',
            'color'         => 'color',
            'talla'         => 'talla',
            'image'         => 'imagen',
            'ubicaciones'   => 'bodegas',
            'ubicaciones.*' => 'bodega',
            'stock_nuevo.*' => 'stock nuevo',
            'stock_usado.*' => 'stock usado',
        ];
    }

    public function messages(): array
    {
        return [
            'ubicaciones.required' => 'Selecciona al menos una bodega.',
            'ubicaciones.min'      => 'Selecciona al menos una bodega.',
            'ubicaciones.*.in'     => 'Una de las bodegas seleccionadas no es válida o no tienes acceso a ella.',
            'talla.in'             => 'La talla no corresponde al tipo seleccionado.',
            'tipo.in'              => 'Selecciona un tipo válido.',
            'image.max'            => 'La imagen no puede superar los 2 MB.',
            'stock_nuevo.*.min'    => 'El stock nuevo no puede ser negativo.',
            'stock_usado.*.min'    => 'El stock usado no puede ser negativo.',
            'stock_nuevo.*.integer' => 'El stock nuevo debe ser un número entero.',
            'stock_usado.*.integer' => 'El stock usado debe ser un número entero.',
        ];
    }
}
