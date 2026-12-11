<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $area = $this->route('area');

        return $area
            ? $this->user()->can('update', $area)
            : $this->user()->can('create', \App\Models\Area::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $this->input('nombre')))),
            'responsable_id' => $this->input('responsable_id') ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('areas', 'nombre')->ignore($this->route('area')),
            ],
            'responsable_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un área con ese nombre.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre del área',
            'responsable_id' => 'responsable',
        ];
    }
}
