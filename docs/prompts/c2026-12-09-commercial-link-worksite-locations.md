<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-commercial-link-worksite-locations
Rule: 10-architecture
Summary: Direcciones (WorksiteLocation) de los centros de coste en la
  ficha Cliente/Proveedor mediante drill-down en el tab Centros de
  coste; alta abierta en tutelada (como el CC), ciclo de vida solo
  tutora; cuenta propia = dueño.
Goals:
- En el tab **Centros de coste** de Edit Cliente y Proveedor, permitir
  gestionar las N direcciones (`worksite_locations`) de cada Worksite
  de la Company contraparte.
- **UI = drill-down** (opción A del explore): el tab tiene dos estados
  — lista de CC y, al entrar en un CC, lista de sus direcciones con
  cabecera «← Centros de coste · {nombre}» y CTA «Añadir dirección».
  Volver restaura la lista de CC. El modal chico create/edit del CC
  **no** absorbe direcciones (ni tabs dentro del modal).
- Reutilizar el patrón visual/comportamiento de
  `WorksiteLocationsPanel` + `WorksiteLocationDialog` del Edit sesión
  (columnas, modal geo país→provincia→población, principal, status).
- Rutas nested bajo el vínculo CP, p. ej.
  `/admin/companies/customers|{providers}/{cp}/worksites/{worksite}/locations*`
  (R-URL-01); assert worksite pertenece a la Company contraparte.
- **Lectura:** mismo umbral que ver el tab CC (circuito +
  `worksites.view`).
- **Tutelada — alta location:** cualquier actor autorizado del circuito
  + permiso worksites de create (espejo alta abierta del CC) puede
  crear dirección.
- **Tutelada — resto:** editar, activar/desactivar y eliminar (y mass
  actions de ciclo de vida si el panel las expone) **solo** tutora +
  permisos worksites de la acción.
- **Cuenta propia:** mutaciones (incluida el alta) solo si sesión =
  contraparte (espejo tab CC / sedes).
- Geo: reutilizar endpoints geo existentes (`workplaces/geo/*` o
  equivalente ya usado por el dialog de locations).
NonGoals:
- Cambiar el Edit `/admin/companies/worksites/{id}` de la sesión (tab
  Direcciones ya operativo).
- Meter direcciones dentro del modal create/edit del CC.
- Modal ancho con tabs General|Direcciones (opción B descartada).
- Filas expandibles / mini-tabla en fila (opción C descartada).
- Pricing / rates.
- Tab sedes.
Skills:
- openspec-propose
- tenancy-rbac (tutela; create abierto vs lifecycle tutor)
- (WorksiteLocation / drill-down / nested CP — 10 completa)
Notes:
- Origen: `/opsx-explore` tras commercial-link-worksites. Luis eligió
  drill-down «a ver qué tal queda» y authz **opción 2** (create abierto
  como el CC; edit/toggle/delete solo tutora).
- «Cualquiera» = actor con permisos que abre la ficha, no anónimo.
- Sin Functionality nueva: locations siguen bajo permisos `worksites.*`
  del padre (como el maestro).
- Featured/principal único por Worksite: misma regla que
  `worksite-locations` en sesión.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Drill-down de direcciones en tab Centros de coste CP
El tab Centros de coste en Edit Cliente y Proveedor SHALL permitir un
estado drill-down por Worksite que liste sus `WorksiteLocation` en
ServerTable, con navegación de vuelta a la lista de CC. La lectura
SHALL exigir permiso del circuito y `worksites.view`. URIs nested
SHALL cumplir R-URL-01.

#### Scenario: Entrar a direcciones de un CC
- **WHEN** el actor elige direcciones de un CC del tab
- **THEN** el panel muestra las locations de ese Worksite y una vía
  clara para volver a la lista de CC

#### Scenario: Misma lista vía cliente o proveedor
- **WHEN** el mismo Worksite es de una Company contraparte en ambos
  circuitos
- **THEN** el drill-down muestra el mismo conjunto de direcciones

### Requirement: Alta abierta en tutelada; ciclo de vida solo tutora
Si la contraparte está tutelada, crear location SHALL estar permitido
a cualquier actor con permiso de circuito y create de worksites.
Editar, activar/desactivar y eliminar SHALL solo a la tutora con los
permisos worksites de la acción. Si no está tutelada, toda mutación
(incluida el alta) SHALL restringirse a sesión = contraparte.

#### Scenario: Tercero crea dirección en CC tutelado
- **WHEN** un actor no tutora (con permisos) crea una location desde
  el drill-down de un CC de la tutelada
- **THEN** la fila queda con ese `worksite_id` y `company_id` de la
  tutelada

#### Scenario: Tercero no edita ni borra location tutelada
- **WHEN** ese mismo actor intenta update/status/delete
- **THEN** responde 403

#### Scenario: Tutor gestiona ciclo de vida
- **WHEN** la sesión es tutora
- **THEN** puede editar, activar/desactivar y eliminar locations

#### Scenario: Cuenta propia solo el dueño
- **WHEN** la contraparte no está tutelada y la sesión no es esa
  Company
- **THEN** no hay mutaciones de locations (incluido create)


## MODIFIED Requirements

<!-- 10 enlaza worksite-locations / commercial-link-worksites / tutela. -->
