INSERT INTO `roles` (`id`, `nombre`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Administrador', 1, NULL, NULL, NULL, '2026-12-02 07:24:15', '2026-12-02 07:24:15', NULL),
(2, 'Supervisor', 1, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 'Recepcionista', 1, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'Cajero', 1, NULL, NULL, NULL, NULL, NULL, NULL);

INSERT INTO `usuarios` (`id`, `rol_id`, `nombres`, `ap_paterno`, `ap_materno`, `cedula`, `email`, `password`, `direccion`, `celular`, `estado`, `remember_token`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'Administrador', 'Sistema', NULL, '78888', 'admin@parqueo.demo', '$2y$12$29aOCOcnalSd6GZp0lO3t.xhHwdi02oFHX65IAPA3RvkCgxNdsuqu', NULL, '78412', 1, NULL, NULL, 1, NULL, '2026-12-02 07:24:16', '2026-12-02 08:05:35', NULL),
(2, 4, 'cajero', 'cajeroap', 'cajeroam', '123456789', 'cajero@gmail.com', '$2y$12$lBY9dyfiN8efzOVr/uAKfuErZzM84/6g7geGZaOnoRLHgbxMo8teK', NULL, '784512', 1, NULL, 1, NULL, NULL, '2026-12-05 07:01:56', '2026-12-05 07:01:56', NULL);

INSERT INTO `permisos` (`id`, `nombre`, `slug`, `modulo`, `descripcion`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Ver panel principal', 'ver_panel', 'Panel', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(2, 'Registrar ingresos', 'registrar_ingresos', 'Recepción', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(3, 'Registrar salidas', 'registrar_salidas', 'Recepción', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(4, 'Consultar disponibilidad', 'consultar_disponibilidad', 'Recepción', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(5, 'Gestionar pisos', 'gestionar_pisos', 'Pisos y espacios', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(6, 'Gestionar espacios', 'gestionar_espacios', 'Pisos y espacios', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(7, 'Generar tickets', 'generar_tickets', 'Tickets', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(8, 'Consultar tickets', 'consultar_tickets', 'Tickets', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(9, 'Imprimir tickets', 'imprimir_tickets', 'Tickets', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(10, 'Cobrar servicios', 'cobrar_servicios', 'Cobros', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(11, 'Emitir facturas', 'emitir_facturas', 'Cobros', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(12, 'Abrir caja', 'abrir_caja', 'Caja', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(13, 'Registrar movimientos de caja', 'registrar_movimientos_caja', 'Caja', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(14, 'Cerrar caja', 'cerrar_caja', 'Caja', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(15, 'Gestionar tarifas', 'gestionar_tarifas', 'Tarifas', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(16, 'Abrir barreras', 'abrir_barreras', 'Barreras', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(17, 'Consultar aperturas', 'consultar_aperturas', 'Barreras', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(18, 'Gestionar usuarios', 'gestionar_usuarios', 'Usuarios', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(19, 'Gestionar roles', 'gestionar_roles', 'Roles y permisos', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(20, 'Gestionar permisos', 'gestionar_permisos', 'Roles y permisos', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(21, 'Consultar historial', 'consultar_historial', 'Historial', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(22, 'Exportar registros', 'exportar_registros', 'Historial', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(23, 'Consultar reportes', 'consultar_reportes', 'Reportes', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(24, 'Exportar reportes', 'exportar_reportes', 'Reportes', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(25, 'Gestionar configuración', 'gestionar_configuracion', 'Configuración', NULL, 1, NULL, NULL, NULL, '2026-12-02 08:36:48', '2026-12-02 08:36:48', NULL),
(26, 'Gestionar personas', 'gestionar_personas', 'Personas', NULL, 1, NULL, NULL, NULL, '2026-12-05 08:44:16', '2026-12-05 08:44:16', NULL),
(27, 'Gestionar vehículos', 'gestionar_autos', 'Vehículos', NULL, 1, NULL, NULL, NULL, '2026-12-05 08:44:16', '2026-12-05 08:44:16', NULL),
(28, 'Gestionar asignaciones permanentes', 'gestionar_asignaciones', 'Asignaciones', NULL, 1, NULL, NULL, NULL, '2026-12-05 08:44:16', '2026-12-05 08:44:16', NULL);

INSERT INTO `rol_permiso` (`id`, `rol_id`, `permiso_id`, `usuario_asignador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(2, 1, 2, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(3, 1, 3, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(4, 1, 4, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(5, 1, 5, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(6, 1, 6, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(7, 1, 7, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(8, 1, 8, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(9, 1, 9, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(10, 1, 10, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(11, 1, 11, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(12, 1, 12, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(13, 1, 13, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(14, 1, 14, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(15, 1, 15, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(16, 1, 16, NULL, '2026-12-02 08:36:54', '2026-12-02 08:39:08', '2026-12-02 08:39:08'),
(17, 1, 17, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(18, 1, 18, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(19, 1, 19, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(20, 1, 20, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(21, 1, 21, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(22, 1, 22, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(23, 1, 23, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(24, 1, 24, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(25, 1, 25, NULL, '2026-12-02 08:36:54', '2026-12-02 08:36:54', NULL),
(26, 1, 16, 1, '2026-12-02 08:40:45', '2026-12-02 08:40:45', NULL),
(27, 4, 1, 1, '2026-12-05 07:04:22', '2026-12-05 07:04:22', NULL),
(28, 4, 10, 1, '2026-12-05 07:04:22', '2026-12-05 07:04:22', NULL),
(29, 4, 11, 1, '2026-12-05 07:04:22', '2026-12-05 07:04:22', NULL),
(30, 4, 12, 1, '2026-12-05 07:04:22', '2026-12-05 07:06:23', '2026-12-05 07:06:23'),
(31, 4, 13, 1, '2026-12-05 07:04:22', '2026-12-05 07:06:23', '2026-12-05 07:06:23'),
(32, 4, 14, 1, '2026-12-05 07:04:22', '2026-12-05 07:06:23', '2026-12-05 07:06:23'),
(33, 4, 25, 1, '2026-12-05 07:04:22', '2026-12-05 07:04:22', NULL),
(34, 1, 26, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(35, 1, 27, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(36, 1, 28, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(37, 2, 1, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(38, 2, 2, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(39, 2, 3, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(40, 2, 4, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(41, 2, 5, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(42, 2, 6, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(43, 2, 7, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(44, 2, 8, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(45, 2, 9, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(46, 2, 10, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(47, 2, 11, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(48, 2, 12, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(49, 2, 13, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(50, 2, 14, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(51, 2, 16, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(52, 2, 17, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(53, 2, 21, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(54, 2, 23, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(55, 2, 24, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(56, 3, 1, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(57, 3, 2, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(58, 3, 3, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(59, 3, 4, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(60, 3, 7, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(61, 3, 8, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(62, 3, 9, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(63, 3, 16, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(64, 4, 3, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(65, 4, 7, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(66, 4, 8, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(67, 4, 12, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(68, 4, 13, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL),
(69, 4, 14, NULL, '2026-12-05 08:44:20', '2026-12-05 08:44:20', NULL);

INSERT INTO `personas` (`id`, `nombres`, `apellidos`, `documento_identidad`, `telefono`, `tipo_persona`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'juan', 'garci', '7784512', '78874512', 'propietario', 1, 1, 1, NULL, '2026-12-05 09:07:28', '2026-12-05 09:08:50', NULL),
(2, 'juan', 'dir', '784512', '8754213', 'administrativo', 1, 1, NULL, NULL, '2026-12-05 23:27:32', '2026-12-05 23:27:32', NULL);

INSERT INTO `autos` (`id`, `persona_id`, `placa`, `tipo`, `categoria_parqueo`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, NULL, '1414', 'vehiculo', 'cliente', 1, 1, NULL, NULL, '2026-12-04 09:14:58', '2026-12-04 09:14:58', NULL),
(2, 1, '4567899', 'vehiculo', 'propietario', 1, 1, 1, NULL, '2026-12-05 09:28:58', '2026-12-05 09:41:25', NULL),
(3, 1, '784512', 'vehiculo', 'propietario', 1, 1, NULL, NULL, '2026-12-05 09:40:34', '2026-12-05 09:40:34', NULL),
(9, NULL, '999999', 'motocicleta', 'cliente', 1, 1, NULL, NULL, '2026-12-05 11:27:23', '2026-12-05 11:27:23', NULL),
(10, NULL, '777777', 'vehiculo', 'cliente', 1, 1, NULL, NULL, '2026-12-05 11:34:18', '2026-12-05 11:34:18', NULL),
(11, NULL, '333333', 'vehiculo', 'cliente', 1, 1, NULL, NULL, '2026-12-05 11:48:09', '2026-12-05 11:48:09', NULL),
(13, NULL, '555555', 'vehiculo', 'cliente', 1, 1, NULL, NULL, '2026-12-05 11:50:23', '2026-12-05 11:50:23', NULL),
(14, 2, '121212', 'vehiculo', 'administrativo', 1, 1, NULL, NULL, '2026-12-05 23:28:12', '2026-12-05 23:28:12', NULL),
(17, NULL, '963225874', 'vehiculo', 'cliente', 1, 1, NULL, NULL, '2026-12-05 23:59:55', '2026-12-05 23:59:55', NULL),
(18, NULL, '788554554', 'motocicleta', 'cliente', 1, 1, NULL, NULL, '2026-12-06 05:33:44', '2026-12-06 05:33:44', NULL),
(19, NULL, '124578', 'vehiculo', 'propietario', 1, 1, NULL, NULL, '2026-12-06 06:50:04', '2026-12-06 06:50:04', NULL);

INSERT INTO `pisos` (`id`, `nombre`, `capacidad`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Piso 1', 10, 1, 1, 1, NULL, '2026-12-03 08:02:48', '2026-12-05 11:49:29', NULL),
(2, 'Piso 2', 8, 1, 1, NULL, NULL, '2026-12-03 08:15:30', '2026-12-03 08:15:30', NULL),
(3, 'Piso 3', 6, 1, 1, 1, NULL, '2026-12-05 23:24:01', '2026-12-05 23:25:31', NULL);

INSERT INTO `espacios` (`id`, `piso_id`, `codigo`, `propietario_nombre`, `placa_reservada`, `tipo`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'A-01', NULL, NULL, 'vehiculo', 'ocupado', 1, 1, NULL, '2026-12-03 08:10:10', '2026-12-04 09:14:58', NULL),
(2, 1, 'A-02', NULL, NULL, 'motocicleta', 'ocupado', 1, 1, NULL, '2026-12-03 08:10:25', '2026-12-05 11:27:23', NULL),
(3, 1, 'A-03', NULL, NULL, 'vehiculo', 'ocupado', 1, 1, NULL, '2026-12-03 08:10:35', '2026-12-05 10:49:35', NULL),
(4, 1, 'A-04', 'plllo', '1234321', 'vehiculo', 'ocupado', 1, 1, NULL, '2026-12-05 10:15:50', '2026-12-06 06:50:04', NULL),
(5, 1, 'A-05', NULL, NULL, 'vehiculo', 'ocupado', 1, 1, NULL, '2026-12-05 11:30:54', '2026-12-05 11:34:18', NULL),
(6, 1, 'A-06', NULL, NULL, 'vehiculo', 'ocupado', 1, 1, NULL, '2026-12-05 11:47:58', '2026-12-05 11:48:09', NULL),
(7, 1, 'A-07', NULL, NULL, 'vehiculo', 'ocupado', 1, 1, NULL, '2026-12-05 11:49:36', '2026-12-05 11:50:23', NULL),
(8, 3, 'C-01', NULL, NULL, 'vehiculo', 'disponible', 1, NULL, NULL, '2026-12-05 23:24:26', '2026-12-05 23:24:26', NULL),
(9, 3, 'C-02', NULL, NULL, 'motocicleta', 'ocupado', 1, 1, NULL, '2026-12-05 23:24:40', '2026-12-06 05:33:44', NULL),
(10, 1, 'A-08', 'juanu', '2345', 'vehiculo', 'reservado', 1, 1, NULL, '2026-12-06 05:47:41', '2026-12-06 06:01:09', NULL);

INSERT INTO `asignaciones_espacios` (`id`, `auto_id`, `espacio_id`, `fecha_asignacion`, `fecha_fin`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, '2026-12-04 05:14:58', NULL, 1, 1, NULL, NULL, '2026-12-04 09:14:58', '2026-12-04 09:14:58', NULL),
(2, 2, 3, '2026-12-05 05:53:04', '2026-12-05 06:05:47', 0, 1, 1, NULL, '2026-12-05 09:53:04', '2026-12-05 10:05:47', NULL),
(3, 2, 3, '2026-12-05 06:12:18', '2026-12-05 06:16:01', 0, 1, 1, NULL, '2026-12-05 10:12:18', '2026-12-05 10:16:01', NULL),
(4, 2, 4, '2026-12-05 06:16:01', '2026-12-05 19:29:33', 0, 1, 1, NULL, '2026-12-05 10:16:01', '2026-12-05 23:29:33', NULL),
(5, 3, 3, '2026-12-05 06:31:48', NULL, 1, 1, NULL, NULL, '2026-12-05 10:31:48', '2026-12-05 10:31:48', NULL),
(6, 9, 2, '2026-12-05 07:27:23', NULL, 1, 1, NULL, NULL, '2026-12-05 11:27:23', '2026-12-05 11:27:23', NULL),
(7, 10, 5, '2026-12-05 07:34:18', NULL, 1, 1, NULL, NULL, '2026-12-05 11:34:18', '2026-12-05 11:34:18', NULL),
(8, 11, 6, '2026-12-05 07:48:09', NULL, 1, 1, NULL, NULL, '2026-12-05 11:48:09', '2026-12-05 11:48:09', NULL),
(9, 13, 7, '2026-12-05 07:50:23', NULL, 1, 1, NULL, NULL, '2026-12-05 11:50:23', '2026-12-05 11:50:23', NULL),
(10, 14, 8, '2026-12-05 19:29:16', '2026-12-05 19:29:56', 0, 1, 1, NULL, '2026-12-05 23:29:16', '2026-12-05 23:29:56', NULL),
(11, 14, 8, '2026-12-05 19:30:17', NULL, 1, 1, NULL, NULL, '2026-12-05 23:30:17', '2026-12-05 23:30:17', NULL),
(12, 17, 4, '2026-12-05 19:59:55', '2026-12-05 21:56:55', 0, 1, 1, NULL, '2026-12-05 23:59:55', '2026-12-06 01:56:55', NULL),
(13, 18, 9, '2026-12-06 01:33:44', NULL, 1, 1, NULL, NULL, '2026-12-06 05:33:44', '2026-12-06 05:33:44', NULL);

INSERT INTO `configuraciones_cobro` (`id`, `tipo_vehiculo`, `minutos_tolerancia`, `modalidad_cobro`, `minutos_fraccion`, `tarifa_diaria`, `recargo_ticket_extraviado`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'vehiculo', 6, 'hora', 60, 40.00, 50.00, 1, 1, 1, NULL, '2026-12-03 07:19:30', '2026-12-06 00:45:41', NULL);

INSERT INTO `configuracion_parqueos` (`id`, `nombre_comercial`, `identificacion_fiscal`, `direccion`, `moneda`, `simbolo_moneda`, `hora_apertura`, `hora_cierre`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `created_at`, `updated_at`) VALUES
(1, 'parqueo central', '1024578', 'av. manco kacap', 'BOB', 'Bs', '08:00:00', '09:00:00', 1, 1, 1, '2026-12-04 08:13:31', '2026-12-04 08:14:27');

INSERT INTO `recepciones` (`id`, `fecha_ticket`, `numero_ticket`, `auto_id`, `espacio_id`, `usuario_recepcion_id`, `fecha_hora_ingreso`, `fecha_hora_salida`, `usuario_salida_id`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '2026-12-04', 1, 1, 1, 1, '2026-12-04 05:14:58', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-04 09:14:58', '2026-12-04 09:14:58', NULL),
(2, '2026-12-05', 1, 3, 3, 1, '2026-12-05 06:49:35', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-05 10:49:35', '2026-12-05 10:49:35', NULL),
(3, '2026-12-05', 2, 9, 2, 1, '2026-12-05 07:27:23', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-05 11:27:23', '2026-12-05 11:27:23', NULL),
(4, '2026-12-05', 3, 10, 5, 1, '2026-12-05 07:34:18', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-05 11:34:18', '2026-12-05 11:34:18', NULL),
(5, '2026-12-05', 4, 11, 6, 1, '2026-12-05 07:48:09', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-05 11:48:09', '2026-12-05 11:48:09', NULL),
(6, '2026-12-05', 5, 13, 7, 1, '2026-12-05 07:50:23', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-05 11:50:23', '2026-12-05 11:50:23', NULL),
(7, '2026-12-05', 6, 17, 4, 1, '2026-12-05 19:59:55', '2026-12-05 21:56:55', 1, 'finalizado', 1, 1, NULL, '2026-12-05 23:59:55', '2026-12-06 01:56:55', NULL),
(8, '2026-12-06', 1, 18, 9, 1, '2026-12-06 01:33:44', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-06 05:33:44', '2026-12-06 05:33:44', NULL),
(9, '2026-12-06', 2, 19, 4, 1, '2026-12-06 02:50:04', NULL, NULL, 'activo', 1, NULL, NULL, '2026-12-06 06:50:04', '2026-12-06 06:50:04', NULL);

INSERT INTO `facturas` (`id`, `recepcion_id`, `numero`, `nit_cliente`, `razon_social_cliente`, `tipo_vehiculo`, `minutos_cobrados`, `desde_minutos`, `hasta_minutos`, `precio_aplicado`, `descripcion_tarifa`, `subtotal`, `descuento`, `ticket_perdido`, `multa_ticket_perdido`, `monto_total`, `metodo_pago`, `fecha_emision`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 7, NULL, '784512', 'flores', 'vehiculo', 117, 61, 180, 15.00, 'Tiempo restante 117 minutos, tarifa 61-180 minutos: Bs 15.00', 15.00, 0.00, 1, 50.00, 65.00, 'efectivo', '2026-12-05 21:56:55', 'pagada', 1, NULL, NULL, '2026-12-06 01:56:55', '2026-12-06 01:56:55', NULL);

INSERT INTO `secuencias_tickets` (`id`, `fecha`, `ultimo_numero`, `created_at`, `updated_at`) VALUES
(1, '2026-12-05', 6, '2026-12-05 11:27:23', '2026-12-05 23:59:55'),
(6, '2026-12-06', 2, '2026-12-06 05:33:44', '2026-12-06 06:50:04');

INSERT INTO `tarifarios` (`id`, `tipo_vehiculo`, `desde_minutos`, `hasta_minutos`, `precio`, `estado`, `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'vehiculo', 0, 30, 5.00, 1, 1, 1, NULL, '2026-12-03 07:31:45', '2026-12-05 23:20:59', NULL),
(2, 'vehiculo', 31, 60, 7.00, 1, 1, 1, NULL, '2026-12-03 07:35:45', '2026-12-05 23:20:54', NULL),
(3, 'vehiculo', 61, 180, 15.00, 1, 1, 1, NULL, '2026-12-06 00:32:12', '2026-12-06 01:48:46', NULL),
(4, 'vehiculo', 181, 300, 25.00, 1, 1, NULL, NULL, '2026-12-06 01:49:00', '2026-12-06 01:49:00', NULL),
(5, 'vehiculo', 301, 600, 30.00, 1, 1, NULL, NULL, '2026-12-06 01:49:15', '2026-12-06 01:49:15', NULL),
(6, 'vehiculo', 901, 1439, 40.00, 1, 1, NULL, NULL, '2026-12-06 01:49:33', '2026-12-06 01:49:33', NULL);
