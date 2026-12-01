<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'placa' => [
                'required',
                'string',
                'max:20',
                Rule::unique('autos', 'placa')->ignore($this->auto?->id)->whereNull('deleted_at'),
            ],
            'tipo' => [
                'required',
                'string',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'categoria_parqueo' => [
                'required',
                'string',
                Rule::in(['propietario', 'cliente', 'administrativo']),
            ],
            'estado' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'placa.required' => 'La placa es obligatoria.',
            'placa.string' => 'La placa debe ser un texto.',
            'placa.max' => 'La placa no puede exceder 20 caracteres.',
            'placa.unique' => 'Esta placa ya está registrada.',
            'tipo.required' => 'El tipo de vehículo es obligatorio.',
            'tipo.string' => 'El tipo debe ser un texto.',
            'tipo.in' => 'El tipo debe ser "vehiculo" o "motocicleta".',
            'categoria_parqueo.required' => 'La categoría de parqueo es obligatoria.',
            'categoria_parqueo.string' => 'La categoría debe ser un texto.',
            'categoria_parqueo.in' => 'La categoría debe ser "propietario", "cliente" o "administrativo".',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ];
    }
}
