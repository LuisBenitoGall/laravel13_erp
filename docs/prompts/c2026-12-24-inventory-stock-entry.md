<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-24-inventory-stock-entry
Rule: 10-architecture
Summary: Oleada de alta manual de stock: formulario en
    Inventario (por ahora), tipos Active, traspaso entre
    almacenes y StockTotal producto × almacén. El histórico
    de movimientos queda para la oleada siguiente.
Goals:
- Separar en dos oleadas (Luis): primero el alta; el
  histórico después.
- El producto se crea en Catálogo. Cuando hay un primer
  movimiento, ya consta en Inventario (Luis).
- Formulario de movimiento por ahora en Inventario
  (Luis); probablemente cambie más adelante.
- CTA de alta arriba en el Index de Inventario (Luis).
- Campos de este corte: producto, tipo, cantidad,
  almacén y celda si hay mapa. Sin observaciones (Luis).
- Desplegable de tipos: todos los Active (Luis). El
  signo manda: `s`/`y` suman, `r` resta, `x` traspasa.
- `DI` usa el mismo formulario que `EM`/`SM`: un
  almacén, suma (Luis).
- Traspaso `TA`/`x`: origen y destino; cada almacén
  con mapa pide su celda (Luis).
- Traspaso a otra celda del mismo almacén: fuera;
  oleada 11 (Luis: ok).
- Permiso `inventory.create` (Luis).
- `StockTotal` nace en esta oleada (Luis), desglosado
  producto por almacén (Luis). Se escribe al apuntar;
  sin pantalla propia todavía (Luis: ok).
- URIs bajo `/admin` (R-URL-01). Líneas y consolidado
  de la company de sesión (R-TEN-05).
NonGoals:
- Histórico de movimientos por producto y por empresa
  (Luis: oleada siguiente; ventas, compras, traspasos).
- Observaciones, documento, empleado.
- Traspaso interno entre celdas del mismo almacén
  (oleada 11).
- Pantalla de `StockTotal`.
- Lotes, nº de serie, reservas.
- Canvas.
- Mover el formulario fuera de Inventario (queda
  aplazado).
- Migración de datos v1.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-24. Plan:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
- Hoy: oleada 7 archivada. Inventario consulta
  existencias. `RecordStock` apunta `s`/`r`/`y` y
  rechaza `x`. Tipos sembrados `EM`/`SM`/`TA`/`DI`.
  Kardex sin observaciones ni documento. Inventario
  Index solo lista saldo ≠ 0: el alta debe poder
  elegir un producto de Catálogo con
  `stock_management` aunque aún no esté en el Index.
- Luis: primero alta; StockTotal ya; formulario en
  Inventario por ahora; CTA arriba; todos los tipos
  Active; sin observaciones; `inventory.create`;
  traspaso origen+destino con celda si hay mapa.
- No debatido: modal vs página; URI exacta del POST;
  unidad visible en el formulario; si el origen del
  traspaso puede quedar negativo (la 6 permitió
  negativo). 10 no inventa: A/B o pregunta.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01, R-BD-02,
  R-BD-03. `inventory.create` ya se provisiona; hoy no
  hay pantalla que lo use.
- v1: alta en la pantalla de stock; traspaso = resta
  origen + suma destino; StockTotal producto+almacén.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Alta manual desde Inventario
El sistema SHALL ofrecer en el Index de Inventario un
CTA arriba para apuntar un movimiento de stock. SHALL
exigir `inventory.create`. El formulario SHALL pedir
producto, tipo, cantidad, almacén y, si el almacén
tiene mapa, celda. SHALL NOT pedir observaciones. El
producto SHALL poder elegirse aunque aún no figure en
el Index de Inventario.

#### Scenario: CTA visible con create
- **WHEN** un actor con `inventory.create` abre el
  Index de Inventario
- **THEN** ve el CTA de alta arriba

#### Scenario: Sin permiso create
- **WHEN** un actor sin `inventory.create` y sin Super
  Admin intenta apuntar un movimiento
- **THEN** recibe 403

#### Scenario: Producto aún no inventariado
- **WHEN** un actor autorizado apunta el primer
  movimiento de un producto con `stock_management`
- **THEN** el producto pasa a constar en Inventario
  si el saldo resultante es distinto de cero

### Requirement: Tipos Active en el alta
El desplegable de tipos SHALL listar todos los tipos
Active. Un tipo Inactive SHALL NOT ofrecerse. El signo
del tipo SHALL determinar el efecto: `s` e `y` suman,
`r` resta, `x` traspasa entre almacenes. `DI` SHALL
usar el mismo formulario que `EM` y `SM`.

#### Scenario: Lista tipos Active
- **WHEN** un actor autorizado abre el alta
- **THEN** ve todos los tipos Active y no los Inactive

#### Scenario: Devolución interna
- **WHEN** se apunta un tipo `DI` o de signo `y`
- **THEN** el saldo del almacén aumenta

### Requirement: Traspaso entre almacenes
Un tipo de signo `x` SHALL exigir almacén de origen y
de destino distintos. Si un almacén tiene mapa, SHALL
exigir celda de ese almacén. SHALL persistir la resta
en origen y la suma en destino. SHALL NOT traspasar
entre celdas del mismo almacén en este corte.

#### Scenario: Traspaso con mapas
- **WHEN** se traspasa entre dos almacenes con mapa
- **THEN** origen y destino informan cada uno su celda
  y el saldo de origen baja y el de destino sube

#### Scenario: Mismo almacén rechazado
- **WHEN** se intenta un traspaso con el mismo
  almacén de origen y destino
- **THEN** la operación se rechaza

### Requirement: StockTotal al apuntar
Al persistir un movimiento, el sistema SHALL
actualizar `StockTotal` con grano producto + almacén.
Este corte SHALL NOT exponer pantalla de `StockTotal`.

#### Scenario: Consolidado tras entrada
- **WHEN** se apunta una entrada de un producto en un
  almacén
- **THEN** `StockTotal` de ese producto y almacén
  refleja el saldo resultante

#### Scenario: Sin pantalla de consolidado
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay pantalla propia de `StockTotal`

## MODIFIED Requirements

### Requirement: Línea de kardex inmutable con almacén
El sistema SHALL persistir el kardex como histórico
inmutable. Cada línea SHALL tener `store_id` y tipo de
movimiento. SHALL NOT usar soft delete. Producto sin
`stock_management` SHALL NOT generar línea. Producto,
almacén y línea SHALL ser de la company de sesión
(R-TEN-05). Un tipo Inactive SHALL NOT generar línea.
Un almacén Inactive SHALL NOT generar línea. Este
corte de alta SHALL persistir tipos `s`, `r`, `y` y
traspaso `x` entre almacenes distintos.

#### Scenario: Sin stock_management
- **WHEN** se intenta apuntar stock de un producto con
  `stock_management` falso
- **THEN** la operación se rechaza y no hay línea nueva

#### Scenario: Aislamiento tenant
- **WHEN** se apunta o lee una línea de kardex
- **THEN** solo aplica la company de sesión (R-TEN-05)

#### Scenario: Traspaso fuera de este corte
- **WHEN** se intenta apuntar un tipo de signo `x`
- **THEN** la operación se acepta si origen y destino
  son almacenes distintos de la company de sesión

#### Scenario: Almacén Inactive
- **WHEN** se intenta apuntar stock en un almacén
  Inactive
- **THEN** la operación se rechaza

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer listado de
movimientos. El alta manual SHALL vivir en Inventario
según la oleada de alta. La consulta de saldo de
existencias SHALL vivir en `inventory-stock-inventory`.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks
- **THEN** no hay listado de movimientos

### Requirement: Sin histórico ni alta en este corte
La consulta de existencias SHALL seguir sin listado de
movimientos. El alta manual SHALL ofrecerse en el
Index de Inventario según la oleada de alta.

#### Scenario: Sin histórico ni alta
- **WHEN** un actor recorre Inventario
- **THEN** no hay listado de movimientos

### Requirement: Functionality Inventario en Stocks
El sistema SHALL registrar en el Module `stocks` la
Functionality `inventory`. El Index SHALL exigir
`inventory.view`. El detalle SHALL exigir
`inventory.viewAny`. El alta de movimiento SHALL
exigir `inventory.create`. Las URIs SHALL vivir bajo
`/admin/stocks/inventory` (R-URL-01).

#### Scenario: Menú Inventario tras Almacenes
- **WHEN** un actor con `stores.view` e `inventory.view`
  abre Stocks
- **THEN** ve Almacenes e Inventario, en ese orden

#### Scenario: Sin permiso de Inventario
- **WHEN** un actor sin `inventory.view` y sin Super
  Admin fuerza el Index
- **THEN** recibe 403
