<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UsuarioService
{
    public function listar(): Collection
    {
        return Usuario::all();
    }

    public function obtenerPorId(int $id): ?Usuario
    {
        return Usuario::find($id);
    }

    public function obtenerPorEmail(string $email): ?Usuario
    {
        return Usuario::where('email', $email)->first();
    }

    public function crear(array $data, int $usuarioCreadorId): Usuario
    {
        return DB::transaction(function () use ($data, $usuarioCreadorId) {
            $data['usuario_creador_id'] = $usuarioCreadorId;

            return Usuario::create($data);
        });
    }

    public function actualizar(Usuario $usuario, array $data, int $usuarioModificadorId): Usuario
    {
        return DB::transaction(function () use ($usuario, $data, $usuarioModificadorId) {
            $usuarioActual = Usuario::lockForUpdate()->find($usuario->id);

            if (! $usuarioActual) {
                throw new \Exception('El usuario no existe.');
            }

            $camposPermitidos = [
                'rol_id',
                'sucursal_id',
                'punto_venta_id',
                'nombres',
                'ap_paterno',
                'ap_materno',
                'cedula',
                'email',
                'direccion',
                'celular',
                'estado',
            ];

            $data = array_intersect_key($data, array_flip($camposPermitidos));
            if (array_key_exists('sucursal_id', $data) && $data['sucursal_id'] === null) {
                $data['punto_venta_id'] = null;
            }

            if (empty($data)) {
                throw new \Exception('No hay datos válidos para actualizar.');
            }

            $data['usuario_modificador_id'] = $usuarioModificadorId;

            $usuarioActual->update($data);

            return $usuarioActual->fresh();
        });
    }

    public function eliminar(Usuario $usuario, int $usuarioEliminadorId): bool
    {
        return DB::transaction(function () use ($usuario, $usuarioEliminadorId) {
            $usuarioActual = Usuario::lockForUpdate()->find($usuario->id);

            if (! $usuarioActual) {
                throw new \Exception('El usuario no existe.');
            }

            if ($usuarioActual->id === $usuarioEliminadorId) {
                throw new \Exception('No puedes eliminar tu propio usuario.');
            }

            $usuarioActual->usuario_eliminador_id = $usuarioEliminadorId;
            $usuarioActual->save();

            return $usuarioActual->delete();
        });
    }

    public function restaurar(int $id): ?Usuario
    {
        return DB::transaction(function () use ($id) {
            $usuario = Usuario::withTrashed()
                ->lockForUpdate()
                ->find($id);

            if (! $usuario) {
                return null;
            }

            if (! $usuario->trashed()) {
                return $usuario;
            }

            $emailExistente = Usuario::where('email', $usuario->email)
                ->where('id', '!=', $usuario->id)
                ->exists();

            if ($emailExistente) {
                throw new \Exception('No se puede restaurar el usuario porque el correo ya está registrado.');
            }

            $usuario->restore();

            return $usuario->fresh();
        });
    }

    public function cambiarPassword(Usuario $usuario, string $nuevaPassword, int $usuarioModificadorId): Usuario
    {
        return DB::transaction(function () use ($usuario, $nuevaPassword, $usuarioModificadorId) {
            $usuarioActual = Usuario::lockForUpdate()->find($usuario->id);

            if (! $usuarioActual) {
                throw new \Exception('El usuario no existe.');
            }

            if (strlen($nuevaPassword) < 8) {
                throw new \Exception('La contraseña debe tener al menos 8 caracteres.');
            }

            $usuarioActual->password = $nuevaPassword;
            $usuarioActual->usuario_modificador_id = $usuarioModificadorId;
            $usuarioActual->save();

            return $usuarioActual->fresh();
        });
    }
}
