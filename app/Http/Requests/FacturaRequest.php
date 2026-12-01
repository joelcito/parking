<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recepcion_id' => [
                'required',
                'integer',
                Rule::exists('recepciones', 'id')->whereNull('deleted_at'),
                Rule::unique('facturas', 'recepcion_id')->ignore($this->factura?->id)->whereNull('deleted_at'),
            ],
            'numero' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('facturas', 'numero')->ignore($this->factura?->id)->whereNull('deleted_at'),
            ],
            'nit_cliente' => 'nullable|string|max:255',
            'razon_social_cliente' => 'nullable|string|max:255',
            'tipo_vehiculo' => [
                'required',
                'string',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'minutos_cobrados' => 'required|integer|min:0',
            'desde_minutos' => 'required|integer|min:0',
            'hasta_minutos' => 'required|integer|min:0|gte:desde_minutos',
            'precio_aplicado' => 'required|numeric|min:0|decimal:0,2',
            'descripcion_tarifa' => 'nullable|string|max:255',
            'subtotal' => 'required|numeric|min:0|decimal:0,2',
            'descuento' => 'required|numeric|min:0|decimal:0,2',
            'ticket_perdido' => 'boolean',
            'multa_ticket_perdido' => 'required|numeric|min:0|decimal:0,2',
            'monto_total' => 'required|numeric|min:0|decimal:0,2',
            'metodo_pago' => 'nullable|string|max:255',
            'fecha_emision' => 'required|date|date_format:Y-m-d H:i:s',
            'estado' => [
                'required',
                'string',
                Rule::in(['pendiente', 'pagada', 'anulada']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'recepcion_id.required' => 'La recepción es obligatoria.',
            'recepcion_id.integer' => 'La recepción debe ser un número entero.',
            'recepcion_id.exists' => 'La recepción seleccionada no existe.',
            'recepcion_id.unique' => 'Esta recepción ya tiene una factura asociada.',
            'numero.string' => 'El número de factura debe ser un texto.',
            'numero.max' => 'El número de factura no puede exceder 255 caracteres.',
            'numero.unique' => 'Este número de factura ya existe.',
            'nit_cliente.string' => 'El NIT debe ser un texto.',
            'nit_cliente.max' => 'El NIT no puede exceder 255 caracteres.',
            'razon_social_cliente.string' => 'La razón social debe ser un texto.',
            'razon_social_cliente.max' => 'La razón social no puede exceder 255 caracteres.',
            'tipo_vehiculo.required' => 'El tipo de vehículo es obligatorio.',
            'tipo_vehiculo.string' => 'El tipo debe ser un texto.',
            'tipo_vehiculo.in' => 'El tipo debe ser "vehiculo" o "motocicleta".',
            'minutos_cobrados.required' => 'Los minutos cobrados son obligatorios.',
            'minutos_cobrados.integer' => 'Los minutos deben ser un número entero.',
            'minutos_cobrados.min' => 'Los minutos deben ser mayor o igual a 0.',
            'desde_minutos.required' => 'El límite inferior en minutos es obligatorio.',
            'desde_minutos.integer' => 'El límite inferior debe ser un número entero.',
            'desde_minutos.min' => 'El límite inferior debe ser mayor o igual a 0.',
            'hasta_minutos.required' => 'El límite superior en minutos es obligatorio.',
            'hasta_minutos.integer' => 'El límite superior debe ser un número entero.',
            'hasta_minutos.min' => 'El límite superior debe ser mayor o igual a 0.',
            'hasta_minutos.gte' => 'El límite superior debe ser mayor o igual al límite inferior.',
            'precio_aplicado.required' => 'El precio aplicado es obligatorio.',
            'precio_aplicado.numeric' => 'El precio debe ser un número.',
            'precio_aplicado.min' => 'El precio debe ser mayor o igual a 0.',
            'precio_aplicado.decimal' => 'El precio debe tener hasta 2 decimales.',
            'descripcion_tarifa.string' => 'La descripción debe ser un texto.',
            'descripcion_tarifa.max' => 'La descripción no puede exceder 255 caracteres.',
            'subtotal.required' => 'El subtotal es obligatorio.',
            'subtotal.numeric' => 'El subtotal debe ser un número.',
            'subtotal.min' => 'El subtotal debe ser mayor o igual a 0.',
            'subtotal.decimal' => 'El subtotal debe tener hasta 2 decimales.',
            'descuento.required' => 'El descuento es obligatorio.',
            'descuento.numeric' => 'El descuento debe ser un número.',
            'descuento.min' => 'El descuento debe ser mayor o igual a 0.',
            'descuento.decimal' => 'El descuento debe tener hasta 2 decimales.',
            'ticket_perdido.boolean' => 'El campo ticket perdido debe ser verdadero o falso.',
            'multa_ticket_perdido.required' => 'La multa por ticket perdido es obligatoria.',
            'multa_ticket_perdido.numeric' => 'La multa debe ser un número.',
            'multa_ticket_perdido.min' => 'La multa debe ser mayor o igual a 0.',
            'multa_ticket_perdido.decimal' => 'La multa debe tener hasta 2 decimales.',
            'monto_total.required' => 'El monto total es obligatorio.',
            'monto_total.numeric' => 'El monto debe ser un número.',
            'monto_total.min' => 'El monto debe ser mayor o igual a 0.',
            'monto_total.decimal' => 'El monto debe tener hasta 2 decimales.',
            'metodo_pago.string' => 'El método de pago debe ser un texto.',
            'metodo_pago.max' => 'El método de pago no puede exceder 255 caracteres.',
            'fecha_emision.required' => 'La fecha de emisión es obligatoria.',
            'fecha_emision.date' => 'La fecha de emisión debe ser una fecha válida.',
            'fecha_emision.date_format' => 'La fecha de emisión debe tener formato YYYY-MM-DD HH:MM:SS.',
            'estado.required' => 'El estado es obligatorio.',
            'estado.string' => 'El estado debe ser un texto.',
            'estado.in' => 'El estado debe ser "pendiente", "pagada" o "anulada".',
        ];
    }
}
