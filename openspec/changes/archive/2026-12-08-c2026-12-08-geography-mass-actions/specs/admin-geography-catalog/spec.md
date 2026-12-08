# Spec Delta

## ADDED Requirements

### Requirement: Acciones masivas de status en Indexes geográficos
El sistema SHALL exponer en los Index ServerTable de Country, Province
y Town acciones masivas de activar y desactivar, autorizadas con
`countries.update` (Province y Town delegan en `countries.*`).

#### Scenario: Mass status países
- **WHEN** un actor autorizado selecciona varios países y elige
  activar o desactivar
- **THEN** todas las filas seleccionadas quedan con ese status

#### Scenario: Mass status provincias y poblaciones
- **WHEN** un actor autorizado hace lo mismo en Provincias o
  Poblaciones
- **THEN** el status se aplica a todas las seleccionadas de esa tabla

#### Scenario: Sin permiso update
- **WHEN** un actor sin `countries.update` intenta cambiar status en
  masa
- **THEN** la operación se rechaza

### Requirement: Acciones masivas de borrado todo o nada
El sistema SHALL exponer eliminación masiva en esos Indexes,
autorizada con `countries.delete`. Si alguna fila del conjunto está
bloqueada por las mismas reglas que el delete unitario, SHALL NOT
eliminarse ninguna y SHALL informarse el error.

#### Scenario: Mass delete todo o nada
- **WHEN** un actor autorizado intenta eliminar en masa un conjunto
  donde al menos una fila está bloqueada por las reglas unitarias
- **THEN** no se elimina ninguna fila del conjunto y se informa el
  error

#### Scenario: Mass delete permitido
- **WHEN** todas las filas seleccionadas son borrables según las
  reglas unitarias
- **THEN** todas se soft-deletean

#### Scenario: Sin permiso delete
- **WHEN** un actor sin `countries.delete` intenta eliminar en masa
- **THEN** la operación se rechaza
