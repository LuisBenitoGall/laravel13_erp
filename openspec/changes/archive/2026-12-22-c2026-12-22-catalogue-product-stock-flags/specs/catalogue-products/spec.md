# Spec Delta

## MODIFIED Requirements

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
