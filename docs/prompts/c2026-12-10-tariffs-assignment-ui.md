<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-10-tariffs-assignment-ui
Rule: 10-architecture
Summary: Alinear la UI de asignación de tarifas (cliente y CC en
  circuito comercial) al patrón de acciones del ERP: iconos +
  confirm en el tab Tarifas del cliente; sacar tarifas del
  drill-down de Direcciones del CC y gestionarlas desde un modal
  abierto por una acción de fila en la lista de centros de coste.
Goals:
- **Edit cliente — tab Tarifas** (`CustomerTariffsPanel`):
  eliminar botones con texto `Quitar` / `Marcar por defecto` en
  acciones de fila. Default = icono `Star` (relleno si ya es
  default; ghost para marcar). Desvincular = `Trash2` +
  `ConfirmDialog`. El alta (Select + Asignar) puede conservar
  texto de submit.
- **Circuito cliente — tab Centros de coste**:
  - Quitar `WorksiteTariffsPanel` (y cualquier UI de tarifas) del
    drill-down de Direcciones (`CommercialLinkWorksitesTab` cuando
    hay drill-down).
  - Añadir en la columna de acciones de la lista de CC
    (`CommercialLinkWorksitesPanel`) un `rowAction` más (icono,
    label i18n tipo tarifas; no texto suelto como CTA) que abra un
    **modal** de tarifas de ese worksite.
  - Modal: arriba dropdown/Select para asignar tarifa; debajo
    **tabla sencilla** (HTML/CSS del design system, **no**
    Tabulator/ServerTable) con: nombre de tarifa; indicador
    **Por defecto** en la que aplique; en el resto botón
    **Marcar por defecto**; en todas acción de desvincular con
    **confirm** (icono eliminar habitual + ConfirmDialog, no el
    texto «Quitar» suelto).
- Reutilizar endpoints/Actions ya existentes de
  `worksite_provider_tariffs` / `customer_provider_tariffs`; no
  cambiar reglas de negocio del pool ni la cascada resolve.
- i18n es/en/ca para claves nuevas de modal/acciones.
NonGoals:
- Cambiar modelo BD, pivotes, resolve CC→CP→PVP, authz salvo lo
  mínimo de UI.
- Override pedido / márgenes.
- Meter tarifas otra vez en el drill-down de Direcciones.
- Sustituir el tab Tarifas del Edit Worksite de sesión (puede
  permanecer; este change centra el circuito cliente + pulido
  panel CP). Si 10 ve inconsistencia de acciones en ese tab,
  puede alinear iconos en el mismo change sin ampliar alcance
  de negocio.
- Pest R-TEN / dual-provider del prompt
  `…-worksite-tariffs-20-correcciones` (sigue siendo apply
  aparte si aún pendiente).
Skills:
- openspec-propose
- (frontend / commercial-link / form-layout si aplica — 10)
Notes:
- Origen: `/opsx-explore` tras ver UI; Luis: layout cliente no
  aplicado; CC mezclado con Direcciones «nada intuitivo».
- Referencias: `ProductImagesPanel` (Star/Trash2/ConfirmDialog);
  `CommercialLinkWorksitesPanel` rowActions (MapPin Direcciones).
- Anotado también en
  `…-customer-tariffs-20-correcciones.md` y
  `…-worksite-tariffs-20-correcciones.md` § Pendiente.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Acciones de fila del pool Tarifas en Edit cliente
El tab Tarifas del Edit cliente SHALL usar iconos para acciones de
fila (default / desvincular), sin labels de botón tipo «Quitar» o
«Marcar por defecto». Desvincular SHALL exigir ConfirmDialog.

#### Scenario: Desvincular con confirm
- **WHEN** el actor pulsa el icono eliminar de una tarifa asignada
- **THEN** ve ConfirmDialog y solo tras confirmar se desvincula

#### Scenario: Marcar default con Star
- **WHEN** el actor pulsa Star en una tarifa no default
- **THEN** esa pasa a ser la default (sin botón de texto)

### Requirement: Tarifas CC fuera del drill-down Direcciones
En el tab Centros de coste del Edit cliente, el drill-down de
Direcciones SHALL NOT mostrar ni mezclar la gestión de tarifas.
Las tarifas del CC SHALL abrirse desde un rowAction de la lista
de centros de coste.

#### Scenario: Direcciones sin tarifas
- **WHEN** el actor abre Direcciones de un CC
- **THEN** solo ve el flujo de direcciones (sin panel de tarifas)

#### Scenario: Acción Tarifas en lista CC
- **WHEN** el actor usa la acción Tarifas en una fila de CC
- **THEN** se abre un modal de tarifas de ese worksite

### Requirement: Modal de tarifas del CC
El modal SHALL permitir asignar vía dropdown/Select y listar las
tarifas aplicadas en tabla sencilla (no Tabulator): nombre;
indicador Por defecto en la default; botón Marcar por defecto en
las demás; desvincular con confirm en todas.

#### Scenario: Listado en modal
- **WHEN** el modal está abierto con varias tarifas asignadas
- **THEN** se ve tabla con nombre, badge/indicador en la default,
  Marcar por defecto en el resto, y desvincular+confirm en todas

#### Scenario: Asignar desde modal
- **WHEN** el actor elige una tarifa en el dropdown y asigna
- **THEN** queda en el pool de ese CC×provider de sesión y aparece
  en la tabla del modal


## MODIFIED Requirements

<!-- 10: commercial-link-worksite-tariffs (UI superficie);
     commercial-link-customer-tariffs (acciones UI) si aplica. -->
