<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-commercial-link-worksites
Rule: 10-architecture
Summary: Tab Centros de coste en Edit Cliente y Proveedor: ServerTable de
  Worksites de la Company contraparte; lectura con permisos circuito +
  worksites; en tutelada cualquiera con permiso puede **crear** (siempre
  Active), y solo la tutora edita/activa-desactiva/elimina; cuenta propia
  en paralelo a sedes (solo la propia Company gestiona).
Goals:
- Añadir tab **Centros de coste** (`Worksite`) en Edit Cliente y Edit
  Proveedor, **siempre visible** (tutelada o con cuenta propia).
- Listado ServerTable alineado al Index `/admin/companies/worksites`
  (columnas/comportamiento razonable del maestro; sin pricing/CP rates).
- `company_id` de cada CC = la **Company contraparte** del vínculo CP.
- Misma Company ⇒ misma lista en ficha Cliente y Proveedor.
- **Lectura:** quien abra la ficha con permiso de circuito **y**
  `worksites.view` (espejo del change de workplaces / sedes).
- **Tutelada — alta:** cualquier actor autorizado del circuito +
  `worksites.create` puede **crear** un CC de la tutelada; el alta
  **siempre** queda **Active** (sin elegir Inactive en ese create).
- **Tutelada — resto:** editar, activar/desactivar y eliminar **solo**
  la empresa **tutora** (+ `worksites.update`/`delete` según acción).
- **Cuenta propia:** misma lógica de gestión que sedes en ficha CP —
  solo si `CurrentCompany` === contraparte puede crear/editar/toggle/
  borrar; un tercero solo lee (paralelo acordado en explore de
  workplaces; no se reabrió aquí).
- UI: modal create/edit (mismo criterio de eficiencia que sedes);
  formulario alineado al Create de worksites de sesión (name,
  billing_center; status forzado Active en create desde este tab según
  regla de alta).
NonGoals:
- Cambiar el Index global `/admin/companies/worksites` de la sesión.
- Tab sedes (ya otro change).
- Pricing / rates en Worksite (maestro Company-owned ya sin rates).
Skills:
- openspec-propose
- tenancy-rbac (tutela; create amplio vs mutate tutor)
- (Worksite / ServerTable nested / modal — 10 completa)
Notes:
- Origen: `/opsx-explore` tras commercial-link-workplaces; Luis: a
  diferencia de workplaces, en tutelada **cualquiera** puede crear CC
  (solo create, siempre Active); edit/toggle/delete solo tutora.
- «Cualquiera» = actor con permisos (circuito + `worksites.create`) que
  puede abrir la ficha, no anónimo.
- Authz asimétrica create vs update/delete es deliberada (p. ej. otro
  tenant comercial da de alta un CC operativo en la tutelada; el tutor
  gobierna el ciclo de vida).
- Reutilizar modelo `Worksite`; nested
  `/admin/companies/customers|{providers}/{cp}/worksites*` (R-URL-01).
- Asunción cuenta propia = espejo sedes; si Luis quiere create abierto
  también en no-tuteladas, corregir en 10.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Tab Centros de coste en Edit Cliente y Proveedor
El sistema SHALL exponer un tab de Centros de coste en el Edit de Cliente
y de Proveedor, siempre visible, con ServerTable de Worksites cuya
`company_id` es la Company contraparte. La lectura SHALL exigir permiso
del circuito comercial y `worksites.view`.

#### Scenario: Misma lista en ambos circuitos
- **WHEN** la misma Company es contraparte en un vínculo cliente y en
  uno proveedor
- **THEN** ambos Edit muestran el mismo conjunto de centros de coste de
  esa Company

#### Scenario: Tab visible sin tutela
- **WHEN** la contraparte tiene cuenta propia
- **THEN** el tab sigue visible y lista sus CC (si los hay)

### Requirement: Alta abierta en tutelada; ciclo de vida solo tutora
Si la contraparte está tutelada, el sistema SHALL permitir crear un
Worksite (modal) a cualquier actor con permiso de create del circuito y
`worksites.create`, forzando status Active. Editar, activar/desactivar y
eliminar SHALL estar permitidos solo a la company tutora (sesión =
tutor) con los permisos `worksites` de la acción. Si la contraparte no
está tutelada, la gestión (alta incluida) SHALL quedar restringida a la
sesión = contraparte (espejo sedes).

#### Scenario: Tercero crea CC en tutelada
- **WHEN** un actor no tutora (con permisos) crea un CC desde el tab de
  una contraparte tutelada
- **THEN** el Worksite queda con `company_id` = tutelada y status Active

#### Scenario: Tercero no edita ni borra tutelada
- **WHEN** ese mismo actor intenta update/status/delete
- **THEN** responde 403

#### Scenario: Tutor gestiona ciclo de vida
- **WHEN** la sesión es tutora de la contraparte tutelada
- **THEN** puede editar, activar/desactivar y eliminar desde el tab

#### Scenario: Cuenta propia solo el dueño gestiona
- **WHEN** la contraparte no está tutelada y la sesión no es esa Company
- **THEN** no hay mutaciones (incluido create) desde el tab


## MODIFIED Requirements

<!-- 10 enlaza worksites / customers / providers / tutela. -->
