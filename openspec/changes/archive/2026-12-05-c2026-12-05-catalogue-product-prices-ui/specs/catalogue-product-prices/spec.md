# Spec Delta

## ADDED Requirements

### Requirement: Moneda en versiones de precio
Cada versión de `product_prices` SHALL almacenar `currency_id` nullable
(FK a catálogo Currency). Al crear una versión, si la company de sesión
tiene moneda por defecto, el sistema SHALL persistir ese id; si no,
SHALL dejar null. SHALL NOT confiar en un `currency_id` enviado por el
cliente para fijar la moneda de la versión.

#### Scenario: Con moneda default
- **WHEN** la company tiene moneda por defecto y se guarda una versión
- **THEN** la fila queda con ese `currency_id`

#### Scenario: Sin moneda default
- **WHEN** la company no tiene moneda por defecto y se guarda
- **THEN** `currency_id` queda null

### Requirement: Input group de moneda en tab Precios
Los campos de coste de referencia y precio de venta base SHALL usar
input group con addon derecho (símbolo o código de la moneda default
de la company). Sin default: addon vacío y aviso bajo el control para
configurar la moneda, sin impedir el guardado.

#### Scenario: Con símbolo
- **WHEN** la company tiene moneda default con símbolo o código
- **THEN** el addon derecho lo muestra junto al importe

#### Scenario: Sin moneda
- **WHEN** no hay moneda default
- **THEN** el addon está vacío y aparece el aviso de setear moneda

### Requirement: Layout compacto de importes en Precios
Los importes del tab Precios SHALL usarse en controles de ancho
compacto con el texto numérico alineado a la derecha.

#### Scenario: Texto a la derecha
- **WHEN** se muestra el formulario de precios vigentes
- **THEN** el valor numérico de los importes está alineado a la derecha
  en un control compacto

### Requirement: Moneda visible en histórico de precios
El histórico SHALL mostrar el símbolo o código de la moneda de cada
versión cuando `currency_id` no sea null.

#### Scenario: Histórico con moneda de versión
- **WHEN** una fila histórica tiene `currency_id`
- **THEN** el listado muestra su símbolo o código junto a los importes

## MODIFIED Requirements

### Requirement: Schema ProductPrice versionado
El sistema SHALL persistir `product_prices` con `company_id`,
`product_id`, `reference_cost` (decimal 4), `base_sale_price`
(decimal 3), `currency_id` nullable, status `current`|`superseded`,
soft delete y auditoría. SHALL usar BelongsToCompany. SHALL NOT
persistir tarifas `sale_rate_1..N` en este change.

#### Scenario: Crear primera versión
- **WHEN** un actor autorizado guarda coste de referencia y precio de
  venta base de un producto sin precios previos
- **THEN** existe una fila `current` con esos importes y el
  `company_id` del producto

#### Scenario: Tenant en fila
- **WHEN** se crea una versión de precios
- **THEN** el `company_id` coincide con el del Product

### Requirement: Tab Precios en Edit
La ficha Edit de Product SHALL exponer el tab «Precios» con el cimiento
vigente editable y el histórico en solo lectura, dentro del mismo chrome
de contenedor de ficha que Unidades (tarjeta con borde, fondo, padding,
título y ayuda). El guardado del tab SHALL crear versión según la regla
de histórico. Los importes SHALL usar input group de moneda y layout
compacto con texto numérico a la derecha.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Precios
- **THEN** ve vigente (o empty state) e histórico y puede guardar si
  tiene update

#### Scenario: Chrome alineado
- **WHEN** un actor abre el tab Precios
- **THEN** ve el panel dentro del contenedor de ficha coherente con
  Unidades/General y los controles de importe compactos con moneda

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados (coste ref., venta base,
  histórico, moneda) y deja modalidades/`pricing_mode` como pendientes
