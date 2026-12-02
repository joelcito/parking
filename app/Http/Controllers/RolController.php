<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RolController extends Controller
{
    /**
     * Listar roles con su cantidad de permisos activos.
     */
   public function index()
{
    $roles = Rol::where('estado', true)
        ->orderBy('nombre')
        ->withCount('permisos')
        ->get();

    return view('roles.listado', compact('roles'));
}

    /**
     * Consultar permisos de un rol.
     */
    public function permisos(Rol $rol): JsonResponse
    {
        $permisos = Permiso::where('estado', true)
            ->orderBy('modulo')
            ->orderBy('nombre')
            ->get()
            ->groupBy('modulo');

        $asignados = $rol->permisos()
            ->pluck('permisos.id')
            ->toArray();

        return response()->json([
            'rol' => $rol->nombre,
            'permisos' => $permisos,
            'asignados' => $asignados,
        ]);
    }

    /**
     * Actualizar permisos de un rol.
     */
    public function actualizarPermisos(Request $request, Rol $rol): JsonResponse
    {
        $validated = $request->validate([
            'permisos' => ['present', 'array'],
            'permisos.*' => ['integer', 'distinct', 'exists:permisos,id'],
        ]);

        DB::transaction(function () use ($validated, $rol, $request) {
            $usuarioId = $request->user()->id;

            $permisosSeleccionados = Permiso::whereIn(
                'id',
                $validated['permisos']
            )->where('estado', true)
                ->pluck('id')
                ->toArray();

            $actuales = DB::table('rol_permiso')
                ->where('rol_id', $rol->id)
                ->whereNull('deleted_at')
                ->get();

            foreach ($actuales as $actual) {
                if (!in_array($actual->permiso_id, $permisosSeleccionados)) {
                    DB::table('rol_permiso')
                        ->where('id', $actual->id)
                        ->update([
                            'deleted_at' => now(),
                            'updated_at' => now(),
                        ]);
                }
            }

            foreach ($permisosSeleccionados as $permisoId) {
                $existe = DB::table('rol_permiso')
                    ->where('rol_id', $rol->id)
                    ->where('permiso_id', $permisoId)
                    ->whereNull('deleted_at')
                    ->exists();

                if (!$existe) {
                    DB::table('rol_permiso')->insert([
                        'rol_id' => $rol->id,
                        'permiso_id' => $permisoId,
                        'usuario_asignador_id' => $usuarioId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return response()->json([
            'estado' => true,
            'message' => 'Permisos actualizados correctamente.',
            'cantidad' => count($validated['permisos']),
        ]);
    }
}
