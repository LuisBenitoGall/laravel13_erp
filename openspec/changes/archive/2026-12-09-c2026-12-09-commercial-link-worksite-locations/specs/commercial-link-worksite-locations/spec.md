# Spec Delta — commercial-link-worksite-locations

## Purpose

Drill-down de direcciones (`WorksiteLocation`) en el tab Centros de
coste de la ficha Cliente/Proveedor: listar y mutar según authz create
abierta en tutelada y ciclo de vida solo tutora/dueño.

## ADDED Requirements

### Requirement: Drill-down de direcciones en tab Centros de coste CP
El tab Centros de coste en Edit Cliente y Proveedor SHALL ofrecer un
estado drill-down por Worksite con ServerTable de sus locations,
cabecera para volver a la lista de CC y CTA de alta si aplica. Lectura
SHALL exigir `.view` del circuito y `worksites.view`. URIs nested
SHALL cumplir R-URL-01 bajo `/admin`.

#### Scenario: Entrar a direcciones de un CC
- **WHEN** el actor elige direcciones de un CC del tab
- **THEN** el panel muestra las locations de ese Worksite y una vía
  clara para volver a la lista de CC

#### Scenario: Misma lista vía cliente o proveedor
- **WHEN** el mismo Worksite es de una Company contraparte en ambos
  circuitos
- **THEN** el drill-down muestra el mismo conjunto de direcciones

#### Scenario: 403 sin worksites.view
- **WHEN** el actor abre el table nested de locations sin
  `worksites.view`
- **THEN** responde 403

### Requirement: Alta abierta en tutelada; ciclo de vida solo tutora
Si la contraparte está tutelada, crear location SHALL permitirse a
cualquier actor con `.update` del circuito y `worksites.create`.
Editar, activar/desactivar, eliminar y mass actions de ciclo de vida
SHALL solo a la tutora con `worksites.update`/`delete`. Si no está
tutelada, toda mutación (incluida el alta) SHALL restringirse a sesión
= contraparte.

#### Scenario: Tercero crea dirección en CC tutelado
- **WHEN** un actor no tutora (con permisos) crea una location desde
  el drill-down de un CC de la tutelada
- **THEN** la fila queda con ese `worksite_id` y `company_id` de la
  tutelada

#### Scenario: Tercero no edita ni borra location tutelada
- **WHEN** ese mismo actor intenta update, status o delete
- **THEN** responde 403

#### Scenario: Tutor gestiona ciclo de vida
- **WHEN** la sesión es tutora
- **THEN** puede editar, activar/desactivar y eliminar locations

#### Scenario: Cuenta propia solo el dueño
- **WHEN** la contraparte no está tutelada y la sesión no es esa
  Company
- **THEN** no hay mutaciones de locations (incluido create)

### Requirement: Modal y reglas de location como en sesión
El modal create/edit del drill-down SHALL usar los mismos campos que
el Edit sesión (dirección, CP, cascada geo a `town_id`, Principal,
estado). Featured único por Worksite y default de primera dirección
SHALL seguir `worksite-locations`. SHALL NOT meter locations en el
modal del CC.

#### Scenario: Añadir desde drill-down
- **WHEN** el actor con permiso de create pulsa Añadir dirección
- **THEN** se abre el modal de alta de location

#### Scenario: Primera dirección featured
- **WHEN** se crea la primera location del Worksite desde el
  drill-down
- **THEN** queda `featured=true` por defecto
