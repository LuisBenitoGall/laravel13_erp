# Spec Delta

## Purpose

Cimiento de precios versionados por Product (Company): coste de
referencia, precio de venta base e histórico con una sola versión
vigente, base común para modalidades de tarifa futuras.

## ADDED Requirements

### Requirement: Schema ProductPrice versionado
El sistema SHALL persistir `product_prices` con `company_id`,
`product_id`, `reference_cost` (decimal 4), `base_sale_price`
(decimal 3), status `current`|`superseded`, soft delete y auditoría.
SHALL usar BelongsToCompany. SHALL NOT persistir tarifas
`sale_rate_1..N` en este change.

#### Scenario: Crear primera versión
- **WHEN** un actor autorizado guarda coste de referencia y precio de
  venta base de un producto sin precios previos
- **THEN** existe una fila `current` con esos importes y el
  `company_id` del producto

#### Scenario: Tenant en fila
- **WHEN** se crea una versión de precios
- **THEN** el `company_id` coincide con el del Product

### Requirement: Una sola versión vigente
Por cada Product SHALL haber como máximo una versión con status
`current`. Al guardar nuevos importes, el sistema SHALL pasar la
`current` existente a `superseded` y crear una nueva `current` en la
misma transacción. Las filas `superseded` SHALL permanecer consultables
como histórico.

#### Scenario: Nueva versión
- **WHEN** un actor autorizado guarda importes distintos estando ya una
  `current`
- **THEN** la anterior queda `superseded` y la nueva es la única
  `current`

#### Scenario: Histórico consultable
- **WHEN** un actor autorizado consulta precios del producto
- **THEN** ve la vigente y las versiones `superseded`

### Requirement: Validación de importes del cimiento
`reference_cost` y `base_sale_price` SHALL ser numéricos y ≥ 0.
SHALL NOT aceptar valores negativos.

#### Scenario: Guardar cimiento válido
- **WHEN** se envían coste ≥ 0 y venta base ≥ 0
- **THEN** la versión se persiste

#### Scenario: Negativos rechazados
- **WHEN** se envía coste o venta base menor que cero
- **THEN** la operación se rechaza

### Requirement: Sync precios con catalogue.update
La mutación de precios del producto SHALL exigir `catalogue.update`
(Policy update del Product) y pertenencia a la company de sesión.
SHALL NOT exigir una Functionality de precios distinta.

#### Scenario: Sync OK
- **WHEN** un actor con `catalogue.update` guarda precios de un
  producto propio
- **THEN** la versión vigente queda actualizada según la regla de
  histórico

#### Scenario: Sin permiso o tenant
- **WHEN** un actor sin update o sobre producto de otra company fuerza
  el sync
- **THEN** la operación se rechaza

### Requirement: Tab Precios en Edit
La ficha Edit de Product SHALL exponer el tab «Precios» con el cimiento
vigente editable y el histórico en solo lectura. El guardado del tab
SHALL crear versión según la regla de histórico.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Precios
- **THEN** ve vigente (o empty state) e histórico y puede guardar si
  tiene update

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados (coste ref., venta base,
  histórico) y deja modalidades/`pricing_mode` como pendientes
