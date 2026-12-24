# Spec Delta

## Purpose

Contrato persistible del mapa interno de un almacén: opt-in, zonas con
plantilla propia y huecos con código único, sin UI de mapa ni stock.

## ADDED Requirements

### Requirement: Mapa opt-in por almacén
El sistema SHALL persistir en el almacén si tiene mapa interno. El
alta SHALL dejar el mapa apagado. Un almacén sin mapa SHALL existir
solo con los datos vigentes de almacén. SHALL NOT crear zonas ni
huecos al crear un almacén. SHALL NOT persistir zona ni hueco si el
almacén no tiene el mapa encendido.

#### Scenario: Alta de almacén sin mapa
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** el almacén existe con el mapa apagado y sin zonas ni huecos

#### Scenario: Sin mapa no hay zona
- **WHEN** se intenta persistir una zona en un almacén sin mapa
- **THEN** la operación se rechaza

### Requirement: Zona con plantilla propia
En un almacén con mapa, el sistema SHALL persistir zonas con código,
nombre y plantilla de nomenclatura. Cada zona SHALL poder tener una
plantilla distinta de otra zona del mismo almacén. El código de zona
SHALL ser único en el almacén, también respecto de zonas eliminadas.

#### Scenario: Dos zonas, dos plantillas
- **WHEN** un almacén con mapa tiene una zona de picking y una zona
  de campa con plantillas distintas
- **THEN** cada zona conserva su propia plantilla

#### Scenario: Código de zona repetido
- **WHEN** se intenta persistir en el mismo almacén dos zonas con el
  mismo código
- **THEN** la operación se rechaza

### Requirement: Hueco nombrado por código completo
El sistema SHALL persistir huecos como sitio nombrado de una zona.
La identidad del hueco SHALL ser el código completo de su ruta,
incluido el código de zona. El código SHALL coincidir con la
plantilla de esa zona. SHALL NOT incluir producto, lote ni ocupación.

#### Scenario: Código de ruta
- **WHEN** se persiste un hueco de picking con ruta de pasillo,
  módulo, nivel y hueco
- **THEN** queda identificado por el código completo de esa ruta

#### Scenario: Código incoherente con la plantilla
- **WHEN** el código del hueco no respeta la plantilla de su zona
- **THEN** la operación se rechaza

### Requirement: Unicidad del hueco en el almacén
El código completo del hueco SHALL ser único dentro del almacén,
también respecto de huecos eliminados. El mismo código SHALL poder
existir en otro almacén de la misma company.

#### Scenario: Código completo único
- **WHEN** se intenta persistir en el mismo almacén dos huecos con
  el mismo código completo
- **THEN** la operación se rechaza

#### Scenario: Mismo código en otro almacén
- **WHEN** dos almacenes de la misma company tienen un hueco con el
  mismo código completo
- **THEN** ambos pueden persistir

### Requirement: Tenant del mapa
Zonas y huecos SHALL pertenecer a la company de sesión y al almacén
padre. Lecturas y persistencia SHALL respetar R-TEN-05.

#### Scenario: Tenant del mapa
- **WHEN** se persiste zona o hueco de un almacén
- **THEN** solo aplica a la company de sesión (R-TEN-05)

#### Scenario: Aislamiento cruzado
- **WHEN** un actor intenta persistir o leer zona o hueco de un
  almacén de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Contrato sin UI de mapa ni stock
Este corte SHALL persistir el contrato y cubrirlo con factories y
tests. SHALL NOT exponer CRUD de zonas o huecos, generador, canvas,
kardex ni movimientos de stock. SHALL NOT añadir Functionality de
menú.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks de este corte
- **THEN** no hay Index ni formularios de zonas o huecos, ni kardex,
  ni canvas
