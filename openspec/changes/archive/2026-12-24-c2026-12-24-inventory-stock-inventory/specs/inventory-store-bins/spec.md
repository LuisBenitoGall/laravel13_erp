# Spec Delta

## MODIFIED Requirements

### Requirement: Huecos desde la fila de la zona
Desde el listado de zonas del Edit de un almacén, un actor
autorizado SHALL poder abrir las celdas de esa zona. SHALL NOT
haber Index de celdas de toda la company ni un tab de celdas
del almacén. SHALL NOT haber página Show de la celda. Las URIs
SHALL cumplir R-URL-01. El listado SHALL ser ServerTable de
esa zona e incluir la cantidad de existencias de esa celda.

#### Scenario: Abrir huecos de una zona
- **WHEN** un actor autorizado actúa sobre la fila de una zona
- **THEN** ve el listado ServerTable de celdas de esa zona

#### Scenario: Huecos de otra zona o almacén
- **WHEN** se listan o mutan celdas de una zona
- **THEN** solo aplican celdas de esa zona, de ese almacén y
  de la company de sesión (R-TEN-05)

### Requirement: Status Active e Inactive del hueco
Un actor autorizado SHALL poder activar o desactivar una
celda. Desactivar SHALL NOT liberar ni reciclar el código.
SHALL NOT desactivar una celda cuya cantidad de existencias
sea distinta de cero. Este corte SHALL NOT editar el código
de la celda ni cambiarla de zona.

#### Scenario: Desactivar conserva código
- **WHEN** se desactiva una celda sin stock
- **THEN** queda Inactive y su código sigue ocupado en el
  almacén

#### Scenario: Reactivar
- **WHEN** se activa una celda Inactive
- **THEN** queda Active con el mismo código

#### Scenario: Desactivar celda con stock
- **WHEN** se intenta desactivar una celda con cantidad
  distinta de cero
- **THEN** la operación se rechaza

## ADDED Requirements

### Requirement: Terminología UI celda
En las vistas, el sitio nombrado del mapa SHALL llamarse
Celda en castellano y Cel·la en catalán. El inglés SHALL
seguir Bin. El tramo de plantilla `slot` SHALL usar el
mismo rótulo. Los nombres internos `StoreBin` SHALL
permanecer.

#### Scenario: Listado de celdas en castellano
- **WHEN** un actor abre el listado de sitios de una zona
  en castellano
- **THEN** la UI dice Celda / Celdas
