# Spec Delta

## Purpose

Permite generar huecos de una zona por rangos desde su página
de huecos, con vista previa, sin pisar códigos ya usados.

## ADDED Requirements

### Requirement: Generar huecos desde la página de la zona
En la página de huecos de una zona, un actor autorizado SHALL
poder generar huecos de esa zona. El CTA SHALL estar en la
barra superior de la vista. SHALL NOT generar huecos de otra
zona ni de otro almacén. El alta a mano de esa página SHALL
seguir disponible. Las URIs SHALL cumplir R-URL-01.

#### Scenario: CTA Generar arriba
- **WHEN** un actor autorizado abre los huecos de una zona
- **THEN** ve el CTA de generar en la barra superior

#### Scenario: Generación de otra zona
- **WHEN** se genera en una zona
- **THEN** solo se crean huecos de esa zona, de ese almacén
  y de la company de sesión (R-TEN-05)

### Requirement: Rangos con ancho por tramo
El generador SHALL pedir un rango desde–hasta por cada
segmento de la plantilla. Desde y hasta SHALL ser letras
sueltas o números del mismo ancho, y desde SHALL NOT ser
posterior a hasta. El servidor SHALL expandir cada rango y
componer los códigos completos con el código de zona fijo.

#### Scenario: Rango picking
- **WHEN** en zona `PCK` se informa pasillo `A–C`, rack
  `01–08`, nivel `1–4` y hueco `A–B`
- **THEN** la expansión incluye `PCK-A-01-1-A` y
  `PCK-C-08-4-B`

#### Scenario: Ancho distinto
- **WHEN** un rango numérico mezcla anchos (`1–08`)
- **THEN** la operación se rechaza

### Requirement: Previsualizar antes de persistir
Antes de persistir, el sistema SHALL mostrar el recuento
de huecos a crear y una muestra de códigos. SHALL NOT
persistir en el paso de previsualización. Una tanda SHALL
NOT superar 2000 huecos.

#### Scenario: Vista previa
- **WHEN** un actor autorizado pide previsualizar rangos
  válidos
- **THEN** ve el recuento y códigos de muestra y aún no
  hay huecos nuevos persistidos

#### Scenario: Tanda demasiado grande
- **WHEN** la expansión supera 2000 huecos
- **THEN** la operación se rechaza y no se persiste nada

### Requirement: Choque aborta la tanda
Si algún código de la tanda ya existe en el almacén,
incluidos Inactive y eliminados, el sistema SHALL NOT
crear ningún hueco de esa tanda. Si no hay choque, SHALL
persistir todos Active.

#### Scenario: Un código ya existe
- **WHEN** la tanda incluye un código ya ocupado en el
  almacén
- **THEN** no se persiste ningún hueco nuevo de esa tanda

#### Scenario: Tanda libre
- **WHEN** ningún código de la tanda existe en el almacén
- **THEN** se persisten todos los huecos de la tanda Active

### Requirement: Acceso HTTP del generador bajo stocks
Las rutas del generador SHALL vivir bajo
`/admin/stocks/stores/{store}/zones/{zone}` y el gate del
Module `stocks`. Sin permiso de edición del almacén SHALL
responder 403. Un almacén o zona de otra company SHALL NOT
ser operable (R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza la
  generación
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas del generador no son usables
