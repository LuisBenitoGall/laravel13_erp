## Purpose

Catálogo global de unidades Admin (`Unit`): CRUD bajo Configuración / Unidades
al estilo monedas (ServerTable + modales), seeder desde datos v1, sin tenancy
por company.

## Requirements

### Requirement: Catálogo global Unit
El sistema SHALL persistir unidades como catálogo global sin `company_id`, con
soft delete y status Active/Inactive (columna string + enum PHP). Unit SHALL
incluir name (único entre no soft-deleted), slug y symbol nullable (max 4).
SHALL NOT persistir `translations`.

#### Scenario: Sin tenancy
- **WHEN** se consulta el catálogo desde dos companies distintas
- **THEN** se ven los mismos registros globales

### Requirement: Flag is_default único en Units
El catálogo `units` SHALL incluir un boolean `is_default`. En todo el
catálogo SHALL haber como máximo una Unit con `is_default=true`. Esa
Unit SHALL servir de UoM de venta global cuando un producto no tiene
preferida. El seeder/migración de datos SHALL dejar marcada como default
la Unit de piezas/unidades del catálogo v1 (slug `unidad`). La UI Admin
para cambiar el flag SHALL NOT formar parte de este change.

#### Scenario: Una sola default
- **WHEN** se marca una Unit como default
- **THEN** cualquier otra pierde `is_default` y solo esa queda true

#### Scenario: Seed unidad
- **WHEN** se aplica la migración/seed de este change sobre datos v1
- **THEN** la Unit slug `unidad` queda con `is_default=true`

### Requirement: CRUD Admin Configuración / Unidades
El sistema SHALL exponer bajo Configuración → Unidades un Index ServerTable con
Acciones (toggle status, Edit, Delete confirm) y Create/Edit por modal. Index
SHALL NOT mostrar columna Estado textual si existe toggle en Acciones.
Autorización vía Functionality `units` y permisos `units.*`. El acceso al Index
SHALL exigir `units.view`.

#### Scenario: Usuario autorizado abre Unidades
- **WHEN** un usuario con `units.view` (o Super Admin) abre Configuración →
  Unidades
- **THEN** ve el Index ServerTable de units

#### Scenario: Sin permiso view
- **WHEN** un usuario sin `units.view` y sin Super Admin fuerza la URL del
  Index
- **THEN** recibe 403

#### Scenario: Toggle status
- **WHEN** el usuario autorizado confirma el toggle de status en Acciones
- **THEN** el registro pasa entre Active e Inactive y el listado refleja el cambio

### Requirement: Default Active-first en Index Unidades
El endpoint `table` de units SHALL, cuando el cliente no envía sorts, ordenar
Active antes que Inactive y, como criterio secundario, por `name`. SHALL NOT
prefijar Active-first cuando el cliente envía sorts.

#### Scenario: Unidades sin sort del cliente
- **WHEN** se solicita el `table` de units sin sorts
- **THEN** aparecen primero los Active y, dentro de cada grupo de status, por name

#### Scenario: Unidades con sort del cliente
- **WHEN** el cliente envía un sort
- **THEN** se aplica ese sort sin prefijo Active-first obligatorio

### Requirement: Seeder unidades v1 con status del JSON
El sistema SHALL incluir un seeder que cargue unidades desde datos v1, preserve
los IDs de origen, respete status Active/Inactive del origen, y quede documentado
en README § Seeders. SHALL NOT ejecutarse automáticamente al abrir el Index.

#### Scenario: Seed en entorno limpio
- **WHEN** se ejecuta el seeder de unidades en base limpia
- **THEN** existen los registros portados con los mismos IDs y el status del JSON

#### Scenario: Index no importa
- **WHEN** un usuario abre el Index de unidades sin haber sembrado
- **THEN** el Index no crea filas automáticamente
