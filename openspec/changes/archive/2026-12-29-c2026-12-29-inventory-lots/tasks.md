# Tasks

## 1. Docs (playbook §1 / §8)

- [x] 1.1 Verificar ficha Inventory, glosario `Lot`,
      module-map, Catalog y capabilities-map frente a
      specs; ajustar solo si 20 detecta desvío

## 2. Datos (playbook §3)

- [x] 2.1 Migración `lots`: `company_id`, `product_id`,
      `code`, unique `(company_id, product_id, code)`,
      soft deletes, `created_by`/`updated_by`. Verificar
      `php artisan migrate` en BD local sin
      `migrate:fresh`
- [x] 2.2 Migración `stocks`: `lot_id` NOT NULL FK
      restrict, `operation_group_id` UUID nullable.
      Verificar esquema y que `lot_id` no admite null
      en líneas nuevas
- [x] 2.3 Modelo `Lot` (`BelongsToCompany`,
      `Auditable`, `SoftDeletes`) + factory. Verificar
      factory crea lote de la company
- [x] 2.4 Vaciar `stocks` y `stock_totals` de prueba
      en BD local de trabajo (Luis: son pruebas).
      Verificar recuento 0. Prohibido `migrate:fresh`
      / `db:wipe`

## 3. Backend maestro y kardex (playbook §4)

- [x] 3.1 Policy `Lot`: pertenencia a company de
      sesión. Sin rutas HTTP de lote. Verificar test
      R-TEN-05: company A no lee lote de B
- [x] 3.2 Constante código `1` reservado; alta manual
      o informada de `1` se rechaza. Verificar unit o
      feature del rechazo
- [x] 3.3 Primera cantidad crea lote `1` si el
      producto no tiene lotes. Verificar feature:
      producto sin movimientos no tiene lote; tras
      entrada existe `1`
- [x] 3.4 `RecordStock`: `lot_id` en la línea;
      `result` = última línea producto+almacén+lote
      ± qty. Verificar feature saldo de lote −2
- [x] 3.5 Entrada y `y` al último lote creado.
      Verificar feature con dos lotes de prueba
- [x] 3.6 Salida FIFO: varias líneas, mismo
      `operation_group_id`, antigüedad en almacén
      (y celda si mapa). Verificar feature 6+8 →
      salida 10 parte 6 y 4
- [x] 3.7 Descubierto negativo en el último lote
      tocado. Verificar feature salida 15 con 10
- [x] 3.8 `TransferStock`: FIFO origen; destino
      mismos lotes y qty. Verificar feature traspaso
      10 → 6+4 en destino
- [x] 3.9 `StockTotal.total` = suma de `result`
      vigentes de lotes. Verificar feature Index /
      consolidado 7+4 = 11
- [x] 3.10 V-01: apunte de stock crea/mueve lote y
      cuadra `StockTotal`. Verificar test de
      integración kardex + consolidado
- [x] 3.11 V-21 y 403: POST
      `/admin/stocks/inventory` sigue
      `inventory.create` y `module:stocks`.
      Verificar Feature existentes + sin permiso
- [x] 3.12 R-TEN-05: línea y lote de otra company
      no se apuntan ni listan. Verificar feature
      cruzado

## 4. Lecturas y UI existente (playbook §5)

- [x] 4.1 `StockBalance` / Index / puesto / tab
      Existencias: saldo de almacén = suma de lotes,
      no última línea producto+almacén. Verificar
      Feature Index 11 y puesto sin campo lote
- [x] 4.2 Histórico: columna saldo = `result` de
      lote; sin columna lote. Verificar Feature
      saldo −2 de la línea
- [x] 4.3 Puesto y form: no piden lote. Verificar
      GET `/admin/stocks/inventory/movements` sin
      selector de lote
- [x] 4.4 i18n: sin claves nuevas de UI de lote.
      Verificar pantallas existentes siguen en
      es/en/ca

## 5. Tests de flags y arranque

- [x] 5.1 Producto `batch_management` falso: UI no
      muestra código `1`. Verificar Feature puesto
- [x] 5.2 Apagar `batch_management` con varios
      lotes: flag off y saldos de lote intactos.
      Verificar Feature update producto
- [x] 5.3 Producto con `batch_management` verdadero
      en este corte: el puesto tampoco pide lote.
      Verificar Feature alta oculta

## 6. Cierre técnico

- [x] 6.1 Pint + PHPStan en verde sobre lo tocado.
      Verificar `vendor/bin/pint --dirty` y
      `vendor/bin/phpstan analyse`
- [x] 6.2 Tests del change en verde. Verificar
      `php artisan test --compact` de lotes,
      kardex, inventario, alta, histórico, puesto
- [x] 6.3 E2E §4: N/A (no toca login, documento
      comercial, LineItems, ni portal). Verificar
      design declara N/A

## 7. Correcciones 25

- [x] 7.1 FIFO con mapa consume saldo de lote en la celda
      elegida; `lotResult` de almacén intacto para el
      appender — Feature contraejemplo A/B
- [x] 7.2 Feature descubierto con mapa y traspaso con mapa
      en origen (6+4)
- [x] 7.3 i18n `kardex_lote_codigo_reservado` en orden A–Z
      es/en/ca — `I18nJsonTest`
- [x] 7.4 Puesto: saldos de almacén set-based; sin
      `storeBalance` en el bucle
- [x] 7.5 Index sortable sin `result`; Inventory.md sin
      «propuesta»
- [x] 7.6 Pint dirty + PHPStan + suites de § Verificación

## Workflow follow-up

- Revisión humana de Luis (D1–D10) antes de apply.
- Recordar changes posteriores: patrones + alta
  manual; renombrar lote `1`; caducidad/FEFO;
  CTA Configuración.
- Archive tras 25 (y 40 si aplicara).
