<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-commercial-link-workplaces
Rule: 10-architecture
Summary: Tab Centros de trabajo en Edit Cliente y Proveedor: ServerTable
  de sedes de la Company contraparte; lectura con permisos de circuito +
  workplaces; mutaciones solo tutora (tutelada) o la propia Company
  (cuenta propia); alta/edición en modal con el mismo formulario que el
  Create de workplaces de sesión.
Goals:
- Añadir tab **Centros de trabajo** (sedes / Workplace) en Edit Cliente y
  Edit Proveedor, **siempre visible** (tutelada o con cuenta propia).
- Listado ServerTable equivalente en columnas/comportamiento al Index
  `/admin/companies/workplaces` (sin mapa a Delegaciones en este
  circuito).
- `company_id` de cada sede = la **Company contraparte** del vínculo CP
  (no la sesión salvo que la sesión sea esa misma company).
- Misma Company ⇒ misma lista de sedes tanto en ficha Cliente como
  Proveedor (un maestro, dos entradas de lectura).
- **Lectura:** cualquier actor con permiso que abra la ficha (cliente o
  proveedor), exigiendo también permisos `workplaces` (p. ej. `.view`)
  además del circuito comercial.
- **Mutación** (CTA Nuevo modal, editar, activar/desactivar, eliminar):
  - Si contraparte **tutelada:** solo la company **tutora** (sesión =
    `tutored_by` y `isTutored()`).
  - Si contraparte **con cuenta propia:** solo si
    `CurrentCompany` === contraparte (nadie más gestiona sus sedes).
- Formulario de alta/edición = el mismo que Create de centros de trabajo
  de la empresa en sesión (nombre*, dirección, CP, país/provincia/
  población, estado, Principal). Modal acordado como modo más simple
  (sin vista propia ni redirect).
- Worksites / centros de coste en ficha CP = **otro change** (NonGoal).
NonGoals:
- Tab / CRUD de centros de coste (Worksite) en este change.
- Mapa N:N Workplace↔Delegaciones desde este tab.
- Cambiar el Index global `/admin/companies/workplaces` de la matriz.
Skills:
- openspec-propose
- tenancy-rbac (tutela, R-TEN-10 / perímetro tutor vs cuenta propia)
- (Workplace / ServerTable nested / modal — 10 completa)
Notes:
- Origen: `/opsx-explore`; sedes y CC en tuteladas; este slice = solo
  workplaces; CC después.
- Authz: circuito (`customers.*` / `providers.*`) **y** `workplaces.*`
  (lectura `.view`; mutación create/update/delete según acción + regla
  tutora o “soy yo”).
- Reutilizar modelo `Workplace` + geo cascada existente; nested bajo
  `/admin/companies/customers|{providers}/{cp}/workplaces*` (R-URL-01).
- Featured/Principal ≤1 por company (contraparte), misma regla que maestro.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Tab Centros de trabajo en Edit Cliente y Proveedor
El sistema SHALL exponer un tab de Centros de trabajo en el Edit de
Cliente y de Proveedor, siempre visible, con ServerTable de Workplaces
cuya `company_id` es la Company contraparte del vínculo. La lectura
SHALL exigir permiso del circuito comercial y `workplaces.view` (o el
equivalente canónico que fije 10).

#### Scenario: Misma lista en ambos circuitos
- **WHEN** la misma Company es contraparte en un vínculo cliente y en
  uno proveedor
- **THEN** ambos Edit muestran el mismo conjunto de sedes de esa Company

#### Scenario: Tab visible sin tutela
- **WHEN** la contraparte tiene cuenta propia (no tutelada)
- **THEN** el tab sigue visible y lista sus sedes (si las hay)

### Requirement: Mutación solo tutora o propia Company
Crear (modal), editar, activar/desactivar y eliminar sedes desde este tab
SHALL estar permitido solo si (a) la contraparte está tutelada por la
sesión, o (b) la sesión es la propia contraparte con cuenta propia.
SHALL exigir además los permisos `workplaces` de la acción. El formulario
SHALL ser el mismo conjunto de campos que el Create de workplaces de
sesión.

#### Scenario: Tutor gestiona tutelada
- **WHEN** la sesión es tutora y la contraparte está tutelada
- **THEN** puede alta/edición/toggle/borrado desde el tab

#### Scenario: Tercero no gestiona cuenta propia
- **WHEN** la sesión no es la contraparte y la contraparte no está
  tutelada por la sesión
- **THEN** las mutaciones responden 403 y no hay CTA/acciones de gestión

#### Scenario: Modal mismo formulario
- **WHEN** el tutor (o la propia company) crea o edita una sede
- **THEN** el modal incluye nombre, dirección, CP, geo, estado y
  Principal como el Create de Centros de trabajo


## MODIFIED Requirements

<!-- 10 enlaza capabilities customers/providers / workplaces / tutela. -->
