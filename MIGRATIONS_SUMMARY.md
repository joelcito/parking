# RESUMEN DE MIGRACIONES - SISTEMA DE PARQUEO LARAVEL 13

## Estado de las Migraciones

✅ **Generadas:** 10 migraciones de negocio + tablas técnicas estándar de Laravel

---

## 📋 LISTADO DE MIGRACIONES

### **Tablas Técnicas (Estándar de Laravel 13)**
Ubicadas en las migraciones existentes:
1. `0001_01_01_000000_create_users_table.php` → `users`, `password_reset_tokens`, `sessions`
2. `0001_01_01_000001_create_cache_table.php` → `cache`, `cache_locks`
3. `0001_01_01_000002_create_jobs_table.php` → `jobs`, `job_batches`, `failed_jobs`

### **Tablas de Negocio (Nuevas)**
1. `2026_12_01_000001_create_roles_table.php` → Tabla **roles**
2. `2026_12_01_000002_create_usuarios_table.php` → Tabla **usuarios**
3. `2026_12_01_000003_create_autos_table.php` → Tabla **autos**
4. `2026_12_01_000004_create_pisos_table.php` → Tabla **pisos**
5. `2026_12_01_000005_create_espacios_table.php` → Tabla **espacios**
6. `2026_12_01_000006_create_asignaciones_espacios_table.php` → Tabla **asignaciones_espacios**
7. `2026_12_01_000007_create_tarifarios_table.php` → Tabla **tarifarios**
8. `2026_12_01_000008_create_recepciones_table.php` → Tabla **recepciones**
9. `2026_12_01_000009_create_facturas_table.php` → Tabla **facturas**
10. `2026_12_01_000010_add_audit_foreign_keys.php` → **Claves foráneas de auditoría** para todas las tablas

---

## 🗂️ ESTRUCTURA DETALLADA DE TABLAS

### 1. **roles**
**Propósito:** Definir roles del sistema (Administrador, Operador, Cliente, etc.)

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| nombre | VARCHAR | UNIQUE |
| estado | BOOLEAN | DEFAULT true |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

---

### 2. **usuarios**
**Propósito:** Registrar usuarios del sistema con autenticación y auditoría

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| rol_id | BIGINT | FK→roles (restrictOnDelete) |
| nombres | VARCHAR | - |
| ap_paterno | VARCHAR | NULL |
| ap_materno | VARCHAR | NULL |
| cedula | VARCHAR | NULL, UNIQUE |
| email | VARCHAR | UNIQUE |
| password | VARCHAR | - |
| direccion | VARCHAR | NULL |
| celular | VARCHAR | NULL |
| estado | BOOLEAN | DEFAULT true |
| remember_token | VARCHAR | NULL |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete, circular) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete, circular) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete, circular) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

**Notas:**
- Circular: `usuario_creador_id` etc. referencian a la misma tabla (creadas en migración 010)

---

### 3. **autos**
**Propósito:** Registrar vehículos y motocicletas

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| placa | VARCHAR | UNIQUE |
| tipo | ENUM | 'vehiculo', 'motocicleta' |
| categoria_parqueo | ENUM | 'propietario', 'cliente', 'administrativo' |
| estado | BOOLEAN | DEFAULT true |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

---

### 4. **pisos**
**Propósito:** Definir niveles de estacionamiento

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| nombre | VARCHAR | UNIQUE |
| capacidad | UNSIGNED INT | - |
| estado | BOOLEAN | DEFAULT true |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

---

### 5. **espacios**
**Propósito:** Registrar plazas individuales de parqueo

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| piso_id | BIGINT | FK→pisos (restrictOnDelete) |
| codigo | VARCHAR | - |
| tipo | ENUM | 'vehiculo', 'motocicleta' |
| estado | ENUM | 'disponible' (DEFAULT), 'ocupado', 'mantenimiento', 'inactivo' |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

**Restricciones:**
- UNIQUE(`piso_id`, `codigo`) → no dos espacios con mismo código por piso
- INDEX(`tipo`, `estado`) → búsquedas de disponibilidad

---

### 6. **asignaciones_espacios**
**Propósito:** Registrar historial de ocupación de espacios por vehículos

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| auto_id | BIGINT | FK→autos (restrictOnDelete) |
| espacio_id | BIGINT | FK→espacios (restrictOnDelete) |
| fecha_asignacion | DATETIME | - |
| fecha_fin | DATETIME | NULL |
| estado | BOOLEAN | DEFAULT true (1=activa, 0=finalizada) |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| **auto_activo_id** | BIGINT | VIRTUAL, NULL si no activa |
| **espacio_activo_id** | BIGINT | VIRTUAL, NULL si no activa |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

**Restricciones:**
- UNIQUE(`auto_activo_id`) → máx 1 asignación activa por vehículo
- UNIQUE(`espacio_activo_id`) → máx 1 asignación activa por espacio
- INDEX(`auto_id`, `fecha_asignacion`) → historial por vehículo
- INDEX(`espacio_id`, `fecha_asignacion`) → historial por espacio

**Notas:**
- Las columnas `auto_activo_id` y `espacio_activo_id` son **virtuales** (generadas)
- Contienen el ID solo si `estado=1` y `deleted_at IS NULL`
- Así se impide que un auto/espacio tenga múltiples asignaciones activas, pero el historial se conserva
- El servicio debe cambiar `estado` a `false` cuando se registra `fecha_fin`

---

### 7. **tarifarios**
**Propósito:** Definir rangos de tarifa por tipo de vehículo y duración

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| tipo_vehiculo | ENUM | 'vehiculo', 'motocicleta' |
| desde_minutos | UNSIGNED INT | - |
| hasta_minutos | UNSIGNED INT | - |
| precio | DECIMAL(10,2) | - |
| estado | BOOLEAN | DEFAULT true |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

**Restricciones:**
- CHECK `hasta_minutos >= desde_minutos`
- INDEX(`tipo_vehiculo`) → búsquedas por tipo
- INDEX(`estado`) → búsquedas de tarifas vigentes
- INDEX(`tipo_vehiculo`, `estado`, `desde_minutos`, `hasta_minutos`) → búsqueda de tarifa aplicable

**Notas:**
- MySQL solo valida CHECK en modo STRICT; se recomienda validar en la aplicación
- **NO hay garantía de no superposición:** debe validarse en transacción a nivel de aplicación

---

### 8. **recepciones**
**Propósito:** Registrar entrada y salida de vehículos con tickets

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| fecha_ticket | DATE | NULL |
| numero_ticket | UNSIGNED INT | NULL |
| auto_id | BIGINT | FK→autos (restrictOnDelete) |
| espacio_id | BIGINT | FK→espacios (restrictOnDelete) |
| usuario_recepcion_id | BIGINT | FK→usuarios (restrictOnDelete) |
| fecha_hora_ingreso | DATETIME | - |
| fecha_hora_salida | DATETIME | NULL |
| usuario_salida_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| estado | ENUM | 'activo' (DEFAULT), 'finalizado', 'cancelado' |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

**Restricciones:**
- UNIQUE(`fecha_ticket`, `numero_ticket`) → MySQL permite NULL, así no hay conflicto entre movimientos sin ticket
- INDEX(`auto_id`, `estado`) → búsquedas de movimientos activos por vehículo
- INDEX(`espacio_id`, `estado`) → búsquedas de movimientos activos por espacio
- INDEX(`fecha_hora_ingreso`) → búsquedas por fecha

**Notas:**
- Correlativo diario: `numero_ticket` reinicia en 1 cada día
- Generación concurrente: implementar mediante transacción y bloqueo en el servicio
- `estado` = 'activo' al crear, → 'finalizado' cuando `fecha_hora_salida` y `usuario_salida_id` se registran

---

### 9. **facturas**
**Propósito:** Registrar emisión y pago de facturas por movimientos

| Columna | Tipo | Propiedades |
|---------|------|-----------|
| id | BIGINT | PK, autoincrement |
| recepcion_id | BIGINT | UNIQUE, FK→recepciones (restrictOnDelete) |
| numero | VARCHAR | NULL, UNIQUE |
| nit_cliente | VARCHAR | NULL |
| razon_social_cliente | VARCHAR | NULL |
| tipo_vehiculo | ENUM | 'vehiculo', 'motocicleta' |
| minutos_cobrados | UNSIGNED INT | - |
| desde_minutos | UNSIGNED INT | (valor histórico) |
| hasta_minutos | UNSIGNED INT | (valor histórico) |
| precio_aplicado | DECIMAL(10,2) | (valor histórico) |
| descripcion_tarifa | VARCHAR | NULL (referencia histórica) |
| subtotal | DECIMAL(10,2) | DEFAULT 0 |
| descuento | DECIMAL(10,2) | DEFAULT 0 |
| ticket_perdido | BOOLEAN | DEFAULT false |
| multa_ticket_perdido | DECIMAL(10,2) | DEFAULT 0 |
| monto_total | DECIMAL(10,2) | - |
| metodo_pago | VARCHAR | NULL |
| fecha_emision | DATETIME | - |
| estado | ENUM | 'pendiente', 'pagada', 'anulada' |
| usuario_creador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_modificador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| usuario_eliminador_id | BIGINT | NULL, FK→usuarios (nullOnDelete) |
| created_at | TIMESTAMP | - |
| updated_at | TIMESTAMP | - |
| deleted_at | TIMESTAMP | NULL (SoftDelete) |

**Restricciones:**
- UNIQUE(`recepcion_id`) → 1:1 con recepciones
- INDEX(`estado`) → búsquedas de pendientes vs. pagadas
- INDEX(`fecha_emision`) → búsquedas por período

**Notas:**
- Histórico: `desde_minutos`, `hasta_minutos`, `precio_aplicado`, `descripcion_tarifa` guardan datos de la tarifa aplicada (copia)
- Así si el tarifario cambia, la factura mantiene el cobro original
- `numero` NULL hasta que se emite formalmente (proceso de facturación)

---

### 10. **Claves Foráneas de Auditoría** (Migración `2026_12_01_000010`)
**Propósito:** Agregar FKs de auditoría a todas las tablas (evita dependencias circulares)

Aplica a todas las tablas: `roles`, `usuarios`, `autos`, `pisos`, `espacios`, `asignaciones_espacios`, `tarifarios`, `recepciones`, `facturas`.

Cada tabla recibe 3 FK con `nullOnDelete()`:
- `usuario_creador_id` → `usuarios.id`
- `usuario_modificador_id` → `usuarios.id`
- `usuario_eliminador_id` → `usuarios.id`

También se agregan índices para acelerar búsquedas de auditoría.

---

## 🔗 RELACIONES IMPLEMENTADAS

### Relaciones 1:N
1. **roles 1:N usuarios**
   - `usuarios.rol_id` → `roles.id` (restrictOnDelete)
   - Un rol tiene múltiples usuarios, se protege historial de roles

2. **pisos 1:N espacios**
   - `espacios.piso_id` → `pisos.id` (restrictOnDelete)
   - Un piso contiene múltiples espacios, se protege historial

3. **autos 1:N asignaciones_espacios**
   - `asignaciones_espacios.auto_id` → `autos.id` (restrictOnDelete)
   - Un vehículo tiene múltiples asignaciones históricas

4. **espacios 1:N asignaciones_espacios**
   - `asignaciones_espacios.espacio_id` → `espacios.id` (restrictOnDelete)
   - Un espacio registra múltiples ocupaciones históricas

5. **autos 1:N recepciones**
   - `recepciones.auto_id` → `autos.id` (restrictOnDelete)
   - Un vehículo tiene múltiples movimientos

6. **espacios 1:N recepciones**
   - `recepciones.espacio_id` → `espacios.id` (restrictOnDelete)
   - Un espacio registra múltiples movimientos

7. **usuarios 1:N recepciones** (como responsable ingreso)
   - `recepciones.usuario_recepcion_id` → `usuarios.id` (restrictOnDelete)
   - Un usuario registra múltiples ingresos

8. **usuarios 1:N recepciones** (como responsable salida)
   - `recepciones.usuario_salida_id` → `usuarios.id` (nullOnDelete)
   - Un usuario registra múltiples salidas (opcional)

### Relaciones 1:1
9. **recepciones 1:1 facturas**
   - `facturas.recepcion_id` → `recepciones.id` (restrictOnDelete, UNIQUE)
   - Un movimiento genera máximo una factura

### Relaciones de Auditoría (Todas :N a usuarios)
- Cada tabla de negocio refiere a `usuarios` vía `usuario_creador_id`, `usuario_modificador_id`, `usuario_eliminador_id` (nullOnDelete)
- Permite rastrear quién creó/modificó/eliminó cada registro

---

## 🛡️ RESTRICCIONES Y VALIDACIONES

### Restricciones Únicas (UNIQUE)
| Tabla | Columna(s) | Propósito |
|-------|-----------|----------|
| roles | nombre | Un rol no se puede duplicar |
| usuarios | email | Email único para autenticación |
| usuarios | cedula | Cédula única (opcional) |
| autos | placa | Placa única de vehículo |
| pisos | nombre | Nombre único de piso |
| espacios | (piso_id, codigo) | Código único por piso |
| recepciones | (fecha_ticket, numero_ticket) | Ticket único por día |
| facturas | numero | Número de factura único |
| facturas | recepcion_id | 1:1 con recepciones |
| asignaciones_espacios | auto_activo_id | Máx 1 asignación activa por auto |
| asignaciones_espacios | espacio_activo_id | Máx 1 asignación activa por espacio |

### Restricciones CHECK
| Tabla | Restricción | Propósito |
|-------|------------|----------|
| tarifarios | `hasta_minutos >= desde_minutos` | Validar rango correcto |

### Enumerados (ENUM)
| Tabla | Columna | Valores |
|-------|--------|--------|
| autos | tipo | 'vehiculo', 'motocicleta' |
| autos | categoria_parqueo | 'propietario', 'cliente', 'administrativo' |
| espacios | tipo | 'vehiculo', 'motocicleta' |
| espacios | estado | 'disponible', 'ocupado', 'mantenimiento', 'inactivo' |
| tarifarios | tipo_vehiculo | 'vehiculo', 'motocicleta' |
| recepciones | estado | 'activo', 'finalizado', 'cancelado' |
| facturas | tipo_vehiculo | 'vehiculo', 'motocicleta' |
| facturas | estado | 'pendiente', 'pagada', 'anulada' |

### Soft Deletes
Todas las tablas de negocio incluyen:
- `deleted_at` TIMESTAMP NULL
- Permite eliminar lógicamente registros sin perder historial

---

## 📊 ÍNDICES IMPLEMENTADOS

### Índices Compuestos
| Tabla | Índice | Propósito |
|-------|--------|----------|
| espacios | (tipo, estado) | Búsqueda de espacios disponibles |
| tarifarios | (tipo_vehiculo, estado, desde_minutos, hasta_minutos) | Búsqueda eficiente de tarifa aplicable |
| recepciones | (auto_id, estado) | Movimientos activos por vehículo |
| recepciones | (espacio_id, estado) | Movimientos activos por espacio |
| asignaciones_espacios | (auto_id, fecha_asignacion) | Historial de asignaciones por vehículo |
| asignaciones_espacios | (espacio_id, fecha_asignacion) | Historial de asignaciones por espacio |

### Índices Simples
| Tabla | Columna | Propósito |
|-------|--------|----------|
| tarifarios | tipo_vehiculo | Búsquedas por tipo |
| tarifarios | estado | Búsquedas de tarifas vigentes |
| recepciones | fecha_hora_ingreso | Búsquedas por fecha/hora |
| facturas | estado | Búsquedas de facturas pendientes vs pagadas |
| facturas | fecha_emision | Búsquedas por período de facturación |
| Todas | usuario_creador_id, usuario_modificador_id, usuario_eliminador_id | Rastreo de auditoría |

---

## ⚠️ CONSIDERACIONES IMPORTANTES

### 1. Dependencias Circulares Resueltas
- `usuarios.usuario_creador_id` refiere a `usuarios.id` → creada en migración 010 (`add_audit_foreign_keys.php`)
- Primero se crea `usuarios` sin la FK, luego se agrega en la migración 010

### 2. Asignaciones Activas (Columnas Virtuales)
- `asignaciones_espacios.auto_activo_id` y `espacio_activo_id` son **generadas virtualmente**
- Contienen valor solo si `estado=1` y `deleted_at IS NULL`
- Índices únicos sobre estas columnas previenen múltiples asignaciones activas
- **Requisito:** El servicio debe establecer `estado=false` al registrar `fecha_fin`

### 3. Correlativo Diario de Tickets
- `recepciones.numero_ticket` reinicia cada día (`fecha_ticket` cambia)
- **NO se implementa con tabla de contadores**
- Usar **transacción y bloqueo** en el servicio para generar números únicos concurrentes
- Ejemplo: `SELECT MAX(numero_ticket) + 1 FROM recepciones WHERE fecha_ticket = CURDATE()`

### 4. Validaciones de Tarifa
- Rangos NO pueden superponerse → validar en la aplicación (no hay índice que lo garantice)
- Usar transacción con bloqueo al insertar/actualizar tarifarios

### 5. Tablas Técnicas Estándar
- Migraciones `0001_01_01_*` creadas por Laravel 13
- NO sobrescribidas; se mantienen como están
- `sessions.user_id` → NO tiene FK (permite usarse con `users` o `usuarios`)

### 6. Histórico en Facturas
- Columnas `desde_minutos`, `hasta_minutos`, `precio_aplicado`, `descripcion_tarifa` guardan datos históricos
- Si el tarifario se modifica, las facturas ya emitidas conservan el cobro original

---

## 🚀 ORDEN DE EJECUCIÓN

Siempre ejecutar en este orden (Laravel `migrate` respeta el timestamp):

```
1. Migraciones estándar de Laravel 13 (si aún no existen)
   └─ 0001_01_01_000000_create_users_table.php
   └─ 0001_01_01_000001_create_cache_table.php
   └─ 0001_01_01_000002_create_jobs_table.php

2. Migraciones de negocio (secuencia de FKs)
   └─ 2026_12_01_000001_create_roles_table.php
   └─ 2026_12_01_000002_create_usuarios_table.php
   └─ 2026_12_01_000003_create_autos_table.php
   └─ 2026_12_01_000004_create_pisos_table.php
   └─ 2026_12_01_000005_create_espacios_table.php
   └─ 2026_12_01_000006_create_asignaciones_espacios_table.php
   └─ 2026_12_01_000007_create_tarifarios_table.php
   └─ 2026_12_01_000008_create_recepciones_table.php
   └─ 2026_12_01_000009_create_facturas_table.php
   └─ 2026_12_01_000010_add_audit_foreign_keys.php  ← Claves de auditoría (último!)
```

---

## 📝 COMANDOS ARTISAN EQUIVALENTES

Si se hubieran generado con `make:migration`, serían:

```bash
# Migraciones de negocio (orden importa)
php artisan make:migration create_roles_table --create=roles
php artisan make:migration create_usuarios_table --create=usuarios
php artisan make:migration create_autos_table --create=autos
php artisan make:migration create_pisos_table --create=pisos
php artisan make:migration create_espacios_table --create=espacios
php artisan make:migration create_asignaciones_espacios_table --create=asignaciones_espacios
php artisan make:migration create_tarifarios_table --create=tarifarios
php artisan make:migration create_recepciones_table --create=recepciones
php artisan make:migration create_facturas_table --create=facturas
php artisan make:migration add_audit_foreign_keys  # table migration (sin --create)
```

---

## ✅ CHECKLIST DE REVISIÓN

- [x] Todas las 9 tablas de negocio creadas con columnas completas
- [x] Tipos de datos correctos (ENUM, DECIMAL(10,2), UNSIGNED INT, etc.)
- [x] Restricciones UNIQUE en todas las partes requeridas
- [x] Claves foráneas de negocio con `restrictOnDelete()`
- [x] Claves foráneas de auditoría con `nullOnDelete()`
- [x] Dependencias circulares resueltas (FK de auditoría en migración 010)
- [x] Columnas virtuales para asignaciones activas con índices únicos
- [x] Soft deletes en todas las tablas de negocio
- [x] Timestamps (`created_at`, `updated_at`) en todas las tablas
- [x] Comentarios descriptivos en tablas y columnas
- [x] Estados por defecto correctos (ej: `recepciones.estado='activo'`)
- [x] Índices compuestos e individuales según especificación
- [x] Restricción CHECK para rangos de tarifario
- [x] Tablas técnicas de Laravel 13 preservadas

---

## 📋 NOTAS PARA IMPLEMENTACIÓN

1. **Servicios de Negocio:** Crear servicios para:
   - Generación de números de ticket (con transacción y bloqueo)
   - Validación de rangos de tarifario sin superposición
   - Cambio de `asignaciones_espacios.estado` al registrar `fecha_fin`
   - Cálculo de facturas (subtotal, descuento, multa, total)

2. **Modelos Eloquent:** Crear modelos con:
   - Relationships 1:N y 1:1 según especificación
   - Accessors/Mutators si es necesario
   - Scopes para consultas comunes

3. **Validaciones:** Implementar en:
   - Form requests (validación de entrada)
   - Model observers (pre-insert/pre-update)
   - Transacciones (operaciones críticas)

4. **Reportes:** Crear vistas con:
   - Histórico de asignaciones por piso/vehículo
   - Facturas pendientes/pagadas por período
   - Ocupación de espacios por piso
   - Ingresos por categoría de vehículo

---

**Generadas:** 2026-12-01
**Base de datos:** MySQL (Compatible con Laravel 13)
**PHP:** 8.4+
