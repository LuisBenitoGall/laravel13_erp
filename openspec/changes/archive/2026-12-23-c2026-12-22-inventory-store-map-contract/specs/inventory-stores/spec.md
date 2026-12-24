# Spec Delta

## MODIFIED Requirements

### Requirement: Store por Company
El sistema SHALL persistir almacenes en `stores` con `company_id`,
`name`, `slug`, `type`, `featured`, `status` Active/Inactive,
`has_map`, dirección y cubicaje opcionales, Auditable y soft delete.
Cada company SHALL poder tener N almacenes. Listados y mutaciones
SHALL respetar R-TEN-05. El alta SHALL exigir nombre y tipo. El alta
SHALL dejar `featured` en falso, `status` Active y `has_map` en falso.

#### Scenario: Alta con tipo
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** existe el almacén de su company con ese tipo, Active y no
  featured

#### Scenario: Tipo obligatorio
- **WHEN** se intenta crear un almacén sin tipo
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o muta un almacén
- **THEN** solo aplican filas de la company de sesión (R-TEN-05)

#### Scenario: Aislamiento cruzado
- **WHEN** un actor intenta operar un almacén de otra company
- **THEN** la operación no aplica (R-TEN-05)

#### Scenario: Alta sin mapa
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** el almacén queda con `has_map` en falso

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar stock, kardex, reservas, lotes,
vínculo almacén↔producto, código, teléfono, fax, observaciones ni
flags v1 (`sale_store`, `calculate_stock`, `modify_cost_price`,
clave de reruns). SHALL NOT migrar datos v1. El CRUD de almacenes
SHALL NOT ofrecer el mapa interno en Index, Create ni Edit. El
contrato persistible del mapa vive en `inventory-store-map-contract`.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este corte
- **THEN** no hay kardex, pantallas de mapa, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create o Edit de un almacén
- **THEN** no ve control para encender el mapa ni zonas ni huecos
