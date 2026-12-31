# Proposal

## Why

El maestro `Lot` y el kardex con lote ya existen,
pero el usuario no ve ni elige lotes. Con
`batch_management` hace falta un CRUD, alta
manual de lotes vacíos y selector en el puesto.
Sin eso, un código propio no se puede usar.

## What Changes

- Functionality `lots` bajo Module `stocks`,
  menú Lotes tras Inventario. URIs
  `/admin/stocks/lots*` (R-URL-01).
- Index por producto (`batch_management`) con
  sublíneas de lotes: código, alta, saldo,
  almacenes con saldo (incluye Inactive no
  borrados), acciones Ver (histórico del lote,
  `lots.viewAny`) y Eliminar solo si el saldo
  es 0 en todos los almacenes. Neto company 0
  con `+5/−5` no basta. Sin Edit. Delete
  redirige al Index con flash de éxito.
- Alta manual de lote vacío. Código
  `A–Z a–z 0–9 - _`, máx. 50; `1` reservado
  (`01` sí vale); único case-insensitive por
  producto (`LOWER(code)`). Create carga los
  productos elegibles como props de página.
  El código no se modifica.
- Lotes nombrados MAY nacer vacíos. La cantidad
  entra solo con movimiento `qty > 0`.
- Puesto: con flag, entrada y devolución exigen
  lote (elegir o crear). Salida y traspaso:
  lote opcional; si no, FIFO. Sin flag: igual
  que hoy (lote `1` oculto).
- El lote `1` MAY mostrarse si el flag está on.

## Capabilities

### New Capabilities

- `inventory-lots`: Functionality, menú, CRUD
  de Lotes, listado por producto, histórico
  del lote y alta manual.

### Modified Capabilities

- `inventory-stock-lots`: lotes vacíos; `1`
  visible con flag; selector y FIFO con lote
  elegido.
- `inventory-stock-movements`: el puesto pide
  lote si `batch_management`.
- `inventory-stock-entry`: alta HTTP informa
  o crea lote con el flag on.
- `inventory-stock-history`: histórico de un
  lote; el de producto sigue sin columna lote.
- `stocks-module`: Functionality `lots` y
  rutas `/admin/stocks/lots*`.
- `catalogue-product-stock-flags`: Catalog
  sigue sin CRUD de lotes; el maestro visible
  vive en Inventory.

## Impact

- UI Lotes + selector en el puesto.
- `RecordStock` / `TransferStock` aceptan
  `lot_id` o alta de código en entradas.
- Policy `Lot` pasa a `lots.*`.
- Ficha Inventory, glosario, module-map.
- E2E §4: N/A.
- Fuera: patrones, renombrar, caducidad/FEFO,
  OT, series.
