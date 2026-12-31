# Spec Delta

## MODIFIED Requirements

### Requirement: Columnas del histórico
El histórico de producto SHALL seguir
mostrando fecha, almacén, tipo, cantidad,
saldo y celda. SHALL NOT añadir columna de
lote. El histórico de un lote SHALL usar las
mismas columnas, filtrado a ese lote.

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

## ADDED Requirements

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
