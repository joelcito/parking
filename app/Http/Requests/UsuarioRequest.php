<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        $usuarioId = $usuario instanceof Usuario
            ? $usuario->id
            : $usuario;

        return [
            'rol_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereNull('deleted_at'),
            ],
            'sucursal_id' => ['nullable', 'required_with:punto_venta_id', 'integer', Rule::exists('sucursales', 'id')->whereNull('deleted_at')],
            'punto_venta_id' => [
                'nullable', 'required_with:sucursal_id', 'integer',
                Rule::exists('punto_ventas', 'id')->whereNull('deleted_at')->where('sucursal_id', $this->integer('sucursal_id')),
            ],
            'nombres' => 'required|string|max:255',
            'ap_paterno' => 'nullable|string|max:255',
            'ap_materno' => 'nullable|string|max:255',
            'cedula' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('usuarios', 'cedula')
                    ->ignore($usuarioId)
                    ->whereNull('deleted_at'),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('usuarios', 'email')
                    ->ignore($usuarioId)
                    ->whereNull('deleted_at'),
            ],
            'password' => $this->isMethod('post')
                ? 'required|string|min:8'
                : 'nullable|string|min:8',
            'direccion' => 'nullable|string|max:255',
            'celular' => 'nullable|string|max:20',
            'estado' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'rol_id.required' => 'El rol es obligatorio.',
            'sucursal_id.required_with' => 'Seleccione una sucursal.',
            'sucursal_id.exists' => 'La sucursal seleccionada no está disponible.',
            'punto_venta_id.required_with' => 'Seleccione un punto de venta de la sucursal.',
            'punto_venta_id.exists' => 'El punto de venta no pertenece a la sucursal seleccionada.',
            'rol_id.integer' => 'El rol debe ser un número entero.',
            'rol_id.exists' => 'El rol seleccionado no existe.',
            'nombres.required' => 'El nombre es obligatorio.',
            'nombres.string' => 'El nombre debe ser un texto.',
            'nombres.max' => 'El nombre no puede exceder 255 caracteres.',
            'ap_paterno.string' => 'El apellido paterno debe ser un texto.',
            'ap_paterno.max' => 'El apellido paterno no puede exceder 255 caracteres.',
            'ap_materno.string' => 'El apellido materno debe ser un texto.',
            'ap_materno.max' => 'El apellido materno no puede exceder 255 caracteres.',
            'cedula.string' => 'La cédula debe ser un texto.',
            'cedula.max' => 'La cédula no puede exceder 20 caracteres.',
            'cedula.unique' => 'Esta cédula ya está registrada.',
            'email.required' => 'El email es obligatorio.',
            'email.email' => 'El email debe ser válido.',
            'email.max' => 'El email no puede exceder 255 caracteres.',
            'email.unique' => 'Este email ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.string' => 'La contraseña debe ser un texto.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'direccion.string' => 'La dirección debe ser un texto.',
            'direccion.max' => 'La dirección no puede exceder 255 caracteres.',
            'celular.string' => 'El celular debe ser un texto.',
            'celular.max' => 'El celular no puede exceder 20 caracteres.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ];
    }
}
