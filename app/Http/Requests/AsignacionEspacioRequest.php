<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsignacionEspacioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'auto_id' => [
                'required',
                'integer',
                Rule::exists('autos', 'id')->whereNull('deleted_at'),
            ],
            'espacio_id' => [
                'required',
                'integer',
                Rule::exists('espacios', 'id')->whereNull('deleted_at'),
            ],
            'fecha_asignacion' => 'required|date|date_format:Y-m-d H:i:s',
            'fecha_fin' => 'nullable|date|date_format:Y-m-d H:i:s|after_or_equal:fecha_asignacion',
            'estado' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'auto_id.required' => 'El vehículo es obligatorio.',
            'auto_id.integer' => 'El vehículo debe ser un número entero.',
            'auto_id.exists' => 'El vehículo seleccionado no existe.',
            'espacio_id.required' => 'El espacio es obligatorio.',
            'espacio_id.integer' => 'El espacio debe ser un número entero.',
            'espacio_id.exists' => 'El espacio seleccionado no existe.',
            'fecha_asignacion.required' => 'La fecha de asignación es obligatoria.',
            'fecha_asignacion.date' => 'La fecha de asignación debe ser una fecha válida.',
            'fecha_asignacion.date_format' => 'La fecha de asignación debe tener formato YYYY-MM-DD HH:MM:SS.',
            'fecha_fin.date' => 'La fecha de fin debe ser una fecha válida.',
            'fecha_fin.date_format' => 'La fecha de fin debe tener formato YYYY-MM-DD HH:MM:SS.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de asignación.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ];
    }
}
