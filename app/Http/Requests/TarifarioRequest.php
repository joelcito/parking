<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TarifarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_vehiculo' => [
                'required',
                'string',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'desde_minutos' => 'required|integer|min:0',
            'hasta_minutos' => 'required|integer|min:0|gte:desde_minutos',
            'precio' => 'required|numeric|min:0|decimal:0,2',
            'estado' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_vehiculo.required' => 'El tipo de vehículo es obligatorio.',
            'tipo_vehiculo.string' => 'El tipo debe ser un texto.',
            'tipo_vehiculo.in' => 'El tipo debe ser "vehiculo" o "motocicleta".',
            'desde_minutos.required' => 'El límite inferior en minutos es obligatorio.',
            'desde_minutos.integer' => 'El límite inferior debe ser un número entero.',
            'desde_minutos.min' => 'El límite inferior debe ser mayor o igual a 0.',
            'hasta_minutos.required' => 'El límite superior en minutos es obligatorio.',
            'hasta_minutos.integer' => 'El límite superior debe ser un número entero.',
            'hasta_minutos.min' => 'El límite superior debe ser mayor o igual a 0.',
            'hasta_minutos.gte' => 'El límite superior debe ser mayor o igual al límite inferior.',
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.min' => 'El precio debe ser mayor o igual a 0.',
            'precio.decimal' => 'El precio debe tener hasta 2 decimales.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ];
    }
}
