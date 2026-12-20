<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-20-worksites-master-sin-pricing-venta
Rule: 10-architecture
Summary: Retirar de la ficha Edit de «Mis» centros de coste
  (`/admin/companies/worksites/{id}/edit`) la gestión de tarifas
  (y márgenes si existieran). El vendedor aplica tarifas/márgenes
  a clientes, sobre CC del cliente, no sobre sus propios CC.
  Quitar el rastro de esa puerta (UI, props, panel, authz dueño,
  tests, spec, docs) sin tocar el circuito del Edit cliente.
Goals:
- En `Worksites/Edit` (maestro sesión): SHALL NOT haber tab
  Tarifas ni tab Márgenes. Hoy solo existe tab Tarifas
  (`WorksiteTariffsPanel`); Márgenes ya no está en esa ficha.
- El Edit maestro deja de cargar/exponer pool de venta:
  `assigned_tariffs`, `tariff_options`, `can.manage_tariffs`
  (y equivalentes de márgenes si se añadieran).
- Retirar `WorksiteTariffsPanel` si queda sin uso. Conservar
  `WorksiteTariffsDialog` / `WorksiteProfitMarginsDialog` y
  hooks: los usa el modal del Edit **cliente**.
- Mutar pool CC×provider (tarifas y márgenes) solo por circuito
  commercial-link (sesión = proveedor; CC de la contraparte).
  Cerrar la puerta «dueño del CC» (`worksites.update` sobre CC
  propio) que hoy permite asignarme mis tarifas a mi CC.
- Rutas nested `/admin/companies/worksites/{id}/tariffs*` y
  `.../profit-margins*` **se mantienen**: las usa el modal del
  cliente; `{id}` es el CC del cliente.
- Cascada resolve CC→CP→PVP, pools y Acciones del tab CC del
  Edit cliente: sin cambio de comportamiento.
- Specs/docs/tests: dejar de exigir gestión de tarifas en Edit
  Worksite sesión; alinear Admin.md y comentarios que citen esa
  pestaña. Tests: Edit maestro sin props de pool; mutación sobre
  CC propio denegada; commercial-link sobre CC de cliente sigue
  OK.
NonGoals:
- Vista futura en Mis CC de tarifas/márgenes que **proveedores**
  me aplican al facturar contra ese centro (lectura; no ahora).
- Precio pactado F3 (`worksite.company_id` = provider vs CC de
  contraparte): no entra en este change.
- F5 pedido / snapshot / override.
- Productos excluidos de tarifa o margen.
- Cambiar radio de modalidad, tabs Tarifas/Márgenes del Edit
  cliente, ni UI de proveedores.
- Borrar tablas, models, Actions o resolve de pools CC×provider.
Skills:
- openspec-propose
- tenancy-rbac
- (Worksite / commercial-link / WorksiteTariffAuthorization — 10)
Notes:
- Origen: `/opsx-explore` recapitulación pricing. Luis: no me
  aplico a mí mismo tarifas/márgenes contra Mis CC; los aplico
  a clientes. Tab en Mis CC no aplica. Pedido explícito de no
  dejar rastro de la puerta actual.
- Hoy `WorksiteTariffAuthorization` permite mutar si
  `update` del Worksite **o** commercial-link manage. El dueño
  del CC propio es la puerta del tab maestro.
- Las rutas bajo `worksites/{id}/…` no implican que la ficha
  maestro gestione pricing.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Edit maestro Mis CC sin pricing de venta
La ficha Edit de centros de coste de la company de sesión
(`/admin/companies/worksites/{worksite}/edit`) SHALL NOT exponer
gestión de tarifas ni de márgenes de venta (tabs, paneles o
props de pool). Esa ficha gestiona el maestro del CC (datos,
direcciones, estado), no condiciones de venta.

#### Scenario: Sin tab Tarifas ni Márgenes
- **WHEN** un actor autorizado abre Edit de un CC de su sesión
- **THEN** no ve pestaña Tarifas ni pestaña Márgenes ni UI para
  asignar el pool de venta de ese CC

#### Scenario: Props sin pool
- **WHEN** se carga esa ficha Edit
- **THEN** la página no recibe listados ni opciones de tarifas o
  márgenes del pool CC×provider

### Requirement: Mutación del pool CC solo vía vínculo cliente
Asignar, marcar default o quitar tarifas o márgenes de un
worksite×provider SHALL autorizarse por el circuito commercial-link
(sesión = proveedor; CC de la contraparte). SHALL NOT autorizarse
solo por ser dueño del CC de la sesión.

#### Scenario: CC propio no muta pool de venta
- **WHEN** un actor con `worksites.update` intenta mutar el pool
  de tarifas o márgenes sobre un CC de su propia company
- **THEN** la operación se rechaza

#### Scenario: Cliente sigue gestionando CC de contraparte
- **WHEN** el proveedor con manage commercial-link abre Acciones
  de un CC en Edit cliente (modo tarifa o margen)
- **THEN** puede gestionar el pool de ese CC×provider en el modal


## MODIFIED Requirements

### Requirement: UI de gestión del pool CC×provider
(spec `commercial-link-worksite-tariffs`) Quitar la puerta Edit
Worksite de sesión. La gestión en UI SHALL ser el modal desde la
lista de CC del Edit cliente cuando `pricing_mode` es `discount`.
URIs nested bajo worksite se mantienen para ese modal.

#### Scenario: Edit Worksite sesión
- **WHEN** un actor gestiona un CC de su perímetro en Edit Worksite
- **THEN** no asigna, no marca default y no quita tarifas de venta
  desde esa ficha

#### Scenario: Circuito cliente vía modal
- **WHEN** un actor con manage en Edit cliente en modo `discount`
  abre Tarifas desde la fila de un CC
- **THEN** gestiona el pool en el modal (sin pasar por Direcciones)

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** `provider_id` es la company de sesión y no se mutan pools
  de otro provider (R-TEN-05)
