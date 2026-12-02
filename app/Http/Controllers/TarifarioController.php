<?php

namespace App\Http\Controllers;

use App\Models\Tarifario;
use App\Services\TarifarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TarifarioController extends Controller
{
    protected TarifarioService $tarifarioService;

    public function __construct(TarifarioService $tarifarioService)
    {
        $this->tarifarioService = $tarifarioService;
    }

    /**
     * Mostrar el listado de tarifas.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'tarifas' => $this->tarifarioService->listar(),
        ]);
    }

    /**
     * Obtener una tarifa específica.
     */
    public function show(Tarifario $tarifario): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'tarifa' => $tarifario,
        ]);
    }

    /**
     * Registrar una tarifa.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo_vehiculo' => [
                'required',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'desde_minutos' => ['required', 'integer', 'min:0'],
            'hasta_minutos' => ['required', 'integer', 'gte:desde_minutos'],
            'precio' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'estado' => ['sometimes', 'boolean'],
        ]);

        try {
            $tarifario = $this->tarifarioService->crear(
                $validated,
                $request->user()->id
            );

            return response()->json([
                'estado' => true,
                'message' => 'Tarifa registrada correctamente.',
                'tarifa' => $tarifario,
            ], 201);

        } catch (Throwable $e) {
            return response()->json([
                'estado' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Actualizar una tarifa.
     */
    public function update(Request $request, Tarifario $tarifario): JsonResponse
    {
        $validated = $request->validate([
            'tipo_vehiculo' => [
                'sometimes',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'desde_minutos' => ['sometimes', 'integer', 'min:0'],
            'hasta_minutos' => ['sometimes', 'integer', 'gte:desde_minutos'],
            'precio' => ['sometimes', 'numeric', 'gt:0', 'max:99999999.99'],
            'estado' => ['sometimes', 'boolean'],
        ]);

        try {
            $actualizado = $this->tarifarioService->actualizar(
                $tarifario,
                $validated,
                $request->user()->id
            );

            return response()->json([
                'estado' => true,
                'message' => 'Tarifa actualizada correctamente.',
                'tarifa' => $actualizado,
            ]);

        } catch (Throwable $e) {
            return response()->json([
                'estado' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Eliminar lógicamente una tarifa.
     */
    public function destroy(Request $request, Tarifario $tarifario): JsonResponse
    {
        try {
            $this->tarifarioService->eliminar(
                $tarifario,
                $request->user()->id
            );

            return response()->json([
                'estado' => true,
                'message' => 'Tarifa eliminada correctamente.',
            ]);

        } catch (Throwable $e) {
            return response()->json([
                'estado' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Listar tarifas eliminadas.
     */
    public function eliminadas(): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'tarifas' => Tarifario::onlyTrashed()
                ->orderBy('tipo_vehiculo')
                ->orderBy('desde_minutos')
                ->get(),
        ]);
    }

    /**
     * Restaurar una tarifa eliminada.
     */
    public function restaurar(int $id): JsonResponse
    {
        try {
            $tarifario = $this->tarifarioService->restaurar($id);

            if (!$tarifario) {
                return response()->json([
                    'estado' => false,
                    'message' => 'La tarifa no existe.',
                ], 404);
            }

            return response()->json([
                'estado' => true,
                'message' => 'Tarifa restaurada correctamente.',
                'tarifa' => $tarifario,
            ]);

        } catch (Throwable $e) {
            return response()->json([
                'estado' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Consultar tarifa según vehículo y duración.
     */
    public function calcular(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo_vehiculo' => [
                'required',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'minutos' => ['required', 'integer', 'min:0'],
        ]);

        $resultado = $this->tarifarioService->calcularCobro(
            $validated['tipo_vehiculo'],
            $validated['minutos']
        );

        return response()->json([
            'estado' => $resultado !== null,
            'tarifa' => $resultado,
            'message' => $resultado
                ? 'Tarifa encontrada.'
                : 'No existe una tarifa activa para este rango de tiempo.',
        ], $resultado ? 200 : 404);
    }
}
