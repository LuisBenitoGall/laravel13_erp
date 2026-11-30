# Spec Delta

## Purpose

Asociación de un Product de company con Units del catálogo Admin global
(N:N) y como máximo una unidad preferida entre las adoptadas, editable
en el tab Unidades de la ficha.

## ADDED Requirements

### Requirement: Pivote Product Unit con preferida
El sistema SHALL persistir la adopción de Units por Product en un pivote
N:N con flag de preferida (`is_default`). Como máximo una unidad
preferida por producto. SHALL permitir conjunto vacío (sin unidades).
Si hay al menos una adoptada, SHALL exigir exactamente una preferida
perteneciente al conjunto. SHALL NOT persistir coeficientes ni roles
stock/venta/compra.

#### Scenario: Adoptar varias y preferida
- **WHEN** un actor autorizado guarda varias unidades Active y una
  preferida entre ellas
- **THEN** el pivote refleja esas asociaciones y una sola
  `is_default=true`

#### Scenario: Conjunto vacío
- **WHEN** el actor guarda sin unidades adoptadas
- **THEN** el producto queda sin filas de pivote y sin preferida

#### Scenario: Preferida obligatoria si hay adoptadas
- **WHEN** hay unidades adoptadas y no se envía preferida válida
- **THEN** la operación se rechaza

#### Scenario: Preferida fuera del conjunto
- **WHEN** la preferida no está entre las adoptadas
- **THEN** la operación se rechaza

#### Scenario: Nueva Inactive rechazada
- **WHEN** se intenta adoptar por primera vez una Unit Inactive
- **THEN** la operación se rechaza

#### Scenario: Inactive ya vinculada
- **WHEN** una Unit ya asociada pasa a Inactive
- **THEN** sigue pudiendo permanecer en el conjunto del producto

### Requirement: Sync autorizado por catalogue.update
La mutación de unidades del producto SHALL exigir permiso
`catalogue.update` (Policy update del Product) y pertenencia a la
company de sesión. SHALL NOT exigir permisos `units.*` del catálogo
Admin.

#### Scenario: Sync OK
- **WHEN** un actor con `catalogue.update` sincroniza unidades de un
  producto propio
- **THEN** el pivote se actualiza

#### Scenario: Sin permiso o tenant
- **WHEN** un actor sin update o sobre producto de otra company fuerza
  el sync
- **THEN** la operación se rechaza

### Requirement: Tab Unidades en Edit
La ficha Edit de Product SHALL exponer el tab «Unidades» con selección
de adoptadas y Select de unidad por defecto entre las seleccionadas
(patrón monedas empresa). Las opciones SHALL incluir Units Active y las
ya vinculadas.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Unidades
- **THEN** ve opciones adoptables y puede guardar asociaciones +
  preferida

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe el vínculo Product↔Unit y el tab Unidades
