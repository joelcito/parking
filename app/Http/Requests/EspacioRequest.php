<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EspacioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'piso_id' => [
                'required',
                'integer',
                Rule::exists('pisos', 'id')->whereNull('deleted_at'),
            ],
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('espacios')->where(function ($query) {
                    return $query->where('piso_id', $this->piso_id);
                })->ignore($this->espacio?->id)->whereNull('deleted_at'),
            ],
            'tipo' => [
                'required',
                'string',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'estado' => [
                'required',
                'string',
                Rule::in([
                    'disponible',
                    'reservado',
                    'ocupado',
                    'mantenimiento',
                    'inactivo',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'piso_id.required' => 'El piso es obligatorio.',
            'piso_id.integer' => 'El piso debe ser un número entero.',
            'piso_id.exists' => 'El piso seleccionado no existe.',
            'codigo.required' => 'El código del espacio es obligatorio.',
            'codigo.string' => 'El código debe ser un texto.',
            'codigo.max' => 'El código no puede exceder 50 caracteres.',
            'codigo.unique' => 'Este código ya existe en el piso seleccionado.',
            'tipo.required' => 'El tipo de espacio es obligatorio.',
            'tipo.string' => 'El tipo debe ser un texto.',
            'tipo.in' => 'El tipo debe ser "vehiculo" o "motocicleta".',
            'estado.required' => 'El estado es obligatorio.',
            'estado.string' => 'El estado debe ser un texto.',
            'estado.in' => 'El estado debe ser "disponible", "reservado", "ocupado", "mantenimiento" o "inactivo".',
        ];
    }
}
