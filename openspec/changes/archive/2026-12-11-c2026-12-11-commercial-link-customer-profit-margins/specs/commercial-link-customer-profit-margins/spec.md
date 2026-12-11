# Spec Delta — commercial-link-customer-profit-margins

## Purpose

Asignación de N márgenes de beneficio del maestro Catalog a un
vínculo CustomerProvider (Edit cliente), con uno por defecto, y
visibilidad de tabs Tarifas/Márgenes según modalidad en General.

## ADDED Requirements

### Requirement: Tabla customer_provider_profit_margins
El sistema SHALL persistir asignaciones en
`customer_provider_profit_margins` con `customer_provider_id`,
`profit_margin_id`, `is_default`, Auditable, timestamps y soft
delete. SHALL NOT copiar `margin_rate`. Unique
`(customer_provider_id, profit_margin_id)` entre no eliminados.
Como máximo una fila `is_default` true por CP entre no eliminados.

#### Scenario: Asignar varios y default
- **WHEN** un actor autorizado asocia dos márgenes y marca uno como
  default
- **THEN** existen dos filas del CP y exactamente una con
  `is_default` true

#### Scenario: Duplicado rechazado
- **WHEN** se intenta asignar de nuevo el mismo `profit_margin_id`
  al mismo CP
- **THEN** la operación se rechaza

#### Scenario: % solo en maestro
- **WHEN** se consulta una asignación
- **THEN** el % proviene de `profit_margins.margin_rate`

### Requirement: Márgenes del tenant vendedor Active
Los márgenes asignables SHALL pertenecer a la company del
`provider_id` del CP (sesión) y SHALL estar Active. SHALL rechazar
ajenos o Inactive.

#### Scenario: Margen de otra company
- **WHEN** se intenta asignar un `profit_margin_id` de otra company
- **THEN** la operación se rechaza

### Requirement: Tab Márgenes solo Edit cliente
El sistema SHALL exponer el pool en tab Márgenes del Edit cliente
(rutas nested bajo customers) con authz `customers.*`. Acciones de
fila SHALL usar Star / Trash2 + ConfirmDialog. SHALL NOT montar UI
de este pool en Edit proveedor.

#### Scenario: Edit cliente gestiona pool
- **WHEN** un actor con `customers.update` y modo `margin` abre Edit
  cliente
- **THEN** ve tab Márgenes y puede asignar, marcar default y
  desvincular

#### Scenario: Edit proveedor sin pool
- **WHEN** un actor abre Edit proveedor
- **THEN** no ve tab Márgenes ni rutas de este capability

### Requirement: Sync pricing_mode con pool de márgenes
La primera asignación de margen cuando el modo era `none` SHALL
pasar a `margin`. Vaciar el último margen del pool cuando el modo
era `margin` SHALL pasar a `none`. Cambiar el radio no SHALL borrar
obligatoriamente el pool oculto (se conserva).

#### Scenario: Primera asignación desde none
- **WHEN** el modo es `none` y se asigna el primer margen
- **THEN** `pricing_mode` pasa a `margin`

#### Scenario: Vaciar pool en modo margin
- **WHEN** se elimina el último margen y el modo era `margin`
- **THEN** `pricing_mode` pasa a `none`
