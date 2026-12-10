<?php

namespace Database\Seeders;

use App\Models\Permiso;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    public function run(): void
    {
        $permisos = [
            // Panel principal
            ['nombre' => 'Ver panel principal', 'slug' => 'ver_panel', 'modulo' => 'Panel'],

            // Recepción
            ['nombre' => 'Registrar ingresos', 'slug' => 'registrar_ingresos', 'modulo' => 'Recepción'],
            ['nombre' => 'Registrar salidas', 'slug' => 'registrar_salidas', 'modulo' => 'Recepción'],
            ['nombre' => 'Consultar disponibilidad', 'slug' => 'consultar_disponibilidad', 'modulo' => 'Recepción'],

            // Pisos y espacios
            ['nombre' => 'Gestionar pisos', 'slug' => 'gestionar_pisos', 'modulo' => 'Pisos y espacios'],
            ['nombre' => 'Gestionar espacios', 'slug' => 'gestionar_espacios', 'modulo' => 'Pisos y espacios'],

            // Tickets
            ['nombre' => 'Generar tickets', 'slug' => 'generar_tickets', 'modulo' => 'Tickets'],
            ['nombre' => 'Consultar tickets', 'slug' => 'consultar_tickets', 'modulo' => 'Tickets'],
            ['nombre' => 'Imprimir tickets', 'slug' => 'imprimir_tickets', 'modulo' => 'Tickets'],

            // Cobros y facturación
            ['nombre' => 'Cobrar servicios', 'slug' => 'cobrar_servicios', 'modulo' => 'Cobros'],
            ['nombre' => 'Emitir facturas', 'slug' => 'emitir_facturas', 'modulo' => 'Cobros'],

            // Caja
            ['nombre' => 'Abrir caja', 'slug' => 'abrir_caja', 'modulo' => 'Caja'],
            ['nombre' => 'Registrar movimientos de caja', 'slug' => 'registrar_movimientos_caja', 'modulo' => 'Caja'],
            ['nombre' => 'Cerrar caja', 'slug' => 'cerrar_caja', 'modulo' => 'Caja'],

            // Tarifas
            ['nombre' => 'Gestionar tarifas', 'slug' => 'gestionar_tarifas', 'modulo' => 'Tarifas'],

            // Barreras
            ['nombre' => 'Abrir barreras', 'slug' => 'abrir_barreras', 'modulo' => 'Barreras'],
            ['nombre' => 'Consultar aperturas', 'slug' => 'consultar_aperturas', 'modulo' => 'Barreras'],

            // Usuarios
            ['nombre' => 'Gestionar usuarios', 'slug' => 'gestionar_usuarios', 'modulo' => 'Usuarios'],

            // Personas y vehículos
            // ['nombre' => 'Gestionar personas', 'slug' => 'gestionar_personas', 'modulo' => 'Personas'],
            // ['nombre' => 'Gestionar vehículos', 'slug' => 'gestionar_autos', 'modulo' => 'Vehículos'],
           // ['nombre' => 'Gestionar asignaciones permanentes', 'slug' => 'gestionar_asignaciones', 'modulo' => 'Asignaciones'],

            // Roles y permisos
            ['nombre' => 'Gestionar roles', 'slug' => 'gestionar_roles', 'modulo' => 'Roles y permisos'],
            ['nombre' => 'Gestionar permisos', 'slug' => 'gestionar_permisos', 'modulo' => 'Roles y permisos'],

            // Historial
            ['nombre' => 'Consultar historial', 'slug' => 'consultar_historial', 'modulo' => 'Historial'],
            ['nombre' => 'Exportar registros', 'slug' => 'exportar_registros', 'modulo' => 'Historial'],

            // Reportes
            ['nombre' => 'Consultar reportes', 'slug' => 'consultar_reportes', 'modulo' => 'Reportes'],
            ['nombre' => 'Exportar reportes', 'slug' => 'exportar_reportes', 'modulo' => 'Reportes'],

            // Configuración
            ['nombre' => 'Gestionar configuración', 'slug' => 'gestionar_configuracion', 'modulo' => 'Configuración'],
        ];

        foreach ($permisos as $permiso) {
            Permiso::withTrashed()->updateOrCreate(
                ['slug' => $permiso['slug']],
                [
                    ...$permiso,
                    'estado' => true,
                    'deleted_at' => null,
                ]
            );
        }
    }
}
