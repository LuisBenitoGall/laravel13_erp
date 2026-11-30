<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-29-catalogue-products-index-mass-quick-view
Rule: 10-architecture
Summary: En el Index de Products, paridad con Usuarios empresa: acciones
  masivas (Eliminar, Activar, Desactivar), acciones individuales de
  activar/desactivar y eliminar, y vista rápida (Sheet) con nombre,
  imagen featured, familia, categorías y tags.
Goals:
- **Acciones masivas** en ServerTable de Products (checkbox + dropdown):
  Eliminar, Activar, Desactivar — mismo patrón que Company Users
  (`massActions`, confirms, Policy + tenancy por id).
- **Acciones individuales** en fila, como en usuarios: activar/desactivar
  (toggle/status) y eliminar; además del Edit ya existente.
- **Vista rápida** de producto (patrón UserQuickViewPanel / Sheet
  derecho, cierre solo con X, CTA Editar si permiso): mostrar nombre,
  imagen destacada (featured) o placeholder, familia, categorías y
  tags. Extensible: cuando se añadan más tabs a la ficha de producto,
  se podrán incluir más campos en changes posteriores (no en este).
- Backend: endpoints bulk + status de fila + `GET .../quick` (detalle lo
  cierra 10), Actions/FormRequests, aislamiento R-TEN-05.
- Actualizar specs `catalogue-products` (y docs frontend/catálogo si
  el kit o el panel nuevo lo exigen); tests Pest del bulk, status,
  quick y authz/tenant.
NonGoals:
- Meter en la vista rápida todo el contenido de tabs futuros (Imágenes
  galería completa, Documentos, etc.): solo el mínimo debatido +
  featured.
- Cablear mass/quick view en otros Indexes del ERP.
- Cambiar el kit ServerTable en sí salvo el consumo opt-in ya
  documentado (massActions / patrones existentes).
- Rediseñar filtros avanzados / presets / chips (otro change si aplica).
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` post filtros/demo construcción; Luis pide
  masivas + vista rápida como usuarios; confirma **también**
  activar/desactivar y eliminar **individuales** (no solo masivas).
- Referencia: `Admin/CompanyUsers/Index` (massActions + toggle status
  fila + delete + UserQuickViewPanel / `GET .../quick`).
- Estado Products Index hoy: columnas name/type/status; rowActions solo
  Edit + Delete; sin massActions; sin quick view; featured solo en tab
  Imágenes del Edit; sin bulk/status JSON en Catalog.
- Soft delete de Product ya existe en destroy unitario.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Acciones masivas en Index Products
El Index de productos SHALL exponer acciones masivas de ServerTable para
Eliminar, Activar y Desactivar los productos seleccionados de la página
actual, con confirmación donde el patrón de Usuarios lo exija, y
autorización/tenancy por cada id.

#### Scenario: Bulk activar
- **WHEN** un actor autorizado selecciona productos inactive y elige
  Activar
- **THEN** esos productos quedan Active dentro de la company de sesión

#### Scenario: Bulk desactivar
- **WHEN** un actor autorizado selecciona productos active y elige
  Desactivar
- **THEN** esos productos quedan Inactive

#### Scenario: Bulk eliminar
- **WHEN** un actor autorizado confirma Eliminar sobre la selección
- **THEN** esos productos se eliminan (soft delete) y dejan de listarse

#### Scenario: Bulk sin permiso o fuera de tenant
- **WHEN** un actor intenta bulk sobre productos ajenos o sin permiso
- **THEN** la operación se rechaza / no muta fuera de perímetro

### Requirement: Activar desactivar y eliminar en fila
El Index SHALL permitir activar/desactivar un producto desde la fila
(toggle o acción equivalente al de Usuarios) y eliminarlo de forma
individual, además de Editar.

#### Scenario: Toggle status en fila
- **WHEN** un actor autorizado cambia el estado de un producto en la fila
- **THEN** el status queda Active o Inactive según la acción y la tabla
  refleja el cambio

#### Scenario: Eliminar en fila
- **WHEN** un actor autorizado confirma eliminar un producto desde
  Acciones
- **THEN** el producto se soft-borra y desaparece del listado

### Requirement: Vista rápida de producto
El Index SHALL ofrecer vista rápida (icono en nombre / patrón Usuarios)
que abre un panel lateral con al menos: nombre, imagen featured (o
placeholder), familia, categorías y tags. SHALL permitir ir a Editar si
el actor tiene permiso. SHALL NOT exigir incluir aún el resto de tabs
de la ficha.

#### Scenario: Abrir vista rápida
- **WHEN** el actor abre la vista rápida de un producto de su company
- **THEN** ve nombre, featured (o placeholder), familia, categorías y
  tags

#### Scenario: Sin featured
- **WHEN** el producto no tiene imagen destacada
- **THEN** el panel muestra un placeholder en lugar de la imagen

#### Scenario: Editar desde panel
- **WHEN** el actor tiene permiso de update y pulsa Editar en el panel
- **THEN** navega a la ficha de edición del producto


## MODIFIED Requirements

### Requirement: Listado Products Index (catalogue-products)
El listado de productos SHALL incorporar mass actions, status/delete de
fila alineados a Usuarios, y vista rápida según este change, sin romper
filtros avanzados / ServerTable ya cableados.

#### Scenario: Index con masivas y quick view
- **WHEN** un actor autorizado abre `/products`
- **THEN** dispone de checkbox/acciones masivas, control de status y
  delete en fila, y disparador de vista rápida además de Editar
