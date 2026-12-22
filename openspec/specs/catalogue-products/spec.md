## Purpose

CRUD de Product por Company: alta con nombre y tipo, status Inactive por
defecto, tipo inmutable en summary, Edit con tabs (General con
clasificación opcional, Imágenes, Documentos) y listado en `/products`.

## Requirements

### Requirement: Product por Company
El sistema SHALL persistir productos pertenecientes a la Company de sesión
(`company_id`). Los listados y mutaciones SHALL estar aislados por tenant
(R-TEN-05).

#### Scenario: Aislamiento por company
- **WHEN** un actor de la company A lista el catálogo
- **THEN** solo ve productos de A (no los de otra company)

#### Scenario: No edita producto ajeno
- **WHEN** un actor de la company A intenta actualizar un producto de B
- **THEN** la operación se rechaza (404/403 según contrato de tenancy)

### Requirement: Alta mínima nombre y tipo
El sistema SHALL permitir crear un producto con únicamente nombre (string
llano) y tipo (`physical` o `service`). El status inicial SHALL ser
`inactive` asignado en servidor. SHALL NOT exigir ni ofrecer status en el
formulario de creación. SHALL NOT ofrecer `stock_management` ni
`batch_management` en el formulario de creación. El alta SHALL dejar
ambos flags en `false`.

#### Scenario: Create servicio Inactive
- **WHEN** un actor autorizado crea un producto con nombre y tipo service
- **THEN** el producto queda persistido con status Inactive y ese tipo

#### Scenario: Create no muestra flags de stock
- **WHEN** un actor abre el formulario de creación de producto
- **THEN** no ve `stock_management` ni `batch_management`

### Requirement: Tipo inmutable visible en summary
Tras el alta, el tipo SHALL ser inmutable. En la ficha de edición el tipo
SHALL mostrarse en modo lectura en la información genérica junto a fechas
y auditoría. SHALL NOT aceptar cambio de tipo en el update.

#### Scenario: Edit muestra tipo RO
- **WHEN** un actor abre la edición de un producto physical
- **THEN** ve el tipo como dato de lectura en el summary y no puede
  cambiarlo al guardar

#### Scenario: Update ignora o rechaza type
- **WHEN** un actor envía un update con un `type` distinto al persistido
- **THEN** el tipo almacenado no cambia (payload ignorado o validación
  rechazada)

### Requirement: Edit con tabs y tab General
La ficha de edición SHALL usar layout con tabs. SHALL existir el tab de
información genérica donde se editan al menos nombre, status
(`active`|`inactive`) y la clasificación opcional Family 0..1, Categories
0..N y Tags 0..N (incl. alta in situ de tags según
`catalogue-product-classification`). En producto físico el tab General
SHALL incluir `stock_management` y, si el stock está activo,
`batch_management` según `catalogue-product-stock-flags`. En servicio
SHALL NOT ofrecer esos flags. SHALL existir el tab Imágenes
operable según la capability `catalogue-product-images`. SHALL existir el
tab Documentos operable según la capability `catalogue-product-docs`, tras
Imágenes. SHALL existir el tab Unidades operable según
`catalogue-product-units`, tras Documentos. SHALL existir el tab Precios
operable según `catalogue-product-prices`, tras Unidades. SHALL NOT
añadir un tab Clasificación dedicado.

#### Scenario: Activar desde Edit
- **WHEN** un actor autorizado pone status Active en el tab General y guarda
- **THEN** el producto queda Active sin alterar el tipo

#### Scenario: Tab Imágenes presente
- **WHEN** se abre la edición de un producto
- **THEN** existe el tab Imágenes operable además del tab General

#### Scenario: Tab Documentos presente
- **WHEN** se abre la edición de un producto
- **THEN** existe el tab Documentos operable tras Imágenes

#### Scenario: Tab Unidades presente
- **WHEN** se abre la edición de un producto
- **THEN** existe el tab Unidades operable tras Documentos

#### Scenario: Tab Precios presente
- **WHEN** se abre la edición de un producto
- **THEN** existe el tab Precios operable tras Unidades

#### Scenario: Guardar clasificación en General
- **WHEN** un actor actualiza familia/categorías/tags en General y guarda
- **THEN** los vínculos quedan persistidos sin cambiar el tipo del
  producto

#### Scenario: Físico ve flags en General
- **WHEN** un actor abre la edición de un producto físico
- **THEN** en el tab General ve `stock_management` y, si el stock
  está activo, `batch_management`

#### Scenario: Servicio no ve flags en General
- **WHEN** un actor abre la edición de un producto servicio
- **THEN** el tab General no ofrece `stock_management` ni
  `batch_management`

### Requirement: Listado y rutas /products
El listado SHALL estar en `GET /products` y el resto del recurso CRUD bajo
ese prefijo (create/edit/update/destroy, endpoint de tabla, status de fila,
bulk-status, bulk-delete y quick). Las rutas SHALL exigir Module
`products` activo y permisos `catalogue.*` (+ comodín `products.access`
según kernel). El Index SHALL montar mass actions, toggle status y delete
de fila, y vista rápida, sin romper filtros avanzados / ServerTable ya
cableados.

#### Scenario: Acceso al Index
- **WHEN** un actor autorizado navega a `/products`
- **THEN** obtiene el listado ServerTable de productos de su company

#### Scenario: Index con masivas y quick view
- **WHEN** un actor autorizado abre `/products`
- **THEN** dispone de checkbox/acciones masivas, control de status y
  delete en fila, y disparador de vista rápida además de Editar

### Requirement: Soft delete de Product
El sistema SHALL permitir eliminar un producto con soft delete cuando el
actor tenga permiso `catalogue.delete` y el registro pertenezca a su
company.

#### Scenario: Destroy soft
- **WHEN** un actor autorizado elimina un producto propio
- **THEN** el registro queda soft-deleted y deja de aparecer en el Index
  por defecto

### Requirement: Acciones masivas en Index Products
El Index de productos SHALL declarar en ServerTable acciones masivas sobre
la página actual: Eliminar (soft delete + confirm), Activar y Desactivar
status. Cada bulk SHALL ir por Action + Policy equivalente a la fila
(`catalogue.update` / `catalogue.delete`) y perímetro de company.

#### Scenario: Bulk activar
- **WHEN** un actor autorizado selecciona productos inactive y elige
  Activar
- **THEN** esos productos quedan Active dentro de la company de sesión

#### Scenario: Bulk desactivar
- **WHEN** un actor autorizado selecciona productos active y elige
  Desactivar
- **THEN** esos productos quedan Inactive

#### Scenario: Bulk eliminar
- **WHEN** un actor autorizado confirma Eliminar sobre la selección
- **THEN** esos productos quedan soft-deleted y dejan de listarse

#### Scenario: Bulk fuera de perímetro
- **WHEN** un actor intenta bulk sobre productos de otra company o sin
  permiso
- **THEN** la operación se rechaza y no muta fuera de perímetro

### Requirement: Status y delete en fila Products
El Index SHALL permitir conmutar el status Active/Inactive de un producto
desde la fila (toggle o acción equivalente al de Usuarios empresa) y
eliminarlo de forma individual con confirmación, además de Editar.

#### Scenario: Toggle status en fila
- **WHEN** un actor autorizado cambia el estado de un producto en la fila
- **THEN** el status queda Active o Inactive según la acción y la tabla
  refleja el cambio

#### Scenario: Eliminar en fila
- **WHEN** un actor autorizado confirma eliminar un producto desde
  Acciones
- **THEN** el producto se soft-borra y desaparece del listado

### Requirement: Vista rápida de producto
El Index SHALL exponer en la columna nombre un control que abre la vista
rápida (panel lateral, patrón Usuarios). El panel SHALL mostrar al menos
nombre, imagen featured o placeholder, familia, categorías y tags, y CTA
Editar si el actor tiene `catalogue.update`. SHALL NOT exigir galería
completa ni documentos en este change.

#### Scenario: Abrir vista rápida
- **WHEN** el actor abre la vista rápida de un producto de su company
- **THEN** ve nombre, featured o placeholder, familia, categorías y tags

#### Scenario: Sin featured
- **WHEN** el producto no tiene imagen destacada
- **THEN** el panel muestra un placeholder en lugar de la imagen

#### Scenario: Editar desde panel
- **WHEN** el actor tiene permiso de update y pulsa Editar en el panel
- **THEN** navega a la ficha de edición del producto

#### Scenario: Icono en nombre
- **WHEN** el actor abre el Index de productos
- **THEN** cada fila muestra el control de ver detalle a la izquierda del
  nombre

### Requirement: Index con filtros avanzados y presets
El Index de productos SHALL montar el kit de filtros avanzados
(toolbar + modal + presets + franja chips/badge del kit) con campos al
menos para nombre, tipo, estado, familia, categoría y etiqueta, usando
el canal `filter` en modo `merge`. Tipo, estado, familia, categorías y
etiquetas SHALL admitir selección múltiple en el modal y enviarse con
tipo de filtro `in` (array). El endpoint table SHALL aceptar esos
campos en la whitelist filterable e interpretar listas como unión (OR)
dentro de cada campo. Un actor autorizado SHALL poder limpiar, aplicar y
guardar/cargar presets según `table-filter-presets`.

#### Scenario: Products abre filtros
- **WHEN** un actor autorizado abre el Index de productos y el modal de
  filtros avanzados
- **THEN** ve los campos declarados (dropdowns multi-select donde
  aplique) y puede limpiar, aplicar y gestionar presets

#### Scenario: Filtro por taxonomía en table
- **WHEN** el actor aplica filtros avanzados de familia, categoría o
  etiqueta
- **THEN** el listado remoto solo incluye productos que cumplan esos
  filtros dentro de la company de sesión

#### Scenario: Varios valores en un campo
- **WHEN** el actor elige varios valores en un dropdown del modal
  (p. ej. dos categorías) y aplica
- **THEN** el listado incluye productos que coinciden con cualquiera de
  esos valores para ese campo

### Requirement: Referencia de producto ref y manual_ref
`Product` SHALL persistir `ref` (referencia generada, nullable hasta
asignación), `manual_ref` (referencia libre opcional) y FK al
`NumberingPattern` usado. `ref` SHALL ser única por company entre no
borrados. Create de producto SHALL NOT exigir ni asignar `ref`.

#### Scenario: Create sin ref
- **WHEN** un actor crea un producto con nombre y tipo
- **THEN** el producto queda sin `ref` ni FK de patrón

#### Scenario: manual_ref independiente
- **WHEN** un actor informa o cambia `manual_ref` en Edit
- **THEN** no se altera `ref` ni el contador del patrón

### Requirement: Asignación de ref solo en Edit
Cuando `ref` está vacía, Edit SHALL permitir elegir un patrón Active de
la company con `doc_type=product` y, al guardar, SHALL asignar `ref` y
la FK vía `NumberingService`. Cuando ya hay `ref`, SHALL mostrarla en
lectura y SHALL NOT ofrecer reelección de patrón ni regeneración.

#### Scenario: Asignación en Edit
- **WHEN** un producto sin `ref` se guarda en Edit con un patrón Active
  válido
- **THEN** se persisten `ref` formateada y la FK al patrón

#### Scenario: Ref inmutable
- **WHEN** el producto ya tiene `ref`
- **THEN** el formulario no permite cambiar patrón ni regenerar `ref`

#### Scenario: Patrón inactivo no asignable
- **WHEN** se intenta asignar un patrón Inactive o de otra company
- **THEN** la validación rechaza la asignación
