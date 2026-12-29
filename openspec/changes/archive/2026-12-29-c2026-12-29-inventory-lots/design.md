# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-29-inventory-lots.md`.
Kardex, Index, alta, histórico y puesto ya
archivados. `result` hoy = última línea
producto+almacén. `StockTotal` copia ese
`result`. El puesto no conoce lote.

E2E §4: **N/A**.

Huecos cerrados en propose (el brief los
dejaba a 10): naming `Lot` / `lot_id` según
glosario; este corte asigna lote por detrás
también si `batch_management` es verdadero,
porque patrones, alta manual y selector
quedan fuera.

## Goals / Non-Goals

**Goals:**

- Persistencia `Lot` + `stocks.lot_id`.
- `result` por producto+almacén+lote.
- Asignación oculta y FIFO en el puesto.
- Lecturas de almacén = suma de lotes.

**Non-Goals:**

- UI de lote, patrones, renombrar `1`.
- Caducidad, FEFO, CTA Configuración.
- Functionality nueva o menú.
- Series, OT, reservas.

## Decisions

### D1 — Naming

- Entidad `Lot`, tabla `lots`, FK
  `stocks.lot_id`. Glosario manda sobre
  `batch` de v1.
- Código de lote: `lots.code` string.
- Alternativa `Batch` / `batch_id`:
  descartada (glosario `Lot`).

### D2 — Maestro

- `BelongsToCompany`, `Auditable`,
  `SoftDeletes` (playbook; no es kardex).
- Unique `(company_id, product_id, code)`.
- Sin columna de saldo ni `initial_qty`.
- Sin `expiry_date` ni `work_order_id`
  en este corte.
- El lote nace en la Action de alta de
  stock, no al crear el producto.
- Sin HTTP CRUD. Policy de `Lot` para
  aislamiento; sin rutas nuevas.
- Alternativa nacer lote al activar
  stock: descartada (Luis: nace con la
  primera cantidad).

### D3 — Código `1`

- Constante de arranque `1`. Lo crea
  solo el sistema.
- Unique por producto: dos productos
  pueden tener `1`.
- Cualquier alta manual futura de `1`
  se rechaza. El renombrado posterior
  no libera `1`.
- Alternativa código interno tipo
  `__default__`: descartada (Luis: `1`).

### D4 — Corte sin lotes visibles

- Aunque `batch_management` sea
  verdadero, este corte no pide lote:
  misma asignación oculta (último
  creado / FIFO / `1` si no hay lote).
- Encender el flag no crea lotes
  nombrados hasta el change de
  patrones/manual.
- Alternativa bloquear stock si el
  flag está on: descartada (rompería
  Inventario).

### D5 — Kardex

- `stocks.lot_id` NOT NULL, FK
  `restrictOnDelete`.
- `stocks.operation_group_id` UUID
  nullable: mismo gesto FIFO/traspaso
  comparte grupo. Una línea suelta
  puede ir sin grupo o con grupo propio.
- Kardex sigue sin soft delete
  (excepción R-BD-03).
- `result` = última línea de
  producto+almacén+lote ± qty.
- Lock: almacén + producto; leer
  última línea de cada lote tocado.

### D6 — Saldo de almacén

- Ya no se lee la última línea de
  producto+almacén.
- Saldo vigente de un lote en un
  almacén = `result` de su última
  línea allí.
- Saldo de almacén = suma de esos
  `result` (ceros y negativos).
- `StockTotal.total` guarda esa suma
  al apuntar.
- Index, puesto y tab Existencias
  leen `StockTotal` o la misma suma.
- Celda sigue siendo suma con signo
  de qty; no hay `result` por celda.
- Alternativa `result` de almacén +
  suma de qty por lote: descartada
  (Luis: `result` por lote).

### D7 — Asignación y FIFO

- Entrada y `y`: último lote creado
  del producto (`lots.id` desc). Si
  no hay, crear `1`.
- Salida: FIFO por primera entrada
  de ese lote en ese almacén (y
  celda si mapa). Consumir `result`
  > 0; si falta, negativo en el
  último lote tocado.
- Traspaso: FIFO en origen; destino
  suma los mismos `lot_id` y qty.
- Un gesto → N líneas mismo
  `operation_group_id`.
- Este corte no aplica FEFO.

### D8 — Lecturas UI existentes

- Index, histórico, últimos 5 y
  detalle de celdas: sin columna de
  lote ni selector.
- Histórico: columna saldo = `result`
  de la línea (ahora saldo de lote).
- Últimos 5: siguen listando líneas;
  un FIFO puede ocupar varias.
- Puesto: saldos de almacén = suma
  de lotes.

### D9 — Datos de prueba

- Apply MAY borrar `stocks` y
  `stock_totals` de la BD local de
  trabajo. Luis: son pruebas.
- Prohibido `migrate:fresh` /
  `db:wipe`.
- Tests usan su BD (`RefreshDatabase`).

### D10 — Flags

- `batch_management` sigue en
  Catalog. Inventory lee el flag
  para ocultar `1`; no cambia el
  form de producto.
- Apagar el flag con varios lotes:
  permitido; no fusionar lotes.

## Excepciones a standards

- Ninguna. Kardex sigue la excepción
  ya documentada de R-BD-03.

## Risks / Trade-offs

- [Index leía última línea] → pasar
  lecturas a `StockTotal` / suma.
- [FIFO parte un gesto] → grupo UUID;
  últimos 5 pueden verse más densos.
- [Histórico muestra saldo de lote] →
  con un solo lote `1` coincide con
  el almacén; con varios, la columna
  es saldo de lote hasta un corte UI.
- [Flag on sin lotes nombrados] → D4;
  documentado hasta patrones.
- [Borrar kardex local] → solo
  `stocks`/`stock_totals` de prueba;
  nunca wipe.

## Migration Plan

- Crear `lots`; añadir `lot_id` y
  `operation_group_id` a `stocks`.
- Vaciar kardex y consolidado de
  prueba; no backfill.
- Rollback: quitar columnas y tabla
  `lots` si no hay líneas nuevas.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. Naming, corte sin UI de
lote y `result` por lote quedan
cerrados. Luis revisa D1–D10 antes
de apply.

Recordatorios (no este change):
patrones + alta manual; renombrar
`1`; `expiry_management` / FEFO /
fecha obligatoria; CTA Configuración
y bloqueo de caducados.
