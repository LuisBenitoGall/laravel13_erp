## Purpose

Catálogo global de unidades Admin (`Unit`): CRUD bajo Configuración / Unidades
al estilo monedas (ServerTable + modales), seeder desde datos v1, sin tenancy
por company; Unit default global elegible desde el Index.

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
para cambiar el flag SHALL estar disponible en el Index de Unidades
(CTA + modal + columna). Soft-delete de la Unit actualmente default
SHALL rechazarse para no dejar el catálogo sin default.

#### Scenario: Una sola default
- **WHEN** se marca una Unit como default
- **THEN** cualquier otra pierde `is_default` y solo esa queda true

#### Scenario: Seed unidad
- **WHEN** se aplica la migración/seed de este change sobre datos v1
- **THEN** la Unit slug `unidad` queda con `is_default=true`

#### Scenario: UI Admin disponible
- **WHEN** un actor autorizado usa el CTA de unidad por defecto
- **THEN** puede cambiar la Unit default sin salir del Index

#### Scenario: Default no borrable
- **WHEN** un actor autorizado intenta soft-deletear la Unit con
  `is_default=true`
- **THEN** la operación se rechaza y la fila permanece

### Requirement: Elegir Unit default desde Admin
El Index de Configuración → Unidades SHALL ofrecer un CTA (junto a
Nueva unidad) que abre un modal con un selector de una sola Unit
Active. Al enviar, el sistema SHALL marcar esa Unit como
`is_default=true` y desmarcar cualquier otra. SHALL exigir siempre una
Unit default (no vacío). SHALL exigir permiso `units.update`. SHALL
rechazar Unit Inactive o inexistente.

#### Scenario: Cambiar default
- **WHEN** un actor autorizado elige una Unit Active distinta en el
  modal y guarda
- **THEN** esa Unit queda como única `is_default=true`

#### Scenario: Solo Active en el selector
- **WHEN** se abre el modal de unidad por defecto
- **THEN** el dropdown lista únicamente Units con status Active

#### Scenario: Default obligatoria
- **WHEN** se intenta guardar sin seleccionar unidad
- **THEN** la operación se rechaza

#### Scenario: Inactive rechazada
- **WHEN** se fuerza el set-default con una Unit Inactive
- **THEN** la operación se rechaza

#### Scenario: Sin permiso update
- **WHEN** un actor sin `units.update` fuerza el set-default
- **THEN** recibe 403

### Requirement: Columna default en Index Unidades
El ServerTable de Units SHALL incluir una columna que indique cuál fila
es la unidad por defecto, mostrando un icono centrado horizontalmente
en esa celda (y vacío en el resto). El payload de filas SHALL exponer
`is_default`.

#### Scenario: Ver default en listado
- **WHEN** un actor con `units.view` abre el Index
- **THEN** la fila con `is_default=true` muestra el icono de default
  centrado en su columna

#### Scenario: Payload table
- **WHEN** se solicita el endpoint table de units
- **THEN** cada fila incluye el booleano `is_default`

### Requirement: CRUD Admin Configuración / Unidades
El sistema SHALL exponer bajo Configuración → Unidades un Index
ServerTable con Acciones (toggle status, Edit, Delete confirm),
Create/Edit por modal, CTA para unidad por defecto y columna que
indique la default. Index SHALL NOT mostrar columna Estado textual si
existe toggle en Acciones. Autorización vía Functionality `units` y
permisos `units.*`. El acceso al Index SHALL exigir `units.view`.

#### Scenario: Usuario autorizado abre Unidades
- **WHEN** un usuario con `units.view` (o Super Admin) abre
  Configuración → Unidades
- **THEN** ve el Index ServerTable de units

#### Scenario: Sin permiso view
- **WHEN** un usuario sin `units.view` y sin Super Admin fuerza la URL
  del Index
- **THEN** recibe 403

#### Scenario: Toggle status
- **WHEN** el usuario autorizado confirma el toggle de status en
  Acciones
- **THEN** el registro pasa entre Active e Inactive y el listado
  refleja el cambio

#### Scenario: CTA default visible con update
- **WHEN** un usuario con `units.update` abre el Index
- **THEN** ve el CTA de unidad por defecto junto a Nueva unidad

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
