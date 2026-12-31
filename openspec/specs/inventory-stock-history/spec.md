## Purpose

Consulta del histórico de movimientos de un producto
desde Inventario: todas las líneas de todos los
almacenes, con filtros de fecha y habituales. Guest
puede verlo. Sin listado de empresa.

## Requirements

### Requirement: Histórico de movimientos del producto
El sistema SHALL ofrecer en Inventario el histórico
de movimientos de un producto, como v1. SHALL
listar las líneas de ese producto en todos los
almacenes. SHALL accederse con un CTA específico
en la columna Acciones. Abrir la línea SHALL
seguir mostrando el saldo por celdas. El histórico
SHALL vivir dentro de Inventario. SHALL exigir
`inventory.view`. Las URIs SHALL vivir bajo
`/admin/stocks/inventory` (R-URL-01). Las lecturas
SHALL aplicar R-TEN-05.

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

#### Scenario: Aislamiento tenant
- **WHEN** se lista el histórico de un producto
- **THEN** solo aplican líneas de la company de
  sesión (R-TEN-05)

### Requirement: Columnas del histórico
El histórico de producto SHALL seguir
mostrando fecha, almacén, tipo, cantidad,
saldo y celda. SHALL NOT mostrar
`created_by`. SHALL NOT añadir columna de
lote. El histórico de un lote SHALL usar las
mismas columnas, filtrado a ese lote. La
cantidad SHALL llevar signo:
negativa en salidas. El saldo SHALL ser el
`result` de esa línea: saldo de ese lote en su
almacén. Si el
almacén no tiene mapa, la celda SHALL quedar
vacía.

#### Scenario: Salida con signo
- **WHEN** el histórico incluye una línea de
  salida
- **THEN** la cantidad se muestra en negativo

#### Scenario: Saldo de la línea
- **WHEN** una línea dejó ese lote en ese
  almacén en −2
- **THEN** la columna saldo muestra −2

#### Scenario: Sin mapa sin celda
- **WHEN** una línea es de un almacén sin mapa
- **THEN** la columna celda queda vacía

#### Scenario: Histórico de producto sin lote
- **WHEN** un actor abre el histórico de
  producto desde Inventario
- **THEN** no hay columna de lote

#### Scenario: Histórico de lote
- **WHEN** un actor abre Ver de un lote
- **THEN** ve las líneas de ese lote con las
  columnas del histórico

### Requirement: Filtros del histórico
El histórico SHALL permitir filtrar por intervalo
de fecha. SHALL permitir filtrar por almacén,
tipo de movimiento y celda. El producto SHALL
ser el de la pantalla, no un filtro de tabla.

#### Scenario: Intervalo de fechas
- **WHEN** un actor autorizado filtra el
  histórico por un intervalo de fechas
- **THEN** solo ve las líneas de ese intervalo

#### Scenario: Filtro por almacén
- **WHEN** un actor autorizado filtra el
  histórico por un almacén
- **THEN** solo ve las líneas de ese almacén

### Requirement: Guest ve el histórico
Un actor guest con `inventory.view` SHALL
poder ver el histórico.

#### Scenario: Guest abre histórico
- **WHEN** un guest con acceso a Inventario usa
  el CTA de histórico
- **THEN** ve el histórico del producto

### Requirement: Histórico de un lote
El sistema SHALL ofrecer el histórico de
movimientos de un lote desde Lotes. SHALL
exigir `lots.viewAny`. SHALL reutilizar la
página, Resource y Request de filtros del
histórico de producto. URI bajo
`/admin/stocks/lots/{lot}/history`
(R-URL-01). R-TEN-05. Lote ajeno o trashed
SHALL responder 404.

#### Scenario: Solo líneas del lote
- **WHEN** un actor autorizado abre el
  histórico de un lote con movimientos en
  dos almacenes
- **THEN** ve las líneas de ese lote en
  ambos almacenes

#### Scenario: Histórico de lote ajeno
- **WHEN** un actor pide el histórico de un
  lote de otra company
- **THEN** recibe 404

### Requirement: Contrato HTTP del histórico de lote
Props SHALL ser `lot` `{id,code}`, `product`
`{id,name}` y `can`. Route names
`stocks.lots.history` y
`stocks.lots.history.table`. Filtros: fecha,
almacén, tipo y celda.

#### Scenario: Filtro por almacén en lote
- **WHEN** un actor autorizado filtra el
  histórico de un lote por un almacén
- **THEN** solo ve las líneas de ese lote
  en ese almacén
