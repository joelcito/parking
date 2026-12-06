<?php

namespace App\Http\Controllers;

use App\Models\Auto;
use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class AutoController extends Controller
{
    
    public function index(): JsonResponse
    {
        $autos = Auto::with([
            'persona',
            'asignacionesEspacios.espacio.piso'
        ])
            ->orderBy('placa')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $autos
        ]);
    }

    
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'placa' => [
                'required',
                'string',
                'max:20',
                'unique:autos,placa'
            ],
            'tipo' => [
                'required',
                Rule::in(['vehiculo', 'motocicleta'])
            ],
            'categoria_parqueo' => [
                'required',
                Rule::in(['propietario', 'administrativo'])
            ],
            'persona_id' => [
                'required',
                'integer',
                'exists:personas,id'
            ],
        ]);

        $persona = Persona::find($validated['persona_id']);

        if (!$persona || !$persona->estado) {
            return response()->json([
                'success' => false,
                'message' => 'La persona seleccionada no está habilitada.'
            ], 422);
        }

        if ($persona->tipo_persona !== $validated['categoria_parqueo']) {
            return response()->json([
                'success' => false,
                'message' => 'La categoría del vehículo no coincide con el tipo de persona.'
            ], 422);
        }

        $validated['placa'] = strtoupper(
            preg_replace('/\s+/', '', $validated['placa'])
        );

        // Comprobar nuevamente la placa normalizada.
        if (Auto::where('placa', $validated['placa'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un vehículo registrado con esa placa.'
            ], 422);
        }

        $validated['estado'] = true;
        $validated['usuario_creador_id'] = auth()->id();

        $auto = Auto::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Vehículo registrado correctamente.',
            'data' => $auto->load('persona')
        ], 201);
    }

   
    public function show(int $id): JsonResponse
    {
        $auto = Auto::with([
            'persona',
            'asignacionesEspacios.espacio.piso'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $auto
        ]);
    }

    
    public function update(Request $request, int $id): JsonResponse
    {
        $auto = Auto::findOrFail($id);

        $validated = $request->validate([
            'placa' => [
                'required',
                'string',
                'max:20',
                Rule::unique('autos', 'placa')->ignore($auto->id)
            ],
            'tipo' => [
                'required',
                Rule::in(['vehiculo', 'motocicleta'])
            ],
            'categoria_parqueo' => [
                'required',
                Rule::in(['propietario', 'administrativo'])
            ],
            'persona_id' => [
                'required',
                'integer',
                'exists:personas,id'
            ],
        ]);

        $validated['placa'] = strtoupper(
            preg_replace('/\s+/', '', $validated['placa'])
        );

        $tieneRecepcionActiva = $auto->recepciones()
            ->where('estado', 'activo')
            ->exists();

        $tieneAsignacionActiva = $auto->asignacionesEspacios()
            ->where('estado', true)
            ->whereNull('fecha_fin')
            ->exists();

        $cambioCategoria = $auto->categoria_parqueo !== $validated['categoria_parqueo'];

        $cambioTipo = $auto->tipo !== $validated['tipo'];

        $cambioPersona = (int) $auto->persona_id !== (int) $validated['persona_id'];

        if ($tieneRecepcionActiva && (
            $cambioCategoria || $cambioTipo || $cambioPersona
        )) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar la categoría, tipo o persona responsable mientras el vehículo está en el parqueo.'
            ], 422);
        }

        if ($cambioCategoria && (
            $auto->recepciones()->exists() ||
            $auto->asignacionesEspacios()->exists()
        )) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede cambiar la categoría de un vehículo que tiene historial de recepciones o asignaciones.'
            ], 422);
        }

        if ($tieneAsignacionActiva && (
            $cambioCategoria || $cambioTipo || $cambioPersona
        )) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar la categoría, tipo o persona responsable mientras el vehículo tenga una asignación permanente activa.'
            ], 422);
        }

        $persona = Persona::find($validated['persona_id']);

        if (!$persona || !$persona->estado) {
            return response()->json([
                'success' => false,
                'message' => 'La persona seleccionada no está habilitada.'
            ], 422);
        }

        if ($persona->tipo_persona !== $validated['categoria_parqueo']) {
            return response()->json([
                'success' => false,
                'message' => 'La categoría del vehículo no coincide con el tipo de persona.'
            ], 422);
        }

        $validated['usuario_modificador_id'] = auth()->id();

        $auto->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Vehículo actualizado correctamente.',
            'data' => $auto->fresh()->load('persona')
        ]);
    }

    
    public function cambiarEstado(int $id): JsonResponse
    {
        $auto = Auto::findOrFail($id);

        // No permitir desactivar un vehículo que está actualmente dentro.
        if ($auto->estado) {
            $tieneRecepcionActiva = $auto->recepciones()
                ->where('estado', 'activo')
                ->exists();

            if ($tieneRecepcionActiva) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede desactivar el vehículo porque actualmente se encuentra en el parqueo.'
                ], 422);
            }
        }

        // Antes de activar, verificar que la persona responsable siga habilitada.
        if (!$auto->estado && $auto->categoria_parqueo !== 'cliente') {
            $persona = $auto->persona;

            if (!$persona || !$persona->estado) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede activar el vehículo porque su persona responsable no está habilitada.'
                ], 422);
            }
        }

        $auto->estado = !$auto->estado;
        $auto->usuario_modificador_id = auth()->id();
        $auto->save();

        return response()->json([
            'success' => true,
            'message' => $auto->estado
                ? 'Vehículo activado correctamente.'
                : 'Vehículo desactivado correctamente.',
            'data' => $auto
        ]);
    }
}
