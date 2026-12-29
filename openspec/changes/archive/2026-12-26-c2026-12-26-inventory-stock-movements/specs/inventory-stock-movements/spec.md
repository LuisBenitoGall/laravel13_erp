# Spec Delta

## Purpose

Puesto de alta de movimientos de stock en Inventario,
separado del Index de existencias, al estilo de v1.
Carga el artículo al elegirlo y permite apuntar
varios movimientos seguidos sin perder el contexto.

## ADDED Requirements

### Requirement: Pantalla de movimientos al estilo v1
El sistema SHALL ofrecer el alta de movimientos en
una pantalla distinta del Index, al estilo de v1
`/admin/stocks`. El Index de existencias SHALL
mantenerse. SHALL exigir `inventory.create`. Las
URIs SHALL vivir bajo `/admin/stocks/inventory`
(R-URL-01). `/admin/stocks/inventory/create` SHALL
NOT existir.

#### Scenario: CTA abre el puesto vacío
- **WHEN** un actor con `inventory.create` usa el
  CTA de alta del Index
- **THEN** abre la pantalla de movimientos sin
  artículo preseleccionado

#### Scenario: Create URI ausente
- **WHEN** un actor autorizado pide
  `/admin/stocks/inventory/create`
- **THEN** recibe 404

### Requirement: Buscador de artículo
Un solo buscador SHALL encontrar productos de la
company de sesión con `stock_management` por nombre,
`ref` o `manual_ref`. Elegir el artículo SHALL
cargarlo sin botón Mostrar. Un producto sin
`stock_management` SHALL NOT ofrecerse.

#### Scenario: Carga al elegir artículo
- **WHEN** un actor autorizado elige un artículo
  en el buscador
- **THEN** ve sus almacenes, sin pulsar Mostrar

#### Scenario: Búsqueda por referencia
- **WHEN** un actor autorizado busca por `ref` o
  `manual_ref`
- **THEN** el artículo aparece entre los
  resultados

### Requirement: Almacenes del artículo
Con el artículo cargado, el sistema SHALL listar
los almacenes Active de la company con el saldo de
ese artículo en cada uno, incluido 0. El
formulario SHALL aparecer al elegir un almacén.

#### Scenario: Formulario al elegir almacén
- **WHEN** un actor autorizado elige un almacén
  del artículo cargado
- **THEN** aparece el formulario de movimiento
  de ese almacén

#### Scenario: Almacén a cero visible
- **WHEN** el artículo no tiene movimientos en un
  almacén Active
- **THEN** ese almacén se lista con saldo 0

### Requirement: Fila del Index abre el puesto con el artículo
Desde una fila del Index, un actor con
`inventory.create` SHALL abrir el puesto con el
artículo de esa fila. SHALL NOT preseleccionar el
almacén de la fila.

#### Scenario: Solo artículo
- **WHEN** un actor con `inventory.create` abre
  el puesto desde la fila Tornillo X / Nave B
- **THEN** el artículo es Tornillo X y el
  almacén aún no está elegido

### Requirement: Traspaso con origen elegido
Si el tipo es de signo `x`, el almacén elegido
SHALL ser el origen. SHALL pedirse destino
distinto y, si hay mapa, la celda de cada lado.

#### Scenario: Traspaso desde el almacén elegido
- **WHEN** un actor autorizado elige un almacén y
  un tipo de signo `x`
- **THEN** ese almacén es el origen y se pide el
  destino

### Requirement: Recordar contexto tras Guardar
Tras Guardar, el sistema SHALL permanecer en el
puesto y SHALL recordar artículo, almacén, tipo y,
si hay mapa, celda. La cantidad SHALL quedar lista
para otra. SHALL refrescar saldos y los últimos 5.

#### Scenario: Siguiente cantidad
- **WHEN** un actor autorizado guarda un
  movimiento
- **THEN** siguen el mismo artículo, almacén,
  tipo y celda, y puede apuntar otra cantidad
  sin volver al Index

### Requirement: Últimos 5 movimientos
El puesto SHALL mostrar los últimos 5 movimientos
de la company de sesión, como v1, también sin
artículo cargado. Las lecturas SHALL aplicar
R-TEN-05.

#### Scenario: Últimos 5 visibles
- **WHEN** un actor autorizado abre el puesto
- **THEN** ve los últimos 5 movimientos de la
  company

#### Scenario: Aislamiento tenant
- **WHEN** se listan los últimos 5
- **THEN** no aparecen movimientos de otra
  company
