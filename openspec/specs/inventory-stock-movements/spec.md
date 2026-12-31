## Purpose

Puesto de alta de movimientos de stock en Inventario,
separado del Index de existencias, al estilo de v1.
Carga el artículo al elegirlo y permite apuntar
varios movimientos seguidos sin perder el contexto.
El layout de escritorio replica v1: búsqueda y
últimos 5 a la izquierda; almacenes y formulario a
la derecha.

## Requirements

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
`stock_management` SHALL NOT ofrecerse. Los
resultados SHALL colgar del campo, sin desplazar
los últimos 5.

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
Con el artículo cargado, el sistema SHALL
listar almacenes Active con saldo (suma de
lotes). El formulario SHALL aparecer al elegir
almacén. Si `batch_management`, el formulario
SHALL pedir lote según entrada/devolución
(obligatorio, elegir o crear) y
salida/traspaso (opcional; si no, FIFO). Si
el flag está apagado, SHALL NOT pedir lote.

#### Scenario: Formulario al elegir almacén
- **WHEN** un actor autorizado elige un almacén
  del artículo cargado
- **THEN** aparece el formulario de movimiento
  de ese almacén

#### Scenario: Almacén a cero visible
- **WHEN** el artículo no tiene movimientos en un
  almacén Active
- **THEN** ese almacén se lista con saldo 0

#### Scenario: Formulario con flag de lotes
- **WHEN** el producto tiene `batch_management`
- **THEN** el formulario incluye selector de
  lote

#### Scenario: Formulario sin flag
- **WHEN** el producto tiene `batch_management`
  falso
- **THEN** el formulario no pide lote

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
artículo cargado. En escritorio SHALL ir bajo la
búsqueda, en la columna izquierda. Las lecturas
SHALL aplicar R-TEN-05.

#### Scenario: Últimos 5 visibles
- **WHEN** un actor autorizado abre el puesto
- **THEN** ve los últimos 5 movimientos de la
  company bajo la búsqueda

#### Scenario: Aislamiento tenant
- **WHEN** se listan los últimos 5
- **THEN** no aparecen movimientos de otra
  company

### Requirement: Layout del puesto como v1
En escritorio el puesto SHALL usar dos columnas al
estilo de v1 `/admin/stocks`: izquierda, búsqueda y
últimos 5; derecha, artículo, almacenes y
formulario. En móvil SHALL apilarse en filas, en
ese mismo orden.

#### Scenario: Escritorio dos columnas
- **WHEN** un actor autorizado abre el puesto en
  escritorio
- **THEN** ve búsqueda y últimos 5 a la izquierda,
  y almacenes y formulario a la derecha

#### Scenario: Móvil en filas
- **WHEN** un actor autorizado abre el puesto en
  móvil
- **THEN** ve búsqueda, últimos 5, almacenes y
  formulario apilados en ese orden

### Requirement: CTA de almacén con icono y tooltip
El bloque de almacenes SHALL ofrecer en cada fila
un CTA con icono Warehouse y tooltip «Seleccionar
almacén». Pinchar la fila SHALL también elegir ese
almacén. El icono SHALL representar seleccionar
almacén.

#### Scenario: CTA abre el formulario
- **WHEN** un actor autorizado pulsa el CTA de un
  almacén
- **THEN** aparece el formulario de ese almacén

#### Scenario: Fila también elige
- **WHEN** un actor autorizado pulsa la fila de un
  almacén
- **THEN** aparece el formulario de ese almacén

### Requirement: Aspecto y alineación del CTA de almacén
El CTA de cada almacén SHALL usar el aspecto de
los botones de acción de la columna Acciones de
las tablas Tabulator. Los botones SHALL alinearse
a la derecha. La cabecera «Acciones» SHALL
permanecer centrada.

#### Scenario: CTA con aspecto Tabulator
- **WHEN** un actor autorizado ve la tabla de
  almacenes del artículo
- **THEN** el botón de acción tiene el aspecto
  de los botones de Acciones Tabulator, queda a
  la derecha, la cabecera Acciones está centrada
  y muestra el icono Warehouse

### Requirement: Título del formulario de movimiento
Con almacén elegido, el formulario SHALL mostrar
un texto explicativo como v1: movimiento en el
almacén seleccionado.

#### Scenario: Título al elegir almacén
- **WHEN** un actor autorizado elige un almacén
- **THEN** el formulario muestra el texto de
  movimiento en ese almacén, como v1

### Requirement: Aviso hasta elegir almacén
Con artículo cargado y sin almacén elegido, el
puesto SHALL mostrar «Selecciona un almacén». El
formulario SHALL NOT mostrarse hasta elegir
almacén.

#### Scenario: Aviso visible
- **WHEN** un actor autorizado carga un artículo y
  aún no elige almacén
- **THEN** ve «Selecciona un almacén» y no ve el
  formulario

### Requirement: Scroll interno solo si hace falta
La tabla de almacenes SHALL listar todos los
almacenes Active, sin paginación. SHALL aplicar
scroll interno solo cuando las filas no quepan.
El formulario SHALL seguir a continuación.

#### Scenario: Pocos almacenes sin scroll
- **WHEN** los almacenes del artículo caben en el
  bloque
- **THEN** la tabla no muestra scroll interno

#### Scenario: Muchos almacenes con scroll
- **WHEN** los almacenes no caben en el bloque
- **THEN** la tabla hace scroll interno y el
  formulario sigue a continuación

### Requirement: Resalte de saldo no positivo
En la tabla de almacenes, un saldo menor o igual
que 0 SHALL mostrarse resaltado.

#### Scenario: Cero resaltado
- **WHEN** un almacén lista saldo 0
- **THEN** esa cantidad se muestra resaltada

#### Scenario: Negativo resaltado
- **WHEN** un almacén lista saldo negativo
- **THEN** esa cantidad se muestra resaltada

### Requirement: Selector de lote en el puesto
Las props del puesto SHALL incluir
`product.batch_management`, el contexto de
lote y `can.create_lot`. Tras Guardar el
redirect SHALL recordar el lote (query
`lot`) junto a producto, almacén, tipo y
celda.

#### Scenario: Recordar lote tras Guardar
- **WHEN** un actor guarda un movimiento con
  lote elegido
- **THEN** el puesto vuelve con ese lote
  precargado

### Requirement: Listado de lotes del puesto
El listado de lotes del producto SHALL vivir
en `/admin/stocks/inventory/products/{product}/lots`,
exigir `inventory.create` y `module:stocks`,
y responder `{data:[{id,code}]}` de lotes
vivos, orden `LOWER(code)` asc y `id`. Un
actor con `inventory.create` y sin
`lots.view` SHALL poder elegir lote.
Producto ajeno,
trashed, sin `stock_management` o sin
`batch_management` SHALL responder 404.

#### Scenario: Selector sin lots.view
- **WHEN** un actor con `inventory.create` y
  sin `lots.view` pide los lotes del producto
  en el puesto
- **THEN** recibe la lista `{data:[{id,code}]}`

#### Scenario: Listado de lotes de producto ajeno
- **WHEN** un actor pide los lotes del puesto
  de un producto de otra company
- **THEN** recibe 404
