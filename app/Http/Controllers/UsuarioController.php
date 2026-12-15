<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Usuario;
use App\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {}

    public function index(): View
    {
        return view('usuarios.listado', [
            'usuarios' => $this->usuarioService->listar(),
            'sucursales' => Sucursal::with('puntoVentas:id,sucursal_id,codigoPuntoVenta,nombrePuntoVenta')
                ->orderBy('codigo_sucursal')->get(['id', 'codigo_sucursal', 'nombre']),
            'roles' => Rol::where('estado', true)
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    public function store(UsuarioRequest $request)
    {
        $usuario = $this->usuarioService->crear(
            $request->validated(),
            (int) $request->user()->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'estado' => true,
                'message' => 'Usuario registrado correctamente.',
                'data' => $usuario,
            ], 201);
        }

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario registrado correctamente.');
    }

    public function update(UsuarioRequest $request, Usuario $usuario)
    {
        $usuario = $this->usuarioService->actualizar(
            $usuario,
            $request->validated(),
            (int) $request->user()->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'estado' => true,
                'message' => 'Usuario actualizado correctamente.',
                'data' => $usuario,
            ]);
        }

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(
        Request $request,
        Usuario $usuario
    ): RedirectResponse {
        $this->usuarioService->eliminar(
            $usuario,
            (int) $request->user()->id
        );

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
