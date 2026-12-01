<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecepcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_ticket' => 'nullable|date|date_format:Y-m-d',
            'numero_ticket' => 'nullable|integer|min:1',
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
            'usuario_recepcion_id' => [
                'required',
                'integer',
                Rule::exists('usuarios', 'id')->whereNull('deleted_at'),
            ],
            'fecha_hora_ingreso' => 'required|date|date_format:Y-m-d H:i:s',
            'fecha_hora_salida' => 'nullable|date|date_format:Y-m-d H:i:s|after:fecha_hora_ingreso',
            'usuario_salida_id' => [
                'nullable',
                'integer',
                Rule::exists('usuarios', 'id')->whereNull('deleted_at'),
            ],
            'estado' => [
                'required',
                'string',
                Rule::in(['activo', 'finalizado', 'cancelado']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_ticket.date' => 'La fecha del ticket debe ser una fecha válida.',
            'fecha_ticket.date_format' => 'La fecha del ticket debe tener formato YYYY-MM-DD.',
            'numero_ticket.integer' => 'El número de ticket debe ser un número entero.',
            'numero_ticket.min' => 'El número de ticket debe ser mayor a 0.',
            'auto_id.required' => 'El vehículo es obligatorio.',
            'auto_id.integer' => 'El vehículo debe ser un número entero.',
            'auto_id.exists' => 'El vehículo seleccionado no existe.',
            'espacio_id.required' => 'El espacio es obligatorio.',
            'espacio_id.integer' => 'El espacio debe ser un número entero.',
            'espacio_id.exists' => 'El espacio seleccionado no existe.',
            'usuario_recepcion_id.required' => 'El usuario de recepción es obligatorio.',
            'usuario_recepcion_id.integer' => 'El usuario de recepción debe ser un número entero.',
            'usuario_recepcion_id.exists' => 'El usuario seleccionado no existe.',
            'fecha_hora_ingreso.required' => 'La fecha y hora de ingreso es obligatoria.',
            'fecha_hora_ingreso.date' => 'La fecha y hora de ingreso debe ser una fecha válida.',
            'fecha_hora_ingreso.date_format' => 'La fecha y hora de ingreso debe tener formato YYYY-MM-DD HH:MM:SS.',
            'fecha_hora_salida.date' => 'La fecha y hora de salida debe ser una fecha válida.',
            'fecha_hora_salida.date_format' => 'La fecha y hora de salida debe tener formato YYYY-MM-DD HH:MM:SS.',
            'fecha_hora_salida.after' => 'La fecha y hora de salida debe ser posterior a la de ingreso.',
            'usuario_salida_id.integer' => 'El usuario de salida debe ser un número entero.',
            'usuario_salida_id.exists' => 'El usuario de salida seleccionado no existe.',
            'estado.required' => 'El estado es obligatorio.',
            'estado.string' => 'El estado debe ser un texto.',
            'estado.in' => 'El estado debe ser "activo", "finalizado" o "cancelado".',
        ];
    }
}
