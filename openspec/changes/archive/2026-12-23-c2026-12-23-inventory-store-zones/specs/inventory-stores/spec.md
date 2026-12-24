# Spec Delta

## MODIFIED Requirements

### Requirement: CRUD ServerTable bajo /admin/stocks/stores
El sistema SHALL exponer Index `<ServerTable>`, Create, Edit, status,
featured y soft delete bajo `/admin/stocks/stores*` con Policy y
permisos `stores.*`. SHALL NOT exponer página Show. URIs SHALL cumplir
R-URL-01. Create SHALL usar el kit de formularios del ERP. Edit SHALL
usar tabs General y Zonas según `inventory-store-zones`.

#### Scenario: Index Tabulator
- **WHEN** un actor con `stores.view` abre el Index
- **THEN** ve el listado ServerTable de almacenes de su company

#### Scenario: Create Edit Delete
- **WHEN** un actor autorizado crea, edita o elimina un almacén
- **THEN** la mutación aplica solo a registros de su company de sesión

#### Scenario: Edit con tab Zonas
- **WHEN** un actor autorizado abre Edit de un almacén
- **THEN** puede pasar del tab General al tab Zonas de ese almacén

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar stock, kardex, reservas, lotes,
vínculo almacén↔producto, código, teléfono, fax, observaciones ni
flags v1 (`sale_store`, `calculate_stock`, `modify_cost_price`,
clave de reruns). SHALL NOT migrar datos v1. El CRUD de almacenes
SHALL NOT ofrecer canvas ni CRUD de huecos. El contrato persistible
del mapa vive en `inventory-store-map-contract`. Las zonas y
plantillas en UI viven en `inventory-store-zones`. Create de
almacén SHALL NOT mostrar el mapa. Edit SHALL ofrecer el tab Zonas.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este corte
- **THEN** no hay kardex, canvas, CRUD de huecos, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas ni huecos
