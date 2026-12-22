<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-22-catalogue-product-stock-flags
Rule: 10-architecture
Summary: Tras el CRUD de almacenes, marcar en el producto si acepta
    gestión de stock y, solo entonces, si acepta gestión de lotes.
    Flags booleanos en `products`; solo producto físico; solo Edit,
    tab General.
Goals:
- Añadir a `products` los booleanos `stock_management` y
  `batch_management`, ambos default `false`.
- Solo aplican a artículos tipo producto físico (`physical`). No
  aplican a servicios.
- No incluir estos campos en el formulario de creación. El alta
  nace con ambos en `false`.
- Incluirlos solo en edición, tab de información general.
- Naming de lotes: `batch_management`.
- Sin gestión de stock, lotes no se muestra y se persiste
  `batch_management = false` (opción limpia aceptada).
- En este corte, guardar ambos flags con `catalogue.update`, como
  el resto del tab General.
- Ahora solo se marca si el producto acepta o no.
NonGoals:
- Index / filtros / columnas nuevas en el listado de productos.
- Kardex, stock, reservas, CRUD de lotes, nº de serie.
- Functionality de Batch (va más adelante).
- Permiso `batch.create` (fue sugerencia, no regla).
- Separar ya los permisos de stock/lotes respecto de producto
  (se aplaza; en este corte se usa `catalogue.update`).
- Candados al apagar flags cuando existan movimientos (más
  adelante).
- Implementar el lote único oculto cuando `batch_management` es
  `false` (adelanto futuro, no este corte).
- Reabrir almacenes, pricing, Premium, Mis centros de coste.
Skills:
- openspec-propose
- tenancy-rbac
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-22. Tras
  `c2026-12-22-stocks-stores` (CRUD Store archivado).
- v1: `products.stock_management` y `products.batch`, default 0.
  Stock solo en ficha de producto físico. Checkbox de lotes
  comentado en UI v1. En v1 el toggle de stock era Super Admin;
  no se porta ese candado.
- Luis: los permisos de producto no son necesariamente los de
  stock; deben ir separados. En este corte se eligió guardar con
  `catalogue.update` y separar cuando existan las Functionalities
  de stock/lotes.
- Volver a permisos de lotes cuando se construya Batch.
  `batch.create` no es regla.
- Adelanto futuro (no alcance): de manera oculta todos los
  productos tendrán gestión de lotes; los que marquen
  `batch_management = false` tendrán un único lote oculto.
- Producto: tipo inmutable tras el alta; Create sigue nombre+tipo.
- R-URL-01: Edit de producto ya vive bajo `/admin`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Flags de stock y lotes en products
El sistema SHALL persistir en `products` los booleanos
`stock_management` y `batch_management`, ambos con default `false`.
El alta SHALL dejar ambos en `false`. SHALL NOT ofrecer estos
campos en el formulario de creación.

#### Scenario: Alta sin flags
- **WHEN** un actor autorizado crea un producto con nombre y tipo
- **THEN** el producto queda con `stock_management` y
  `batch_management` en `false`

#### Scenario: Create no muestra flags
- **WHEN** un actor abre el formulario de creación de producto
- **THEN** no ve `stock_management` ni `batch_management`

### Requirement: Solo producto físico
Los flags SHALL aplicar solo a artículos tipo producto físico.
SHALL NOT aplicar a servicios. Un servicio SHALL permanecer con
ambos flags en `false`.

#### Scenario: Servicio sin flags
- **WHEN** se edita un producto tipo servicio
- **THEN** no se ofrecen `stock_management` ni `batch_management`
  y ambos permanecen en `false`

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

### Requirement: Persistencia en este corte con catalogue.update
En este corte, activar o desactivar `stock_management` y
`batch_management` SHALL exigir `catalogue.update`. SHALL NOT
crear Functionality de Batch ni exigir `batch.create`.

#### Scenario: Editor de catálogo guarda flags
- **WHEN** un actor con `catalogue.update` guarda el tab General
  de un producto físico
- **THEN** se persisten `stock_management` y `batch_management`
  según las reglas de este capability

## MODIFIED Requirements

### Requirement: Edit con tabs y tab General
La ficha de edición SHALL seguir usando layout con tabs. El tab
de información genérica SHALL incluir, además de lo ya vigente,
`stock_management` y `batch_management` cuando el producto sea
físico, según las reglas de flags de este change.

#### Scenario: Físico ve flags en General
- **WHEN** un actor abre la edición de un producto físico
- **THEN** en el tab General ve `stock_management` y, si el stock
  está activo, `batch_management`
