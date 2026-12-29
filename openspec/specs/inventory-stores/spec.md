## Purpose

Maestro de almacenes (`Store`) por Company: tipología, principal por
tipología, dirección y cubicaje opcionales, y CRUD bajo Stocks.

## Requirements

### Requirement: Store por Company
El sistema SHALL persistir almacenes en `stores` con `company_id`,
`name`, `slug`, `type`, `featured`, `status` Active/Inactive,
`has_map`, dirección y cubicaje opcionales, Auditable y soft delete.
Cada company SHALL poder tener N almacenes. Listados y mutaciones
SHALL respetar R-TEN-05. El alta SHALL exigir nombre y tipo. El alta
SHALL dejar `featured` en falso, `status` Active y `has_map` en falso.

#### Scenario: Alta con tipo
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** existe el almacén de su company con ese tipo, Active y no
  featured

#### Scenario: Tipo obligatorio
- **WHEN** se intenta crear un almacén sin tipo
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o muta un almacén
- **THEN** solo aplican filas de la company de sesión (R-TEN-05)

#### Scenario: Aislamiento cruzado
- **WHEN** un actor intenta operar un almacén de otra company
- **THEN** la operación no aplica (R-TEN-05)

#### Scenario: Alta sin mapa
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** el almacén queda con `has_map` en falso

### Requirement: Slug auto e inmutable
El slug SHALL generarse en servidor desde el nombre en el alta
(único por company entre no eliminados). Tras el alta el slug SHALL
ser inmutable en update. El formulario SHALL NOT mostrar slug.

#### Scenario: Create genera slug
- **WHEN** se crea un almacén «Nave norte»
- **THEN** el slug queda derivado del nombre y único en la company

#### Scenario: Update no cambia slug
- **WHEN** se renombra el almacén
- **THEN** el slug permanece el del alta

### Requirement: Tipología de almacén
El tipo SHALL ser uno de: regular, incidencias, consumo interno.
SHALL poder cambiarse en Edit si el almacén no está `featured`.
SHALL NOT cambiarse mientras el almacén esté `featured`.

#### Scenario: Cambio de tipo permitido
- **WHEN** un almacén no featured cambia de tipo
- **THEN** queda con el tipo nuevo

#### Scenario: Featured no cambia de tipo
- **WHEN** se intenta cambiar el tipo de un almacén featured
- **THEN** la operación se rechaza hasta quitar featured

### Requirement: Featured por tipología
`featured` SHALL marcarse a mano. SHALL haber como máximo un featured
por company y tipología. MAY haber cero featured en una tipología. Al
desmarcar, desactivar o borrar el featured SHALL NOT promocionarse
otro almacén. Solo un almacén Active SHALL poder quedar featured. Al
desactivar un featured, SHALL quedar no featured.

#### Scenario: Marcar principal del tipo
- **WHEN** se marca featured un almacén de tipo regular y ya había
  otro regular featured
- **THEN** solo el nuevo queda featured entre los regulares

#### Scenario: Cero featured permitido
- **WHEN** se quita featured al único principal de un tipo
- **THEN** ese tipo queda sin almacén featured

#### Scenario: Alta no auto-marca principal
- **WHEN** se crea el primer almacén de una company
- **THEN** queda no featured

#### Scenario: Desactivar featured no promociona
- **WHEN** se desactiva el almacén featured de un tipo
- **THEN** ese almacén deja de ser featured y ningún otro se marca

#### Scenario: Inactive no puede ser featured
- **WHEN** se intenta marcar featured un almacén Inactive
- **THEN** la operación se rechaza

### Requirement: Dirección y cubicaje opcionales
El almacén MAY tener `address`, `cp` y `town_id`. MAY tener largo,
ancho y alto en metros y volumen usable en m³. Si existen las tres
medidas y no se indica usable, el usable SHALL ser L×A×H. El usuario
MAY corregir el usable. Si cambian las medidas tras un usable manual,
la UI SHALL preguntar si recalcular o conservar el valor manual. El
servidor SHALL NOT pisar un usable manual sin esa elección.

#### Scenario: Sin dirección ni medidas
- **WHEN** se crea un almacén solo con nombre y tipo
- **THEN** se persiste sin dirección ni dimensiones

#### Scenario: Usable por defecto
- **WHEN** se informan largo, ancho y alto y no se indica usable
- **THEN** el volumen usable queda L×A×H en m³

#### Scenario: Cambio de medidas con usable manual
- **WHEN** hay usable manual y el usuario cambia una medida
- **THEN** la UI pregunta si recalcular o conservar el usable

#### Scenario: Update sin elección de usable
- **WHEN** el usable es manual, cambian las medidas y no se indica
  recalcular ni conservar
- **THEN** la operación se rechaza

### Requirement: CRUD ServerTable bajo /admin/stocks/stores
El sistema SHALL exponer Index `<ServerTable>`, Create, Edit, status,
featured y soft delete bajo `/admin/stocks/stores*` con Policy y
permisos `stores.*`. SHALL NOT exponer página Show. URIs SHALL cumplir
R-URL-01. Create SHALL usar el kit de formularios del ERP. Edit SHALL
usar tabs General, Zonas y Existencias según
`inventory-store-zones` e `inventory-stock-inventory`.

#### Scenario: Index Tabulator
- **WHEN** un actor con `stores.view` abre el Index
- **THEN** ve el listado ServerTable de almacenes de su company

#### Scenario: Create Edit Delete
- **WHEN** un actor autorizado crea, edita o elimina un almacén
- **THEN** la mutación aplica solo a registros de su company de sesión

#### Scenario: Edit con tab Zonas
- **WHEN** un actor autorizado abre Edit de un almacén
- **THEN** puede pasar del tab General al tab Zonas y al tab
  Existencias de ese almacén

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar reservas, lotes, vínculo
almacén↔producto en UI, código, teléfono, fax, observaciones
ni flags v1 (`sale_store`, `calculate_stock`,
`modify_cost_price`, clave de reruns). SHALL NOT migrar datos
v1. El CRUD de almacenes SHALL NOT ofrecer canvas ni
histórico de movimientos. El contrato persistible del mapa
vive en `inventory-store-map-contract`. Las zonas viven en
`inventory-store-zones`. Las celdas en UI viven en
`inventory-store-bins`. El generador vive en
`inventory-store-bin-generator`. Ampliar vive en
`inventory-store-bin-expand`. El kardex persistible vive en
`inventory-stock-kardex`. La consulta de existencias vive en
`inventory-stock-inventory`. Create de almacén SHALL NOT
mostrar el mapa. Edit SHALL ofrecer los tabs Zonas y
Existencias.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este corte
- **THEN** no hay histórico de movimientos, canvas, código
  ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas ni
  celdas
