<?php

return [
    
'navigation' => [
    'OPERACIONES' => [
        'recepcion' => 'Recepción',
        'cobros' => 'Cobros y salidas',
        'cajas' => 'Cajas',
       // 'historial' => 'Historial de parqueo',
        'facturas' => 'Facturación',
    ],
    'ESTACIONAMIENTO' => [
        'pisos' => 'Pisos y lugares',
        'barreras' => 'Control de barreras',
        'tarifario' => 'Tarifario',
    ],
    'ADMINISTRACIÓN' => [
        // 'personas' => 'Personas',
        // 'autos' => 'Vehículos',
        //'asignaciones' => 'Asignaciones permanentes',
        'usuarios' => 'Usuarios',
        'roles' => 'Roles y permisos',
        'reportes' => 'Reportes',
        'configuracion' => 'Configuración',
        'configuracion-cobro' => 'Configuración de cobro',
    ],
],

    'navigation' => [
        'OPERACIONES' => [
            'recepcion' => 'Recepción',
            'cobros' => 'Cobros y salidas',
            'cajas' => 'Cajas',
           // 'historial' => 'Historial de parqueo',
            'facturas' => 'Facturación',
        ],
        'ESTACIONAMIENTO' => [
            'pisos' => 'Pisos y lugares',
            'barreras' => 'Control de barreras',
            'tarifario' => 'Tarifario',
        ],
        'ADMINISTRACIÓN' => [
           // 'personas' => 'Personas',
          //  'autos' => 'Vehículos',
          //  'asignaciones' => 'Asignaciones permanentes',
            'usuarios' => 'Usuarios',
            'roles' => 'Roles y permisos',
            'reportes' => 'Reportes',
            'configuracion' => 'Configuración',
            'configuracion-cobro' => 'Configuración de cobro',
            'sucursal' => 'Sucursales',
            'sincronizacion' => 'Sincronización SIAT',
        ],
    ],

    'permissions' => [
        'recepcion' => 'ver_panel',
        'cobros' => 'cobrar_servicios',
        'cajas' => 'abrir_caja',
        'historial' => 'consultar_historial',
        'facturas' => 'emitir_facturas',
        'pisos' => 'gestionar_pisos',
        'barreras' => 'abrir_barreras',
        'tarifario' => 'gestionar_tarifas',
        'personas' => 'gestionar_personas',
        'autos' => 'gestionar_autos',
        //'asignaciones' => 'gestionar_asignaciones',
        'usuarios' => 'gestionar_usuarios',
        'roles' => 'gestionar_roles',
        'reportes' => 'consultar_reportes',
        'configuracion' => 'gestionar_configuracion',
        'configuracion-cobro' => 'gestionar_configuracion',
        'sucursal' => 'gestionar_configuracion',
        'sincronizacion' => 'gestionar_configuracion',
    ],

    'icons' => [
        'recepcion' => 'grid',
        'cobros' => 'wallet',
        'cajas' => 'receipt',
        'historial' => 'clock',
        'facturas' => 'receipt',
        'pisos' => 'layers',
        'barreras' => 'barrier',
        'tarifario' => 'wallet',
        'personas' => 'users',
        'autos' => 'car',
        'asignaciones' => 'map-pin',
        'usuarios' => 'users',
        'roles' => 'shield',
        'reportes' => 'chart',
        'configuracion' => 'settings',
        'configuracion-cobro' => 'settings',
        'sincronizacion' => 'settings',
    ],

];
