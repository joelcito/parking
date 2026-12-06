<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfiguracionParqueoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_comercial' => [
                'required',
                'string',
                'max:150',
            ],
            'nit' => [
                'nullable',
                'string',
                'max:50',
            ],
            'razon_social' => [
                'nullable',
                'string',
                'max:255',
            ],
            'codigo_sistema' => [
                'nullable',
                'string',
            ],
            'codigo_cafc' => [
                'nullable',
                'string',
            ],
            'api_token' => [
                'nullable',
                'string',
            ],
            'modalidad' => [
                'required',
                'string',
            ],
            'direccion' => [
                'nullable',
                'string',
                'max:255',
            ],
            'moneda' => [
                'required',
                'string',
                Rule::in(['BOB', 'USD', 'EUR']),
            ],
            'simbolo_moneda' => [
                'required',
                'string',
                'max:10',
            ],
            'hora_apertura' => [
                'nullable',
                'date_format:H:i',
            ],
            'hora_cierre' => [
                'nullable',
                'date_format:H:i',
                'after:hora_apertura',
            ],
            'estado' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_comercial.required' => 'El nombre del parqueo es obligatorio.',
            'moneda.in' => 'La moneda seleccionada no es válida.',
            'hora_apertura.date_format' => 'La hora de apertura debe tener formato HH:MM.',
            'hora_cierre.date_format' => 'La hora de cierre debe tener formato HH:MM.',
            'hora_cierre.after' => 'La hora de cierre debe ser posterior a la apertura.',
        ];
    }
}
