## Purpose

Functionality de Lotes bajo Stocks: listado por
producto, alta manual de lote vacío, histórico
del lote y borrado solo si el lote está vacío
en todos los almacenes.

## Requirements

### Requirement: Functionality lots y menú
El sistema SHALL registrar Functionality slug
`lots` bajo Module Optional `stocks`, labels
Lotes / Lots / Lots, permisos
`lots.{view,viewAny,create,update,delete}` y
comodín `stocks.access`. El menú SHALL mostrar
Lotes a continuación de Inventario. Index SHALL
exigir `lots.view`. SHALL NOT haber rutas Edit
ni Update. `lots.update` SHALL provisionarse
sin UI.

#### Scenario: Menú Lotes tras Inventario
- **WHEN** un actor con `lots.view` y módulo
  `stocks` disponible obtiene el menú
- **THEN** ve Stocks → Lotes después de
  Inventario, apuntando a `/admin/stocks/lots`

#### Scenario: Sin lots.view
- **WHEN** un actor sin `lots.view` y sin Super
  Admin fuerza `/admin/stocks/lots`
- **THEN** recibe 403

### Requirement: Rutas de Lotes
Las URIs SHALL vivir bajo `/admin/stocks/lots`
(R-URL-01) con gate `module:stocks`. Route
names SHALL ser `stocks.lots.index`,
`.create`, `.store`, `.table`,
`.products.lots`, `.history`,
`.history.table` y `.destroy`.

#### Scenario: Prefijo admin de Lotes
- **WHEN** un actor autorizado abre el Index
- **THEN** la URI es `/admin/stocks/lots`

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

### Requirement: Endpoint de sublíneas
El endpoint de sublíneas SHALL exigir
`lots.view` y responder
`{data:[{id,code,created_at,balance,locations,can_delete}]}`.
`locations` SHALL ser almacenes no
soft-deleted, incluidos Inactive, con saldo
del lote ≠ 0, ordenados por nombre e id.
Las sublíneas SHALL ordenarse por
`LOWER(code)` asc y luego `id`. El JSON
SHALL NOT incluir `can.viewAny`. Producto
ajeno, trashed o sin flag SHALL
responder 404.

#### Scenario: Sublíneas de producto ajeno
- **WHEN** un actor pide las sublíneas de un
  producto de otra company
- **THEN** recibe 404

#### Scenario: Sublíneas de producto sin flag
- **WHEN** un actor pide las sublíneas de un
  producto sin `batch_management`
- **THEN** recibe 404

### Requirement: Alta manual de lote vacío
Create SHALL exigir `lots.create`. La página
SHALL ofrecer productos elegibles de la
company (`stock_management`,
`batch_management`, no trashed). SHALL crear
un lote vacío. El código SHALL guardarse
tras trim, con el case informado. Éxito
SHALL redirigir al Index con flash de
éxito. Errores SHALL usar `product_id` y
`code`.

#### Scenario: Alta vacía
- **WHEN** un actor con `lots.create` crea un
  lote con código válido
- **THEN** el lote existe con saldo 0 y sin
  línea de kardex

#### Scenario: Sin flag
- **WHEN** se intenta crear un lote nombrado
  de un producto sin `batch_management`
- **THEN** la operación se rechaza

### Requirement: Código de lote case-insensitive
La unicidad SHALL ser case-insensitive por
company + producto (`LOWER(code)`). Código:
solo `A–Z`, `a–z`, `0–9`, `-` y `_`;
longitud 1 a 50. Código `1` SHALL
rechazarse. Un vivo con el mismo código CI
SHALL fallar en `code`. Recrear el código
de un soft-deleted del mismo producto SHALL
restaurar ese lote (mismo id e histórico).
Un unique de BD SHALL ser error de
validación, no 500.

#### Scenario: Código inválido
- **WHEN** se informa `1`, un carácter no
  permitido o más de 50 caracteres
- **THEN** el alta se rechaza

#### Scenario: Límites de longitud
- **WHEN** se informa un código de 1 carácter
  distinto de `1` o de 50 caracteres válidos
- **THEN** el alta se acepta

#### Scenario: Código 01 permitido
- **WHEN** se informa el código `01`
- **THEN** el alta se acepta

#### Scenario: Trim del código
- **WHEN** se informa un código con espacios
  al inicio o al final
- **THEN** se guarda el código recortado

#### Scenario: Duplicado exacto
- **WHEN** ya existe el lote vivo `L-1` y se
  informa `L-1`
- **THEN** el alta se rechaza en `code`

#### Scenario: Duplicado solo por mayúsculas
- **WHEN** ya existe el lote vivo `L-1` y se
  informa `l-1`
- **THEN** el alta se rechaza en `code`

#### Scenario: Restore de código trashed
- **WHEN** existe un lote soft-deleted `L-2`
  y se crea de nuevo `L-2` en el mismo
  producto
- **THEN** se restaura el mismo id y su
  histórico

#### Scenario: Mismo código en otro producto
- **WHEN** otro producto de la company ya
  tiene el código `L-1`
- **THEN** el alta de `L-1` en este producto
  se acepta

### Requirement: Ver lote es su histórico
La acción Ver SHALL exigir `lots.viewAny` y
SHALL abrir el histórico de ese lote.
SHALL NOT abrir el puesto. Sin
`lots.viewAny` la acción Ver SHALL
ocultarse según `can.viewAny` de las
props de página. Lote ajeno o trashed
SHALL responder 404.

#### Scenario: Ver histórico del lote
- **WHEN** un actor con `lots.viewAny` usa Ver
- **THEN** ve solo las líneas de ese lote

#### Scenario: Sin viewAny no hay Ver
- **WHEN** un actor con `lots.view` y sin
  `lots.viewAny` abre el Index
- **THEN** no ve la acción Ver

### Requirement: Borrar solo lotes vacíos
Delete SHALL exigir `lots.delete`. Un lote
SHALL estar vacío solo si su saldo es 0 en
todos los almacenes. Un neto company 0 con
+5 y −5 SHALL NOT ser vacío. Cualquier
saldo ≠ 0, incluido negativo, SHALL
bloquear. El recálculo SHALL ir con lock
en transacción. SHALL ser solo soft
delete.

#### Scenario: Borrar vacío
- **WHEN** un actor con `lots.delete` elimina
  un lote con saldo 0 en todos los almacenes
- **THEN** el lote deja de listarse

#### Scenario: Neto cero con signos opuestos
- **WHEN** el lote tiene +5 en el almacén A
  y −5 en el almacén B
- **THEN** el borrado se rechaza

### Requirement: Respuesta HTTP de Delete
Saldo ≠ 0 SHALL lanzar `ValidationException`
en `lot`. HTTP Inertia SHALL redirigir
atrás con error de sesión en `lot`. La UI
SHALL mostrar ese error. SHALL NOT usar
`lot_id`, `code` ni `delete`. Un segundo
DELETE o un lote trashed SHALL responder
404. Éxito SHALL redirigir al Index con
flash de éxito.

#### Scenario: Rechazo con saldo
- **WHEN** se intenta eliminar un lote con
  saldo distinto de 0 en algún almacén
- **THEN** la respuesta redirige con error
  de sesión en `lot` y el lote sigue vivo

#### Scenario: Segundo delete
- **WHEN** se vuelve a eliminar un lote ya
  trashed
- **THEN** la respuesta es 404

### Requirement: Aislamiento y módulo
Rutas de Lotes SHALL usar gate `module:stocks`
(V-21). Company A SHALL NOT leer ni mutar
lotes de B (R-TEN-05). Un código de otra
company SHALL NOT colisionar.

#### Scenario: Tenant cruzado
- **WHEN** un actor de A pide el histórico o
  el borrado de un lote de B
- **THEN** recibe 403 o 404 de perímetro
