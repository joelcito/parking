<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolPermisoSeeder extends Seeder
{
    public function run(): void
    {
        $asignaciones = [
            'Administrador' => '*',

            'Supervisor' => [
                'ver_panel',
                'registrar_ingresos',
                'registrar_salidas',
                'consultar_disponibilidad',
                'gestionar_pisos',
                'gestionar_espacios',
                'generar_tickets',
                'consultar_tickets',
                'imprimir_tickets',
                'cobrar_servicios',
                'emitir_facturas',
                'abrir_caja',
                'registrar_movimientos_caja',
                'cerrar_caja',
                'abrir_barreras',
                'consultar_aperturas',
                'consultar_historial',
                'consultar_reportes',
                'exportar_reportes',
            ],

            'Recepcionista' => [
                'ver_panel',
                'registrar_ingresos',
                'registrar_salidas',
                'consultar_disponibilidad',
                'generar_tickets',
                'consultar_tickets',
                'imprimir_tickets',
                'abrir_barreras',
            ],

            'Cajero' => [
                'ver_panel',
                'registrar_salidas',
                'generar_tickets',
                'consultar_tickets',
                'cobrar_servicios',
                'emitir_facturas',
                'abrir_caja',
                'registrar_movimientos_caja',
                'cerrar_caja',
            ],
        ];

        DB::transaction(function () use ($asignaciones) {
            foreach ($asignaciones as $nombreRol => $slugs) {
                $rol = Rol::where('nombre', $nombreRol)
                    ->where('estado', true)
                    ->first();

                if (!$rol) {
                    continue;
                }

                $permisos = $slugs === '*'
                    ? Permiso::where('estado', true)->get()
                    : Permiso::whereIn('slug', $slugs)
                        ->where('estado', true)
                        ->get();

                foreach ($permisos as $permiso) {
                    $asignacion = DB::table('rol_permiso')
                        ->where('rol_id', $rol->id)
                        ->where('permiso_id', $permiso->id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if (!$asignacion) {
                        DB::table('rol_permiso')->insert([
                            'rol_id' => $rol->id,
                            'permiso_id' => $permiso->id,
                            'usuario_asignador_id' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'deleted_at' => null,
                        ]);
                    }
                }
            }
        });
    }
}
