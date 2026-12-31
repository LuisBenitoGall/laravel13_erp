## Purpose

Flags de producto que declaran si un artículo físico acepta gestión
de stock y, solo entonces, gestión de lotes. Sin pantallas de
kardex ni CRUD de lotes en este capability.

## Requirements

### Requirement: Flags de stock y lotes en products
El sistema SHALL persistir en `products` los booleanos
`stock_management` y `batch_management`, ambos con default `false`.
El alta SHALL dejar ambos en `false`. SHALL NOT ofrecer estos
campos en el formulario de creación. Listados y mutaciones SHALL
respetar R-TEN-05.

#### Scenario: Alta sin flags
- **WHEN** un actor autorizado crea un producto con nombre y tipo
- **THEN** el producto queda con `stock_management` y
  `batch_management` en `false`

#### Scenario: Create no muestra flags
- **WHEN** un actor abre el formulario de creación de producto
- **THEN** no ve `stock_management` ni `batch_management`

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta actualizar flags de un producto de otra
  company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Solo producto físico
Los flags SHALL aplicar solo a artículos tipo producto físico.
SHALL NOT aplicar a servicios. Un servicio SHALL permanecer con
ambos flags en `false`.

#### Scenario: Servicio sin flags
- **WHEN** se edita un producto tipo servicio
- **THEN** no se ofrecen `stock_management` ni `batch_management`
  y ambos permanecen en `false`

#### Scenario: Update servicio no activa flags
- **WHEN** se envía un update de servicio con flags verdaderos
- **THEN** ambos flags permanecen en `false`

### Requirement: Lotes dependen de stock
`batch_management` SHALL poder marcarse solo si
`stock_management` es verdadero. Si `stock_management` es falso,
el sistema SHALL persistir `batch_management = false` y SHALL NOT
mostrar el campo de lotes.

#### Scenario: Sin stock no hay lotes
- **WHEN** un producto físico tiene `stock_management` falso
- **THEN** `batch_management` queda `false` y el campo de lotes
  no se muestra

#### Scenario: Con stock se puede marcar lotes
- **WHEN** un producto físico tiene `stock_management` verdadero
- **THEN** se puede marcar o desmarcar `batch_management`

#### Scenario: Apagar stock apaga lotes
- **WHEN** un producto físico con lotes activos guarda
  `stock_management` falso
- **THEN** `batch_management` queda `false`

### Requirement: Persistencia en este corte con catalogue.update
En este corte, activar o desactivar `stock_management` y
`batch_management` SHALL exigir `catalogue.update`. SHALL NOT
crear Functionality de Batch ni exigir `batch.create`. URIs de
Edit SHALL cumplir R-URL-01 bajo `/admin/products`.

#### Scenario: Editor de catálogo guarda flags
- **WHEN** un actor con `catalogue.update` guarda el tab General
  de un producto físico
- **THEN** se persisten `stock_management` y `batch_management`
  según las reglas de este capability

#### Scenario: Sin catalogue.update
- **WHEN** un actor sin `catalogue.update` intenta guardar flags
- **THEN** recibe 403

### Requirement: Fuera de alcance de este corte
Catalog SHALL NOT crear pantallas de lote.
El CRUD visible de `Lot` SHALL vivir en
Inventory (`inventory-lots`). Catalog SHALL
seguir persistiendo `batch_management`.
Siguen fuera kardex, reservas, nº de serie
e Index de flags en Catalog.
Este capability SHALL NOT gestionar pantallas de kardex,
reservas, nº de serie, Index de flags
ni Functionality Batch. El lote de arranque oculto
cuando `batch_management` es `false` SHALL vivir en
`inventory-stock-lots`. El
kardex persistible SHALL vivir en `inventory-stock-kardex`.
Apagar `batch_management` con lotes existentes SHALL
seguir permitido.

#### Scenario: Sin kardex ni Index
- **WHEN** se revisan rutas y UI de Catalog
- **THEN** no hay kardex ni columnas nuevas
  en el Index de productos

#### Scenario: Lote oculto fuera de Catalog
- **WHEN** un producto físico guarda
  `batch_management` falso
- **THEN** Catalog no crea pantallas de lote; el
  maestro de lote vive en Inventory

#### Scenario: Catalog sin CRUD de lotes
- **WHEN** se revisan rutas de Catalog
- **THEN** no hay alta ni listado de lotes

#### Scenario: Flag on no abre Catalog
- **WHEN** un producto guarda
  `batch_management` verdadero
- **THEN** Catalog no crea pantallas de lote
