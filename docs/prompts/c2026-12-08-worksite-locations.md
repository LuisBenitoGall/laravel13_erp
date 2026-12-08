<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-08-worksite-locations
Rule: 10-architecture
Summary: CRUD de direcciones (N) de un centro de coste (`WorksiteLocation` /
  `worksite_locations`), gestionado en el tab Direcciones del Edit de
  Worksite, con ServerTable (mass actions), modal create/edit, CTA de
  alta y Eliminar CC en la barra superior del Edit.
Goals:
- Crear tabla/entidad `worksite_locations` con: `worksite_id`,
  `company_id` (denormalizado del Worksite padre, R-TEN-01 /
  BelongsToCompany), `address`, `cp`, `town_id` (FK `towns`),
  `featured`, `status`, `created_by`, `updated_by`, `deleted_at`.
- Un Worksite puede tener N direcciones; listado **solo** en el tab
  Direcciones del Edit (`/admin/companies/worksites/{id}/edit`).
- ServerTable en ese tab: columnas dirección completa (calle, cp,
  población, provincia, país), fecha de alta, principal (`featured`),
  acciones; columna de selección + **acciones masivas** activar /
  desactivar / eliminar.
- `featured` (UI Principal): **máximo uno** por Worksite; al marcar
  uno se desmarca el anterior; es la dirección por defecto del CC.
- Barra superior del Edit (a la derecha de Volver): CTA **Añadir
  dirección** (abre modal de alta) y botón **Eliminar** del centro
  de coste (confirmación → soft delete → Index worksites). CTA de
  alta **siempre visible** en Edit (no solo con el tab Direcciones).
- Formulario create/edit de ubicación = **mismo modal** (cascada geo
  país→provincia→población al estilo Workplace; detalle de endpoints
  → 10).
- URIs bajo `/admin` (R-URL-01). Permisos: explore propone reutilizar
  `worksites.*` (sin Functionality/menú nuevos); 10 confirma.
- Glosario + ficha Admin.md: término WorksiteLocation / dirección de
  centro de coste.
NonGoals:
- Address polimórfica reutilizable para otras entidades.
- Cambiar el maestro Workplace ni su dirección embebida 1:1.
- Consumo de la dirección principal en facturación/pedidos (solo
  persistir el flag; uso = changes futuros).
- Tutela, clientes/proveedores, pricing / tarifa-por-CC.
- Nuevo ítem de menú para ubicaciones.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` tras el stub del tab Direcciones en Edit
  Worksite («Esta pestaña se completará en un próximo change»).
- `company_id` en locations: Luis acepta incluirlo si es coherente;
  explore lo fija denormalizado del padre (R-TEN-01), sin sustituir
  `worksite_id`.
- Status: pedido en esquema + mass activar/desactivar; valores
  Active/Inactive al estilo maestros Admin salvo que 10 documente
  otro enum. Columna Status **no** exigida en el listado (columnas
  acordadas: dirección, fecha alta, principal, acciones).
- Soft delete en location (`deleted_at`) y en Eliminar CC (ya soft
  en Worksite).
- Patrón UI de referencia: Workplace (campos dirección + featured),
  Products (massActions), Provinces/Towns (Dialog), geo Workplace.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Direcciones N de un Worksite
El sistema SHALL persistir direcciones de centro de coste en
`worksite_locations` ligadas a un `worksite_id`, con `company_id`
denormalizado del Worksite, `address`, `cp`, `town_id`, `featured`,
`status`, auditoría y soft delete.

#### Scenario: Alta bajo un CC
- **WHEN** un actor autorizado crea una dirección desde el Edit de un
  Worksite de su company
- **THEN** la fila queda con ese `worksite_id` y el `company_id` del
  Worksite padre

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta operar sobre una location de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Principal único por Worksite
Como máximo una location `featured` (UI Principal) por Worksite.
Al marcar una como principal, el sistema SHALL desmarcar la anterior
de ese Worksite. Esa fila es la dirección por defecto del CC.

#### Scenario: Marcar principal
- **WHEN** el actor marca una dirección como Principal y ya existía
  otra en el mismo Worksite
- **THEN** solo la marcada queda `featured=true`

### Requirement: Tab Direcciones con ServerTable y mass actions
El tab Direcciones del Edit Worksite SHALL listar las locations del
CC en `<ServerTable>` con columnas: dirección completa (calle, cp,
población, provincia, país), fecha de alta, principal, acciones; y
selección con acciones masivas activar, desactivar y eliminar.

#### Scenario: Listado en tab
- **WHEN** un actor abre el tab Direcciones de un Worksite propio
- **THEN** ve el ServerTable de sus locations con las columnas
  acordadas

#### Scenario: Mass actions
- **WHEN** selecciona varias filas y elige activar, desactivar o
  eliminar
- **THEN** la operación aplica solo a esas locations del Worksite /
  company de sesión

### Requirement: Modal create/edit y CTA de barra
El sistema SHALL permitir crear y editar una location en el mismo
modal. El Edit Worksite SHALL exponer en la barra de acciones (a la
derecha de Volver) un CTA para añadir dirección (siempre visible en
Edit) y un control para eliminar el centro de coste.

#### Scenario: Añadir desde barra
- **WHEN** el actor pulsa Añadir dirección en el Edit del CC
- **THEN** se abre el modal de alta de location

#### Scenario: Editar desde fila
- **WHEN** el actor edita una location desde las acciones de fila
- **THEN** se abre el mismo modal con los datos de esa fila

#### Scenario: Eliminar centro de coste desde Edit
- **WHEN** el actor confirma Eliminar en la barra del Edit
- **THEN** el Worksite se soft-deletea y se redirige al Index de
  centros de coste

## MODIFIED Requirements

### Requirement: Tab Direcciones deja de ser stub vacío
El panel Direcciones del Edit Worksite (hoy placeholder
«próximamente») SHALL quedar sustituido por el listado/CRUD de
`worksite_locations` de este change.

#### Scenario: Ya no placeholder
- **WHEN** un actor abre el tab Direcciones tras el change
- **THEN** no ve el mensaje de pestaña vacía / próximamente; ve el
  ServerTable de direcciones (aunque no haya filas aún)
