# Spec Delta

## ADDED Requirements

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

## MODIFIED Requirements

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
