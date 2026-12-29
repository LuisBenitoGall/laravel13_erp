# Spec Delta

## ADDED Requirements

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

## MODIFIED Requirements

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
Con el artículo cargado, el sistema SHALL listar
los almacenes Active de la company con el saldo de
ese artículo en cada uno, incluido 0. El
formulario SHALL aparecer al elegir un almacén
mediante el CTA o al pinchar la fila.

#### Scenario: Formulario al elegir almacén
- **WHEN** un actor autorizado elige un almacén
  del artículo cargado
- **THEN** aparece el formulario de movimiento
  de ese almacén

#### Scenario: Almacén a cero visible
- **WHEN** el artículo no tiene movimientos en un
  almacén Active
- **THEN** ese almacén se lista con saldo 0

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
