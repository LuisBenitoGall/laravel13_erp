<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-25-inventory-stock-history
Rule: 10-architecture
Summary: Oleada de histórico de movimientos de stock
    dentro de Inventario, como v1: por producto, todos
    los almacenes, CTA en Acciones, filtros de fecha y
    habituales. El Index muestra también saldo 0 si
    hubo movimientos.
Goals:
- Histórico dentro de Inventario (Luis). Como v1 es
  suficiente por ahora (Luis): por producto, todos
  los almacenes (Luis).
- CTA específico de histórico en la columna Acciones
  (Luis). Abrir la línea sigue mostrando el saldo
  por celdas (Luis). Cualquier línea de producto da
  acceso a su detalle de stock (Luis).
- El desglose de cantidades por celdas solo en el
  detalle del producto; en el dashboard/Index no es
  necesario (Luis).
- Si el producto ha tenido movimientos y el saldo
  actual es 0, mostrarlo (Luis). Se puede consultar
  el histórico (Luis).
- Columnas del histórico: fecha, almacén, tipo,
  cantidad, saldo, celda (Luis: sí). Cantidad con
  signo (− en salidas). Saldo = `result` de esa
  línea en su almacén (Luis: sí). Sin `created_by`
  (Luis).
- Filtros: intervalo de fecha y los habituales
  producto, almacén, tipo de movimiento, celda
  (Luis).
- Guest ve el histórico (Luis).
- URIs bajo `/admin` (R-URL-01). Líneas de la
  company de sesión (R-TEN-05).
NonGoals:
- Listado de histórico de toda la empresa (Luis:
  como v1 por ahora).
- Columna usuario / `created_by`.
- Observaciones, documento, empleado.
- Ventas y compras como origen de línea (aún no
  existen en v2).
- Traspaso entre celdas del mismo almacén (oleada
  11).
- Pantalla de `StockTotal`.
- Lotes, nº de serie, reservas.
- Canvas.
- Mover el formulario de alta fuera de Inventario.
- Migración de datos v1.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-24/25.
  Plan: `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
- Hoy: alta archivada. Inventario consulta
  existencias (grano producto+almacén; oculta 0) y
  alta. Detalle de fila = celdas de ese producto
  en ese almacén. Guest: solo Index. Kardex
  persistible; sin listado de movimientos.
- Debate previo (2026-12-24): histórico por
  producto y por empresa (ventas, compras,
  traspasos). Este corte: Luis deja v1 por ahora
  (histórico del producto). El listado de empresa
  queda fuera.
- Luis: filtros de fecha e habituales; guest ve
  histórico; saldo 0 con movimientos visible;
  CTA Acciones; histórico todos los almacenes;
  columnas sin created_by; cantidad con signo;
  saldo = result de la línea.
- No debatido: URI exacta; permiso concreto
  (`inventory.view` vs `viewAny`) ahora que guest
  ve histórico y la 7 dejó guest solo Index;
  orden por defecto; si el filtro producto aplica
  en una pantalla ya anclada a un producto;
  celda vacía en línea de almacén sin mapa.
  10 no inventa: A/B o pregunta.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01,
  R-BD-03. Guest de la 7 no abre el detalle de
  celdas; este corte no reabre ese candado salvo
  el histórico.
- v1: histórico por producto; columnas fecha,
  almacén, movimiento, cantidad con signo, stock,
  documento, usuario. v2 aún no tiene documento
  ni observaciones en la línea.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con
  este fichero.

## ADDED Requirements

### Requirement: Histórico de movimientos del producto
El sistema SHALL ofrecer en Inventario el histórico
de movimientos de un producto, como v1. SHALL
listar las líneas de ese producto en todos los
almacenes. SHALL accederse con un CTA específico
en la columna Acciones. Abrir la línea SHALL
seguir mostrando el saldo por celdas. El histórico
SHALL vivir dentro de Inventario. Las URIs SHALL
vivir bajo `/admin` (R-URL-01). Las lecturas SHALL
aplicar R-TEN-05.

#### Scenario: CTA de histórico en Acciones
- **WHEN** un actor autorizado abre el Index de
  Inventario
- **THEN** cada línea ofrece en Acciones el CTA
  de histórico

#### Scenario: Histórico de todos los almacenes
- **WHEN** un actor autorizado abre el histórico
  de un producto con movimientos en dos almacenes
- **THEN** ve las líneas de ambos almacenes

#### Scenario: Abrir línea sigue en celdas
- **WHEN** un actor con acceso al detalle abre
  una línea de Inventario
- **THEN** ve el saldo por celdas de ese producto
  en ese almacén, no el histórico

### Requirement: Columnas del histórico
El histórico SHALL mostrar fecha, almacén, tipo,
cantidad, saldo y celda. SHALL NOT mostrar
`created_by`. La cantidad SHALL llevar signo:
negativa en salidas. El saldo SHALL ser el
`result` de esa línea en su almacén.

#### Scenario: Salida con signo
- **WHEN** el histórico incluye una línea de
  salida
- **THEN** la cantidad se muestra en negativo

#### Scenario: Saldo de la línea
- **WHEN** una línea dejó el almacén en −2
- **THEN** la columna saldo muestra −2

### Requirement: Filtros del histórico
El histórico SHALL permitir filtrar por intervalo
de fecha. SHALL permitir filtrar por producto,
almacén, tipo de movimiento y celda.

#### Scenario: Intervalo de fechas
- **WHEN** un actor autorizado filtra el
  histórico por un intervalo de fechas
- **THEN** solo ve las líneas de ese intervalo

#### Scenario: Filtro por almacén
- **WHEN** un actor autorizado filtra el
  histórico por un almacén
- **THEN** solo ve las líneas de ese almacén

### Requirement: Guest ve el histórico
Un actor guest con acceso a Inventario SHALL
poder ver el histórico.

#### Scenario: Guest abre histórico
- **WHEN** un guest con acceso a Inventario usa
  el CTA de histórico
- **THEN** ve el histórico del producto

## MODIFIED Requirements

### Requirement: Index de existencias producto y almacén
El Index SHALL listar existencias con grano
producto + almacén en ServerTable. SHALL mostrar
producto, almacén, cantidad y unidad. SHALL
listar saldo cero si el producto ha tenido
movimientos en ese almacén. SHALL listar saldo
negativo. Un producto sin movimientos SHALL NOT
aparecer. El saldo de almacén SHALL ser el
`result` de la última línea de ese producto y
almacén. Las lecturas SHALL aplicar R-TEN-05.
El desglose por celdas SHALL NOT ser necesario
en el Index.

#### Scenario: Solo saldos distintos de cero
- **WHEN** un producto tiene saldo 10 en un
  almacén y saldo 0 en otro, habiendo tenido
  movimientos en ambos
- **THEN** el Index muestra las dos filas, la
  de saldo 10 y la de saldo 0

#### Scenario: Negativo visible
- **WHEN** un producto tiene saldo −2 en un
  almacén
- **THEN** el Index muestra esa fila con −2

#### Scenario: Guest solo Index
- **WHEN** un actor con `inventory.view` y sin
  `inventory.viewAny` abre Inventario
- **THEN** ve el listado y no abre el detalle
  de celdas de la fila

#### Scenario: Aislamiento tenant
- **WHEN** se lista Inventario
- **THEN** solo aparecen existencias de la
  company de sesión

### Requirement: Sin histórico ni alta en este corte
La consulta de existencias SHALL ofrecer el
histórico de movimientos según la oleada de
histórico. El alta manual SHALL ofrecerse en el
Index de Inventario según la oleada de alta.

#### Scenario: Sin histórico ni alta
- **WHEN** un actor recorre Inventario
- **THEN** hay listado de movimientos desde el
  CTA de histórico y sigue el alta

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer un menú
propio de kardex. El histórico de movimientos
SHALL vivir en Inventario según la oleada de
histórico. El alta manual SHALL vivir en
Inventario según la oleada de alta. La consulta
de saldo de existencias SHALL vivir en
`inventory-stock-inventory`. El CRUD de
almacenes SHALL mostrar existencias según ese
capability.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks
- **THEN** el histórico de movimientos se
  consulta desde Inventario

### Requirement: Functionality Inventario en Stocks
El sistema SHALL registrar en el Module `stocks`
la Functionality `inventory` con rótulo
Inventario, menú tras Almacenes y permisos
`inventory.*`. El Index SHALL exigir
`inventory.view`. El detalle de celdas SHALL
exigir `inventory.viewAny`. El alta de
movimiento SHALL exigir `inventory.create`. El
histórico SHALL ofrecerse dentro de Inventario.
Las URIs SHALL vivir bajo
`/admin/stocks/inventory` (R-URL-01) y el gate
`module:stocks`.

#### Scenario: Menú Inventario tras Almacenes
- **WHEN** un actor con `stores.view` e
  `inventory.view` abre Stocks
- **THEN** ve Almacenes e Inventario, en ese
  orden

#### Scenario: Sin permiso de Inventario
- **WHEN** un actor sin `inventory.view` y sin
  Super Admin fuerza el Index
- **THEN** recibe 403

### Requirement: Alta manual desde Inventario
El sistema SHALL ofrecer en el Index de
Inventario un CTA arriba para apuntar un
movimiento de stock. SHALL exigir
`inventory.create`. El formulario SHALL pedir
producto, tipo, cantidad, almacén y, si el
almacén tiene mapa, celda. SHALL NOT pedir
observaciones. El producto SHALL poder elegirse
aunque aún no figure en el Index de Inventario.
Las URIs SHALL vivir bajo
`/admin/stocks/inventory` (R-URL-01). Tras un
movimiento, si el producto queda a saldo 0 en
ese almacén, SHALL seguir constando en el Index.

#### Scenario: CTA visible con create
- **WHEN** un actor con `inventory.create` abre
  el Index de Inventario
- **THEN** ve el CTA de alta arriba

#### Scenario: Sin permiso create
- **WHEN** un actor sin `inventory.create` y
  sin Super Admin intenta apuntar un
  movimiento
- **THEN** recibe 403

#### Scenario: Producto aún no inventariado
- **WHEN** un actor autorizado apunta el primer
  movimiento de un producto con
  `stock_management`
- **THEN** el producto pasa a constar en
  Inventario
