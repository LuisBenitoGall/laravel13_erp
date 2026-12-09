# Spec Delta — commercial-link-worksites

## Purpose

Tab Centros de coste en la ficha comercial Cliente/Proveedor: listar
Worksites de la Company contraparte; en tutelada alta abierta (Active) y
ciclo de vida solo tutora; en cuenta propia solo el dueño muta.

## ADDED Requirements

### Requirement: Tab Centros de coste en Edit Cliente y Proveedor
El sistema SHALL exponer un tab de Centros de coste en el Edit de Cliente
y de Proveedor, siempre visible, con ServerTable de Worksites cuya
`company_id` es la Company contraparte. La lectura SHALL exigir permiso
del circuito comercial (`.view`) y `worksites.view`. URIs nested SHALL
cumplir R-URL-01 bajo `/admin`.

#### Scenario: Misma lista en ambos circuitos
- **WHEN** la misma Company es contraparte en un vínculo cliente y en
  uno proveedor
- **THEN** ambos Edit muestran el mismo conjunto de centros de coste de
  esa Company

#### Scenario: Tab visible sin tutela
- **WHEN** la contraparte tiene cuenta propia (no tutelada)
- **THEN** el tab sigue visible y lista sus CC (si los hay)

#### Scenario: 403 sin worksites.view
- **WHEN** el actor tiene acceso al Edit del CP pero no `worksites.view`
- **THEN** el table nested responde 403

### Requirement: Alta abierta en tutelada siempre Active
Si la contraparte está tutelada, el sistema SHALL permitir crear un
Worksite (modal) a cualquier actor con `.update` del circuito y
`worksites.create`, forzando status Active.

#### Scenario: Tercero crea CC en tutelada
- **WHEN** un actor no tutora (con permisos) crea un CC desde el tab de
  una contraparte tutelada
- **THEN** el Worksite queda con `company_id` = tutelada y status Active

### Requirement: Ciclo de vida solo tutora o dueño
Editar, activar/desactivar y eliminar SHALL permitirse solo a la tutora
(si tutelada) o a sesión = contraparte (si cuenta propia), con permisos
`worksites` de la acción y `.update` del circuito. En cuenta propia el
alta SHALL quedar también restringida al dueño.

#### Scenario: Tercero no edita ni borra tutelada
- **WHEN** un actor no tutora intenta update, status o delete sobre un
  CC de la tutelada
- **THEN** responde 403

#### Scenario: Tutor gestiona ciclo de vida
- **WHEN** la sesión es tutora de la contraparte tutelada
- **THEN** puede editar, activar/desactivar y eliminar desde el tab

#### Scenario: Cuenta propia solo el dueño gestiona
- **WHEN** la contraparte no está tutelada y la sesión no es esa Company
- **THEN** no hay mutaciones (incluido create) desde el tab

### Requirement: Modal alineado a WorksiteForm MVP
El modal create/edit del tab SHALL usar los campos MVP de Create
worksites de sesión (`name`, `billing_center`). En create desde este tab
el status SHALL forzarse Active. SHALL NOT incluir pricing ni locations.

#### Scenario: Create fuerza Active
- **WHEN** se crea un CC desde el modal del tab
- **THEN** la fila queda Active independientemente del UI de status

#### Scenario: Edit tutor puede status
- **WHEN** la tutora (o el dueño en cuenta propia) edita un CC
- **THEN** el modal permite name, billing_center y status
