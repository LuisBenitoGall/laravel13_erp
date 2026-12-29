# Proposal

## Why

El kardex ya apunta existencias por producto y
almacén, pero no distingue lotes. El catálogo ya
tiene `batch_management`, y el debate cerró que
todo producto con stock lleve lote: si el flag
está apagado, un lote de arranque oculto. Sin
maestro ni `lot_id` en la línea, el puesto no
puede nacer lotes ni regularizar por FIFO.

## What Changes

- Maestro `Lot` por producto y company. El lote
  nace con la primera cantidad; sin movimientos
  no hay lote. El saldo vivo sale del kardex.
- Código de arranque reservado `1`, oculto si
  `batch_management` es falso. `1` no se usa a
  mano.
- **BREAKING** (contrato de saldo): cada línea
  de kardex lleva lote; `result` pasa a ser el
  saldo producto + almacén + lote. El saldo de
  almacén (Index / `StockTotal`) es la suma de
  los `result` vigentes de esos lotes.
- El puesto no pide lote: entrada y `y` al
  último lote creado; salida y traspaso por
  FIFO, varias líneas agrupadas.
- Apagar `batch_management` con varios lotes
  sigue permitido; el sistema regulariza por
  FIFO. La foto al reencender queda en el
  kardex; la UI de aviso no es este corte.
- Las líneas actuales de kardex son pruebas y
  pueden borrarse. Sin `migrate:fresh`.

## Capabilities

### New Capabilities

- `inventory-stock-lots`: maestro de lote,
  lote de arranque `1`, kardex con lote,
  asignación oculta y FIFO.

### Modified Capabilities

- `inventory-stock-kardex`: línea con lote;
  `result` por producto+almacén+lote.
- `inventory-stock-inventory`: saldo de
  almacén = suma de lotes.
- `inventory-stock-history`: el saldo de la
  línea es el `result` del lote; sin columna
  de lote.
- `inventory-stock-entry`: `StockTotal` =
  suma de lotes; alta asigna lote por detrás.
- `inventory-stock-movements`: el puesto no
  pide lote; FIFO/último creado por detrás.
- `catalogue-product-stock-flags`: deja de
  aplazar el lote de arranque oculto.

## Impact

- Datos: tabla `lots`; `stocks.lot_id` y
  agrupación de líneas; lecturas de
  `StockBalance` / `StockTotal`.
- Actions `RecordStock` / `TransferStock`.
- Index, histórico, puesto, existencias de
  almacén: recálculo de saldo, sin UI de lote.
- Ficha Inventory, glosario, module-map.
- Permisos: siguen `inventory.*`. Sin
  Functionality nueva. R-URL-01 intacto.
- E2E §4: N/A.
- Recordatorios fuera de este change:
  patrones de lote, renombrar `1`,
  caducidad/FEFO, CTA Configuración.
