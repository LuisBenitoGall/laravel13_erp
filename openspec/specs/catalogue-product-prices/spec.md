## Purpose

Cimiento de precios versionados por Product (Company): coste de
referencia, precio de venta base e histórico con una sola versión
vigente, base común para modalidades de tarifa futuras.

## Requirements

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

### Requirement: Roadmap fases de precio de venta
La documentación del cimiento de precios SHALL referenciar el roadmap
Fase 1 → 2 → 3 → 4 (motor de partida) → 5 (pedido/snapshot) y los
invariantes (ficha≠documento; unset hereda / valores sustituyen;
pactado pisa ficha; **desglose solo proveedor / cliente ve precio
resuelto**; descuentos de pedido en cascada en F5; sin margen nuevo
en pedido; snapshot). Tras este change, Fases 1–4 SHALL constar como
hechas; Fase 5 pendiente. SHALL NOT implementar F5 en el cimiento
ProductPrice.

#### Scenario: Backlog explícito
- **WHEN** se consulte `docs/modules/Catalog.md` tras este change
- **THEN** el backlog cita Fases 1–4 hechas (F4 = motor de partida) y
  Fase 5 pendiente, con los invariantes incluyendo desglose solo
  proveedor

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados y el roadmap (F1–F4 hechas;
  pedido/snapshot = pendiente)

### Requirement: Tab Precios en Edit
La ficha Edit de Product SHALL exponer el tab «Precios» con el cimiento
vigente editable y el histórico en solo lectura, dentro del mismo chrome
de contenedor de ficha que Unidades (tarjeta con borde, fondo, padding,
título y ayuda). El guardado del tab SHALL crear versión según la regla
de histórico. Los importes SHALL usar input group de moneda y layout
compacto con texto numérico a la derecha. Si hay precio vigente, el
tab SHALL incluir además las secciones Tarifas y Márgenes de
Productos Premium.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Precios
- **THEN** ve vigente (o empty state) e histórico y puede guardar si
  tiene update

#### Scenario: Chrome alineado
- **WHEN** un actor abre el tab Precios
- **THEN** ve el panel dentro del contenedor de ficha coherente con
  Unidades/General y los controles de importe compactos con moneda

### Requirement: Secciones Premium en tab Precios
Si el producto tiene precio vigente, el tab Precios del Edit
producto SHALL incluir secciones Tarifas y Márgenes para gestionar
Productos Premium (`catalogue-premium-products`), además del
cimiento coste/PVP e histórico. Guardar precios versionados SHALL
NOT versionar el % Premium.

#### Scenario: Precios con PVP muestra maestros
- **WHEN** un actor abre Precios de un producto con versión current
- **THEN** ve coste/PVP/histórico y las secciones Tarifas y
  Márgenes

#### Scenario: Sin PVP sin secciones Premium
- **WHEN** el producto aún no tiene precio vigente
- **THEN** no se gestionan Productos Premium en ese tab
