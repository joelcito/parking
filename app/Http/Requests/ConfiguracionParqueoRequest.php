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
            'actividad_economica_siat' => ['nullable', 'required_with:producto_siat', 'string', 'max:20',
                Rule::exists('depende_actividades', 'codigo_caeb')->whereNull('deleted_at')
                    ->where('sucursal_id', $this->user()->sucursal_id)->where('punto_venta_id', $this->user()->punto_venta_id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))],
            'producto_siat' => ['nullable', 'required_with:actividad_economica_siat', 'string', 'max:30',
                Rule::exists('producto_servicios', 'codigo_producto')->whereNull('deleted_at')
                    ->where('codigo_actividad', $this->input('actividad_economica_siat'))
                    ->where('sucursal_id', $this->user()->sucursal_id)->where('punto_venta_id', $this->user()->punto_venta_id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))],
            'unidad_medida_siat' => ['required_with:producto_siat', 'nullable', 'integer', Rule::exists('siat_unidad_medidas', 'codigo_clasificador')->whereNull('deleted_at')],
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
                'in:ONLINE,OFFLINE',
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
