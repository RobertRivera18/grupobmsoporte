<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $auditoria = $this->route('auditoria');

        return $auditoria
            ? $this->user()->can('update', $auditoria)
            : $this->user()->can('create', \App\Models\Auditoria::class);
    }

    public function rules(): array
    {
        return [
            'anio'         => 'required|integer|min:2000|max:2100',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ];
    }

    public function attributes(): array
    {
        return [
            'anio'         => 'año',
            'fecha_inicio' => 'fecha de inicio',
            'fecha_fin'    => 'fecha de fin',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (!$v->errors()->any() && (int) date('Y', strtotime($this->fecha_inicio)) !== (int) $this->anio) {
                $v->errors()->add('fecha_inicio', 'La fecha de inicio debe pertenecer al año de la auditoría.');
            }
        });
    }
}
