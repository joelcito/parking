<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class PersonaController extends Controller
{
    /**
     * Listar personas registradas.
     */
    public function index(): JsonResponse
    {
        $personas = Persona::with('autos')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $personas,
        ]);
    }

    /**
     * Registrar propietario o administrativo.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombres' => ['required', 'string', 'max:150'],
            'apellidos' => ['required', 'string', 'max:150'],
            'documento_identidad' => [
                'required',
                'string',
                'max:30',
                'unique:personas,documento_identidad',
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'tipo_persona' => [
                'required',
                Rule::in(['propietario', 'administrativo']),
            ],
        ]);

        $validated['estado'] = true;
        $validated['usuario_creador_id'] = auth()->id();

        $persona = Persona::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Persona registrada correctamente.',
            'data' => $persona,
        ], 201);
    }

    /**
     * Mostrar una persona y sus vehículos.
     */
    public function show(int $id): JsonResponse
    {
        $persona = Persona::with([
            'autos.asignacionesEspacios.espacio.piso',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $persona,
        ]);
    }

    /**
     * Actualizar datos de una persona.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $persona = Persona::findOrFail($id);

        $validated = $request->validate([
            'nombres' => ['required', 'string', 'max:150'],
            'apellidos' => ['required', 'string', 'max:150'],
            'documento_identidad' => [
                'required',
                'string',
                'max:30',
                Rule::unique('personas', 'documento_identidad')
                    ->ignore($persona->id),
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'tipo_persona' => [
                'required',
                Rule::in(['propietario', 'administrativo']),
            ],
        ]);

        $validated['usuario_modificador_id'] = auth()->id();

        $persona->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Persona actualizada correctamente.',
            'data' => $persona,
        ]);
    }

    /**
     * Cambiar estado de una persona.
     */
    public function cambiarEstado(int $id): JsonResponse
    {
        $persona = Persona::findOrFail($id);

        $persona->estado = !$persona->estado;
        $persona->usuario_modificador_id = auth()->id();
        $persona->save();

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado correctamente.',
            'data' => $persona,
        ]);
    }
}
