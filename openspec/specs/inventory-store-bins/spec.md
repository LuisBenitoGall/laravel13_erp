## Purpose

Permite listar, crear por tramos y activar o desactivar huecos de
una zona desde la edición del almacén, sin borrar huecos. El
generador por rangos vive en `inventory-store-bin-generator`;
Ampliar en `inventory-store-bin-expand`.

## Requirements

### Requirement: Huecos desde la fila de la zona
Desde el listado de zonas del Edit de un almacén, un actor
autorizado SHALL poder abrir los huecos de esa zona. SHALL NOT
haber Index de huecos de toda la company ni un tab Huecos del
almacén. SHALL NOT haber página Show del hueco. Las URIs SHALL
cumplir R-URL-01. El listado SHALL ser ServerTable de esa zona.

#### Scenario: Abrir huecos de una zona
- **WHEN** un actor autorizado actúa sobre la fila de una zona
- **THEN** ve el listado ServerTable de huecos de esa zona

#### Scenario: Huecos de otra zona o almacén
- **WHEN** se listan o mutan huecos de una zona
- **THEN** solo aplican huecos de esa zona, de ese almacén y de
  la company de sesión (R-TEN-05)

### Requirement: Alta de hueco por tramos
En una zona de un almacén con mapa, el sistema SHALL permitir
crear un hueco informando un tramo por cada segmento de la
plantilla. El código de zona SHALL ir fijo. El servidor SHALL
componer el código completo y SHALL rechazar tramos incompletos
o códigos que no cumplan la plantilla o la unicidad del almacén.
El alta SHALL dejar el hueco Active.

#### Scenario: Alta picking fino
- **WHEN** un actor autorizado crea un hueco en zona `PCK` con
  plantilla pasillo, estantería, nivel y hueco e informa `A`,
  `03`, `02`, `B`
- **THEN** queda persistido el hueco `PCK-A-03-02-B` Active

#### Scenario: Tramos incompletos
- **WHEN** falta un tramo exigido por la plantilla
- **THEN** la operación se rechaza

#### Scenario: Código duplicado
- **WHEN** el código compuesto ya existe en el almacén
- **THEN** la operación se rechaza

#### Scenario: Código libre rechazado
- **WHEN** se intenta crear un hueco enviando solo el código
  completo en texto libre
- **THEN** la operación se rechaza

### Requirement: Status Active e Inactive del hueco
Un actor autorizado SHALL poder activar o desactivar un hueco.
Desactivar SHALL NOT liberar ni reciclar el código. Este corte
SHALL NOT editar el código del hueco ni cambiarlo de zona.

#### Scenario: Desactivar conserva código
- **WHEN** se desactiva un hueco
- **THEN** queda Inactive y su código sigue ocupado en el almacén

#### Scenario: Reactivar
- **WHEN** se activa un hueco Inactive
- **THEN** queda Active con el mismo código

### Requirement: Sin baja de hueco en este corte
Este corte SHALL NOT permitir borrar huecos.

#### Scenario: Sin acción borrar
- **WHEN** un actor abre el listado de huecos de una zona
- **THEN** no hay acción de borrar hueco

### Requirement: Acceso HTTP de huecos bajo stocks
Las rutas de huecos SHALL vivir bajo
`/admin/stocks/stores/{store}/zones/{zone}` y el gate del Module
`stocks`. Sin permiso de edición del almacén SHALL responder 403.
Un almacén o zona de otra company SHALL NOT ser operable
(R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza el alta de hueco
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas de huecos no son usables
