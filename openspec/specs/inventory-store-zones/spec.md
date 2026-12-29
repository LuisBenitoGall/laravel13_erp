## Purpose

Permite encender el mapa de un almacén y mantener sus zonas y
plantillas desde la edición de ese almacén. Las celdas en UI
viven en `inventory-store-bins`. El tab Existencias vive en
`inventory-stock-inventory`.

## Requirements

### Requirement: Edit de almacén con tab Zonas
El Edit de un almacén SHALL usar tabs. SHALL existir el tab General
con la ficha vigente, el tab Zonas para el mapa de ese almacén y el
tab Existencias según `inventory-stock-inventory`. SHALL NOT haber
Index de zonas de toda la company. Las URIs SHALL cumplir R-URL-01.
El listado de zonas SHALL limitarse a ese almacén.

#### Scenario: Edit muestra tabs
- **WHEN** un actor con permiso de edición abre un almacén
- **THEN** ve los tabs General, Zonas y Existencias de ese
  almacén

#### Scenario: Zonas de otro almacén
- **WHEN** se listan o mutan zonas desde el Edit de un almacén
- **THEN** solo aplican zonas de ese almacén y de la company de
  sesión (R-TEN-05)

### Requirement: Encender el mapa desde el tab Zonas
Un actor autorizado SHALL poder encender el mapa del almacén desde
el tab Zonas. El alta del almacén SHALL seguir dejando el mapa
apagado. Mientras el mapa esté apagado SHALL NOT crearse zonas.
Este corte SHALL NOT apagar el mapa.

#### Scenario: Encender mapa
- **WHEN** un actor autorizado enciende el mapa de un almacén
- **THEN** el almacén queda con mapa y puede tener zonas

#### Scenario: Sin mapa no hay alta de zona
- **WHEN** el mapa está apagado y se intenta crear una zona
- **THEN** la operación se rechaza

### Requirement: Alta y edición de zona
En un almacén con mapa, el sistema SHALL permitir crear y editar
zonas con código, nombre y plantilla. El código de zona SHALL
poder cambiarse tras el alta. Dos zonas del mismo almacén SHALL
poder tener plantillas distintas. SHALL NOT cambiarse la
plantilla si la zona ya tiene huecos, incluidos los eliminados.

#### Scenario: Alta de zona
- **WHEN** un actor autorizado crea una zona con código, nombre y
  plantilla en un almacén con mapa
- **THEN** la zona queda persistida en ese almacén

#### Scenario: Plantilla distinta por zona
- **WHEN** se crean en el mismo almacén una zona de picking fina
  y una de campa
- **THEN** cada zona conserva su plantilla

#### Scenario: Plantilla bloqueada con huecos
- **WHEN** se intenta cambiar la plantilla de una zona que ya
  tiene huecos
- **THEN** la operación se rechaza

### Requirement: Renombrar código de zona con cascada
Al cambiar el código de una zona, el sistema SHALL exigir
unicidad del nuevo código en el almacén. SHALL reescribir el
primer tramo del código de todos los huecos de esa zona,
incluidos los eliminados, en la misma operación. Si algún
código de hueco resultante ya existe en el almacén, SHALL
rechazar el cambio completo. El identificador del hueco SHALL
permanecer. El rename SHALL NOT cambiar la plantilla.

#### Scenario: Rename sin huecos
- **WHEN** se cambia el código de una zona sin huecos a uno
  libre en el almacén
- **THEN** la zona queda con el código nuevo

#### Scenario: Rename con huecos vivos y eliminados
- **WHEN** se cambia el código de zona `PCK` a `PIC` y esa zona
  tiene huecos activos y eliminados
- **THEN** todos esos huecos pasan a códigos que empiezan por
  `PIC` y conservan su id

#### Scenario: Colisión al renombrar
- **WHEN** el rename de zona produciría un código de hueco ya
  usado en el almacén
- **THEN** no cambia ni la zona ni ningún hueco

### Requirement: Sin baja de zona en este corte
Este corte SHALL NOT permitir borrar zonas.

#### Scenario: Sin acción borrar
- **WHEN** un actor abre el tab Zonas
- **THEN** no hay acción de borrar zona

### Requirement: Acceso HTTP de zonas bajo stocks
Las rutas de zonas y de encendido de mapa SHALL vivir bajo
`/admin/stocks/stores/{store}` y el gate del Module `stocks`.
Sin permiso de edición del almacén SHALL responder 403. Un
almacén de otra company SHALL NOT ser operable (R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza el alta de
  zona
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas de zonas no son usables

### Requirement: Fila de zona abre sus huecos
En el tab Zonas del Edit, la fila de una zona SHALL ofrecer
abrir los huecos de esa zona según `inventory-store-bins`.
SHALL NOT haber tab Huecos del almacén.

#### Scenario: Acción huecos en la fila
- **WHEN** un actor autorizado ve el listado de zonas de un
  almacén con mapa
- **THEN** la fila de la zona permite abrir los huecos de esa
  zona
