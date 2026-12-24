# Spec Delta

## Purpose

Permite ampliar los huecos de una zona saltando códigos ya
usados, con vista previa, sin cambiar la regla de Generar.

## ADDED Requirements

### Requirement: Ampliar huecos desde la página de la zona
En la página de huecos de una zona, un actor autorizado
SHALL poder ampliar huecos de esa zona. El CTA Ampliar
SHALL estar en la barra superior, distinto de Generar.
SHALL NOT ampliar huecos de otra zona ni de otro almacén.
Las URIs SHALL cumplir R-URL-01.

#### Scenario: CTA Ampliar arriba
- **WHEN** un actor autorizado abre los huecos de una zona
- **THEN** ve el CTA Ampliar en la barra superior

#### Scenario: Ampliación de otra zona
- **WHEN** se amplía en una zona
- **THEN** solo se crean huecos de esa zona, de ese
  almacén y de la company de sesión (R-TEN-05)

### Requirement: Ampliar salta códigos existentes
Ampliar SHALL usar los mismos rangos con ancho por tramo
que Generar. SHALL omitir los códigos de la tanda que ya
existan en el almacén, incluidos Inactive y eliminados.
SHALL crear solo los códigos libres, Active. SHALL NOT
modificar ni reciclar los huecos existentes. Una tanda
expandida SHALL NOT superar 2000 códigos. Un rango con
forma inválida SHALL rechazarse.

#### Scenario: Alargar pasillo
- **WHEN** la zona `PCK` ya tiene pasillos `A–C` y se
  amplía a `A–D` con el resto de rangos iguales
- **THEN** se crean solo los huecos del pasillo `D`

#### Scenario: No pisa Inactive
- **WHEN** un código de la tanda existe Inactive
- **THEN** ese hueco no se reactiva ni se duplica

#### Scenario: No recicla eliminado
- **WHEN** un código de la tanda existe eliminado
- **THEN** ese hueco no se restaura ni se duplica

#### Scenario: Ancho distinto
- **WHEN** un rango numérico mezcla anchos (`1–08`)
- **THEN** la operación se rechaza

#### Scenario: Tanda demasiado grande
- **WHEN** la expansión supera 2000 códigos
- **THEN** la operación se rechaza y no se persiste nada

### Requirement: Previsualizar ampliar antes de persistir
Antes de persistir, Ampliar SHALL mostrar cuántos huecos
son nuevos, cuántos ya existían y una muestra de códigos
nuevos. SHALL NOT persistir en el paso de preview.

#### Scenario: Vista previa de ampliación
- **WHEN** un actor autorizado previsualiza Ampliar con
  códigos nuevos y existentes
- **THEN** ve recuentos de nuevos y existentes y aún no
  hay huecos nuevos persistidos

#### Scenario: Vista previa sin huecos nuevos
- **WHEN** un actor autorizado previsualiza Ampliar con
  todos los códigos ya existentes
- **THEN** ve cero huecos nuevos y aún no se persiste nada

### Requirement: Cero huecos nuevos es error
Si todos los códigos de la tanda de Ampliar ya existen
en el almacén, el sistema SHALL rechazar la operación y
SHALL NOT persistir nada.

#### Scenario: Rango ya cubierto
- **WHEN** se amplía un rango cuyos códigos ya existen
  todos
- **THEN** la operación se rechaza y no hay huecos nuevos

### Requirement: Acceso HTTP de ampliar bajo stocks
Las rutas de Ampliar SHALL vivir bajo
`/admin/stocks/stores/{store}/zones/{zone}` y el gate del
Module `stocks`. Sin permiso de edición del almacén SHALL
responder 403. Un almacén o zona de otra company SHALL NOT
ser operable (R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza Ampliar
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas de Ampliar no son usables
