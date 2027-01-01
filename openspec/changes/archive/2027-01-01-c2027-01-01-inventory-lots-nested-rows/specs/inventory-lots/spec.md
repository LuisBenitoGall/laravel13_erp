# Spec Delta

## MODIFIED Requirements

### Requirement: Listado por producto con sublíneas
El Index SHALL listar productos de la company
con `stock_management` y `batch_management`,
no soft-deleted. Columnas padre:
`product_name`, `product_ref`, `lots_count`.
`lots_count` SHALL contar solo lotes vivos.
SHALL permitir desplegar sublíneas con los
lotes vivos. Las sublíneas SHALL verse dentro
del mismo ServerTable, bajo la fila del
producto, no en un bloque fuera de la tabla.
Un producto sin el flag SHALL NOT aparecer.
El lote `1` MAY mostrarse. Lecturas R-TEN-05.
Las flags `can` SHALL salir del controller.

#### Scenario: Sublíneas del producto
- **WHEN** un actor autorizado despliega un
  producto con `batch_management` y dos lotes
- **THEN** ve, dentro de la misma tabla y
  bajo esa fila, código, fecha de creación,
  saldo y almacenes con saldo de cada lote

#### Scenario: Sin flag no lista
- **WHEN** un producto tiene `batch_management`
  falso
- **THEN** no aparece en el Index de Lotes

#### Scenario: Producto con flag y sin lotes
- **WHEN** un producto tiene `batch_management`
  y aún no tiene lotes
- **THEN** aparece en el Index y puede
  desplegarse vacío, con el aviso dentro de
  la fila

#### Scenario: lots_count ignora trashed
- **WHEN** un producto tiene un lote vivo y
  otro soft-deleted
- **THEN** `lots_count` es 1

## ADDED Requirements

### Requirement: Acordeón de un producto en Lotes
El Index de Lotes SHALL permitir un solo
producto desplegado a la vez. Al desplegar
otro, el anterior SHALL cerrarse. El
despliegue SHALL dispararse solo con el
chevron de Acciones. Reabrir el mismo
chevron SHALL ocultar las sublíneas. Pulsar
la fila padre SHALL NOT desplegar ni
ocultar. Clics dentro del bloque de
sublíneas SHALL NOT cerrar el padre.

#### Scenario: Abrir un segundo producto
- **WHEN** hay un producto desplegado y el
  actor pulsa el chevron de otro
- **THEN** se cierra el primero y se abre el
  segundo, con sus sublíneas dentro de la
  tabla

#### Scenario: Clic en la fila padre
- **WHEN** el actor pulsa la fila del
  producto fuera del chevron de Acciones
- **THEN** no se despliegan ni se ocultan
  las sublíneas

#### Scenario: Reabrir el mismo chevron
- **WHEN** un producto está desplegado y el
  actor pulsa otra vez su chevron
- **THEN** las sublíneas se ocultan

#### Scenario: Clic dentro de las sublíneas
- **WHEN** un producto está desplegado y el
  actor pulsa dentro del bloque de
  sublíneas, fuera de Ver o Eliminar
- **THEN** el producto sigue desplegado

### Requirement: Fondo de sublíneas de lote
Las sublíneas desplegadas SHALL usar
fondo `#E6F6F2`. La fila madre SHALL
seguir distinguible de las hijas.

#### Scenario: Color del bloque hijo
- **WHEN** un actor despliega un producto
  con lotes
- **THEN** el bloque de sublíneas se ve con
  fondo `#E6F6F2`

### Requirement: Cierre y recarga de sublíneas
Al cambiar página, filtro, orden o tamaño
de página, el Index SHALL cerrar el
producto desplegado. Tras borrar un lote,
si el producto sigue en la página, SHALL
permanecer abierto y SHALL recargar sus
sublíneas. El JSON padre SHALL NOT incluir
todos los lotes. El endpoint de sublíneas
SHALL seguir siendo el actual.

#### Scenario: Cambio de página cierra
- **WHEN** hay un producto desplegado y el
  actor cambia de página, filtro u orden
- **THEN** no queda ningún producto
  desplegado

#### Scenario: Borrar lote con producto abierto
- **WHEN** el actor elimina un lote vacío
  del producto desplegado y ese producto
  sigue en la página
- **THEN** el producto sigue abierto y las
  sublíneas se recargan sin el lote
  borrado
