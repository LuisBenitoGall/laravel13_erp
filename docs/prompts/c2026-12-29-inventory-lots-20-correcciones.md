Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-29-inventory-lots
Origen: informe 25-architecture-review (**RETURN TO IMPLEMENTATION**).
Este apply cierra **todos** los hallazgos de ese 25 que son de 20:
  1 HIGH + 2 MEDIUM + los LOW de sort Index, test FIFO con mapa y
  rótulo de Inventory.md. El LOW de living specs **no** entra: el
  sync canónico es de 30-archive. El LOW de `lots.code` varchar(255)
  **no** entra: D1 dice `string` y no fija longitud; 20 no inventa 32/64.
No reabrir Functionality, menú, CRUD de lote, UI de lote, D1–D10,
  código reservado `1`, asignación oculta (último creado / FIFO /
  `1`), `result` por lote, Index/`StockTotal` = suma, R-TEN-05,
  V-21 del POST, ni NonGoals (patrones, caducidad, FEFO, series).
Contrato: `openspec/changes/c2026-12-29-inventory-lots/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
  (D5 `result` = última línea producto+almacén+lote; D6 celda =
  suma con signo, **sin** `result` por celda; D7 FIFO por primera
  entrada en almacén **y celda si mapa**, consumir saldo > 0;
  spec `inventory-stock-lots`: «Con mapa, el FIFO SHALL acotarse
  a la celda elegida»).
No reescribas proposal.md, design.md ni specs del change.
No toques `openspec/specs/` living.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.
Pest: **un fichero por comando**. No lances varios paths a la vez.
Rama: el change se trabaja en `c2026-12-29-inventory-lots`. Si no
  estás en esa rama, o el working tree mezcla cambios ajenos que
  no puedas aislar, **para y avisa a Luis**. No commitees, no
  hagas stash, no cambies a `main`.

## Contexto

Oleada de lotes ya persiste maestro `Lot`, `stocks.lot_id` NOT NULL,
asignación oculta y lecturas de almacén como suma de lotes. El 25
devolvió el corte porque el FIFO con mapa lista candidatos de la
celda y consume el `result` de almacén+lote.

Pest de contraste del 25 (verdes; sqlite **no** cubre el HIGH
porque `LotTest` solo prueba FIFO sin mapa):

- `LotTest` 19; `StockTest` 18; `InventoryTest` 51
- `StockEntryTest` 33; `StockHistoryTest` 23; `StockMovementsTest` 27
- `InventoryStockBalanceTest` 4; `AdminUriPrefixTest` 3
- PHPStan 0; Pint dirty OK
- `route:list --path=admin/stocks/inventory` = 11 rutas, todas
  `/admin`, sin URI de lote
- `I18nJsonTest` **rojo** (orden A–Z)
- `EntityCompletenessTest` rojo preexistente, ajeno a `Lot`

Evidencia 25 (no reabrir el diagnóstico):

1. `StockLotAllocator::fifoLotIds` filtra `store_bin_id` si hay mapa.
   `allocateOutbound` llama `lotResult($productId, $storeId, $lotId)`
   **sin** celda. Ese `lotResult` es la última línea
   producto+almacén+lote (D5). No es el saldo de la celda.
2. Contraejemplo obligatorio: almacén con mapa. Lote `1` entra 6
   en celda A y 10 en celda B (`result` de lote en almacén = 16).
   Lote `L-2` entra 8 en A. Salida 10 desde A. El FIFO de celda
   debe restar **6** del lote `1` y **4** de `L-2`. La
   implementación actual resta **10** del lote `1` porque su
   `result` de almacén es 16, y deja en la celda A cantidades
   que pertenecen a B.
3. `lang/{es,en,ca}.json` colocan `kardex_lote_codigo_reservado`
   justo después de `kardex_hueco_inactivo`.
4. `InventoryController::productStoreRows` recorre almacenes Active
   y llama `storeBalance` por fila. Tras este corte cada llamada
   hace `latestStoreLine` + `sumLotResults` (MAX id por lote + SUM).

Hallazgos a cerrar (todos obligatorios en este apply):

1. **HIGH** — Con mapa, salida y traspaso consumen el saldo de
   lote **en la celda elegida**, no el `result` de almacén.
2. **MEDIUM** — Clave i18n `kardex_lote_codigo_reservado` en
   orden A–Z en es/en/ca.
3. **MEDIUM** — Saldos del puesto sin N+1 de `storeBalance`.
4. **LOW** — `InventoryTableRequest` deja de ordenar por
   `stocks.result` de la línea representante; el Index muestra
   `quantity` de `StockTotal`.
5. **LOW** — Feature FIFO y descubierto **con mapa**, y traspaso
   con mapa en origen.
6. **LOW** — `docs/modules/Inventory.md` deja de rotular lotes
   como propuesta.

Fuera de este apply: rojo preexistente de `EntityCompletenessTest`.
No acortar `lots.code`. No sync living specs.

## Qué hacer

### 1. FIFO con mapa acotado a la celda (HIGH — obligatorio)

Causa: D6 prohíbe `result` por celda. El saldo de una celda sigue
siendo suma con signo de `qty`. D7 y la spec exigen que, con mapa,
el FIFO y las cantidades consumidas vivan en la celda elegida.
Hoy el orden de lotes ya puede filtrar la celda; la cantidad
disponible no.

En `app/Domains/Inventory/Support/StockLotAllocator.php`:

- Conservar `lotResult($productId, $storeId, $lotId)` **sin**
  celda. `StockLineAppender` lo usa para escribir `result` de
  producto+almacén+lote (D5). **Prohibido** cambiar la firma de
  `lotResult` para filtrar `store_bin_id`. **Prohibido** guardar
  un `result` de celda en `stocks`.
- `allocateOutbound(..., ?int $binId, ...)`:
  - `$binId === null` (almacén sin mapa): cantidades disponibles
    = `lotResult` de almacén+lote, igual que hoy. Los Feature
    actuales 6+8 → 10 y descubierto 15/10 **siguen verdes**.
  - `$binId !== null` (almacén con mapa): cantidades disponibles
    de cada lote = suma con signo de líneas de ese
    producto+almacén+**celda**+lote. Reutilizar
    `StockBalance::signedQtySql()` (o el mismo CASE `s` suma /
    `r` resta). Formato decimal de cantidad, escala 3.
  - Un lote con disponible ≤ 0 en ese ámbito se salta.
  - Consumir `min(disponible, restante)`. Si falta, el resto
    va al último lote tocado de **ese** ámbito (spec: el
    descubierto queda negativo en el último lote tocado).
  - Si el ámbito no tiene ningún lote con entrada, el fallback
    actual (`lastCreatedOrStartup`) se conserva.
- `fifoLotIds`: con `$binId`, el orden sigue siendo la primera
  línea `Sum` de ese lote **en esa celda** (`MIN(id)`). Sin mapa,
  primera `Sum` en el almacén. No cambies el criterio de
  antigüedad.
- `RecordStock` ya pasa `$binId` de `resolveBinId`.
  `TransferStock` ya pasa `$originBinId`. No hace falta otra
  API. Tras el arreglo, ambos gestos heredan el FIFO de celda.
- El `result` escrito en cada línea de salida/traspaso sigue
  siendo el saldo de lote **en el almacén** tras restar esa
  qty (D5). Ejemplo del contraejemplo: almacén lote `1` pasa
  de 16 a 10; lote `L-2` de 8 a 4; `StockTotal` = 14. Celda A
  queda 4 (todo `L-2`). Celda B sigue 10 del lote `1`.
- Un gesto FIFO sigue generando N líneas con el mismo
  `operation_group_id`.
- Lock actual producto+almacén se conserva (D5).

Criterio de código (obligatorio): en `allocateOutbound`, la rama
con `$binId !== null` **no** llama a `lotResult` para decidir
cuánto tomar. Grep: la toma con mapa usa suma con signo de la
celda. `lotResult` sigue existiendo y lo usa el appender.

Criterio de aceptación Feature en `LotTest` (setup mapped, como
`StockEntryTest`: `Store::factory()->hasMap()`, zona y dos
`StoreBin` Active A y B):

- Contraejemplo del 25, `RecordStock` (no HTTP obligatorio, sí
  Action):
  1. Entrada 6 lote implícito `1` en A.
  2. Entrada 10 mismo lote `1` en B.
  3. Crear `Lot` `L-2` del producto; entrada 8 en A (va al
     último lote creado = `L-2`).
  4. Salida `SM` qty 10 en **celda A**.
  5. Exactamente 2 líneas de esa salida, mismo
     `operation_group_id`: primera qty `6.000` lote `1`;
     segunda qty `4.000` lote `L-2`.
  6. Último `result` de lote `1` en el almacén = `10.000`.
     Último `result` de `L-2` = `4.000`.
     `storeBalance` / `StockTotal` = `14.000`.
  7. `binProductBalance` de A = `4.000`. De B = `10.000`.
- El mismo setup **sin** el arreglo actual fallaría: tomaría
  10 del lote `1`. El test nuevo es la prueba del HIGH.
- Descubierto con mapa: celda A con lote `1` = 6 y `L-2` = 4
  (sin meter stock de esos lotes en otra celda, o con el
  contraejemplo completo si B no interviene en la salida).
  Salida 15 desde A. Los lotes del ámbito A se vacían en
  cuanto a disponible positivo; el último lote tocado
  (`L-2`) queda con `result` de **almacén** en `-5.000` más
  lo que ese lote tuviera fuera de A. Si el setup es solo A:
  lote `1` `result` `0.000`, `L-2` `-5.000`, almacén `-5.000`.
- Traspaso con mapa en origen: mismo contraejemplo de celdas
  A/B; traspasar 10 desde A. Destino (con o sin mapa; si tiene
  mapa, informar celda destino) recibe 6 del lote `1` y 4 de
  `L-2`. Origen almacén queda 14. Destino suma 10.
- FIFO sin mapa 6+8 → 10: no lo reescribas; tiene que seguir
  verde.
- Puesto HTTP: no pidas lote. Si cubres el contraejemplo por
  `POST stocks.inventory.store`, el body lleva `store_bin_id`
  de A y **no** `lot_id`.

Prohibido:

- Inventar `result` por celda o columna nueva.
- Pedir lote en el puesto.
- Usar saldo de almacén como disponible cuando hay celda.
- “Arreglar” el HIGH cambiando solo el test.

### 2. Orden A–Z de i18n (MEDIUM — obligatorio)

`frontend.md` R-FE-05 y `I18nJsonTest`: claves A–Z. No cambies
los textos.

En `lang/es.json`, `lang/en.json` y `lang/ca.json`, mover el
bloque `kardex_lote_codigo_reservado` para que quede **después**
de `kardex_hueco_requerido` y **antes** de
`kardex_producto_no_encontrado`.

Orden exacto del tramo:

```text
kardex_hueco_inactivo
kardex_hueco_no_de_este_almacen
kardex_hueco_no_permitido
kardex_hueco_requerido
kardex_lote_codigo_reservado
kardex_producto_no_encontrado
```

No añadas claves de UI de lote (task 4.4). La clave backend
ya existe; solo se reordena.

Criterio: `I18nJsonTest` verde (un fichero, un comando).

### 3. Puesto: saldos de almacén sin N+1 (MEDIUM — obligatorio)

`productStoreRows` lista todos los almacenes Active. Cada
`storeBalance` hace existencia de última línea + suma de
`result` vigentes por lote.

- En `StockBalance` (o `StockTotalSync` si reutilizas la suma),
  un método set-based que, dado `productId` y la lista de
  `store_id` Active, devuelva el saldo D6 de cada almacén:
  suma de `result` de la última línea de cada lote. Almacén
  sin líneas → `0.000` (el puesto ya muestra 0, spec
  almacenes del artículo).
- `productStoreRows` **deja de llamar** `storeBalance` dentro
  del `map`. Una o dos queries agrupadas, no N.
- Show (`quantity` de un solo almacén) puede seguir usando
  `storeBalance`. No hace falta reescribir el Show.
- Semántica intacta: Index 7+4 = 11; puesto sin campo lote;
  `LotTest` de Index/puesto sigue verde.
- Criterio de código: el `map` de `productStoreRows` no
  contiene `storeBalance(`.

Sin índice nuevo. Sin migración.

### 4. Sort del Index (LOW — obligatorio)

D6/D8: la columna visible de saldo del Index es `quantity`
(`stock_totals.total`). `indexQuery` alias
`COALESCE(stock_totals.total, 0) as quantity`.

`InventoryTableRequest::$sortable` incluye `result`.
`orderBy('result')` ordena `stocks.result` de la línea
representante (MAX id producto+almacén), que ahora es el
`result` de **un** lote, no el saldo del Index.

- Quitar `result` de `InventoryTableRequest::$sortable`.
- Conservar `product_name`, `store_name`, `quantity`
  (y `product_id` / `store_id` si ya estaban).
- **No** quites `result` de `InventoryHistoryTableRequest`:
  el histórico muestra `result` de la línea (D8, saldo de lote).
- Feature: `GET stocks.inventory.table` con
  `sort=[{"field":"quantity","dir":"desc"}]` → 200.
  Sort `result` en Index: el `TableRequest` lo descarta o
  no lo aplica; no hace falta 422.

### 5. Inventory.md (LOW — obligatorio)

`docs/modules/Inventory.md` encabezado
`**Entra (propuesta, lotes maestro+kardex):**`

- Cambiar el rótulo a oleada/corte de este change, p. ej.
  `**Entra (lotes maestro+kardex):**` o
  `**Entra (en curso, lotes maestro+kardex):**`.
- No reescribas el resto de la ficha. No toques living specs.
- No marques el change como archivado.

### 6. Tasks

En `openspec/changes/c2026-12-29-inventory-lots/tasks.md`:

- No desmarcar 1.1–6.3.
- Añadir bloque 7 (correcciones 25):

```
## 7. Correcciones 25

- [ ] 7.1 FIFO con mapa consume saldo de lote en la celda
      elegida; `lotResult` de almacén intacto para el
      appender — Feature contraejemplo A/B
- [ ] 7.2 Feature descubierto con mapa y traspaso con mapa
      en origen (6+4)
- [ ] 7.3 i18n `kardex_lote_codigo_reservado` en orden A–Z
      es/en/ca — `I18nJsonTest`
- [ ] 7.4 Puesto: saldos de almacén set-based; sin
      `storeBalance` en el bucle
- [ ] 7.5 Index sortable sin `result`; Inventory.md sin
      «propuesta»
- [ ] 7.6 Pint dirty + PHPStan + suites de § Verificación
```

Marcar `[x]` solo con evidencia.

## Verificación

Pest **un fichero por comando**:

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/LotTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/InventoryTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockEntryTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockHistoryTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockMovementsTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/InventoryStockBalanceTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/I18nJsonTest.php
```

Pint dirty + PHPStan sobre PHP tocado.

Grep / asserts de cierre:

- `allocateOutbound` con `$binId !== null` no usa `lotResult`
  para la cantidad a tomar.
- `StockLineAppender` sigue llamando `lotResult` sin celda.
- `LotTest` contiene el contraejemplo mapped A/B (6+10+8,
  salida 10 desde A → 6 y 4).
- FIFO sin mapa 6+8 → 10 sigue en `LotTest`.
- `productStoreRows` no llama `storeBalance` en el bucle.
- `InventoryTableRequest` sortable no incluye `result`.
- `InventoryHistoryTableRequest` sortable sigue incluyendo
  `result`.
- Claves i18n del tramo `kardex_hueco_*` / `kardex_lote_*`
  en el orden del §2 en los tres JSON.
- `docs/modules/Inventory.md` no contiene
  `propuesta, lotes`.
- `route:list --path=admin/stocks/inventory` sigue sin
  rutas de lote; URIs bajo `/admin`.
- Puesto / form siguen sin `lot_id` / selector de lote.
- Tasks 1–6 siguen `[x]`; bloque 7 cerrado.

## Fuera de alcance

- UI, CRUD, patrones, selector o columna de lote.
- Renombrar `1`; caducidad; FEFO; series; canvas.
- Functionality nueva, menú, URIs nuevas.
- Reabrir D1–D10, unique de `lots`, `lot_id` NOT NULL.
- Cambiar `result` de kardex a saldo de almacén o de celda.
- Inventar longitud de `lots.code` o migración cosmética.
- Unique `(company_id, product_id, code, deleted_at)`.
- Sync `openspec/specs/` living (30).
- Reescribir proposal.md / design.md / specs del change.
- Vaciar otra vez `stocks` / `stock_totals` locales.
- `migrate:fresh` / `db:wipe`.
- Archive / E2E 40.
- Arreglar `EntityCompletenessTest` preexistente.
- Tocar changes ajenos del working tree.

## Gate de salida

- [ ] Contraejemplo mapped: salida 10 desde A parte 6 del
      lote `1` y 4 de `L-2`; B intacta en 10; almacén 14.
- [ ] FIFO sin mapa 6+8 → 10 sigue verde.
- [ ] Descubierto mapped y traspaso mapped origen cubiertos.
- [ ] `I18nJsonTest` verde.
- [ ] Puesto sin N+1 de `storeBalance`.
- [ ] Index no ordena por `result` de lote representante.
- [ ] Tasks 7.1–7.6 `[x]`; suites listadas verdes;
      Pint + PHPStan; sin archive.

Tras esto: nueva sesión **25-architecture-review**
(re-auditoría). Objetivo: APPROVED o APPROVED WITH
OBSERVATIONS sin HIGH abierto. 20 no archiva.
