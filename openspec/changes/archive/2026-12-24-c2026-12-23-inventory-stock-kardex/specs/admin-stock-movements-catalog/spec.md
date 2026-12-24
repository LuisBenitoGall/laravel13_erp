# Spec Delta

## Purpose

Catálogo global de tipos de movimiento de stock en
Configuración: CRUD, signos y semilla de básicos, sin
tenancy por company.

## ADDED Requirements

### Requirement: Catálogo global de tipos de movimiento
El sistema SHALL persistir los tipos de movimiento de
stock como catálogo global, sin `company_id`, común a
todas las empresas. Cada tipo SHALL tener acrónimo único,
nombre, signo y status Active/Inactive. El signo SHALL
ser `s`, `r`, `x` o `y`. `s` SHALL sumar. `r` SHALL
restar. `x` SHALL ser traspaso entre almacenes. `y`
SHALL ser devolución interna y sumar. El acrónimo y el
signo SHALL ser inmutables tras el alta.

#### Scenario: Tipos visibles entre companies
- **WHEN** dos companies distintas consultan el catálogo
- **THEN** ven los mismos tipos, sin filtro de tenant

#### Scenario: Signo inválido
- **WHEN** se intenta guardar un tipo con un signo
  distinto de `s`, `r`, `x` o `y`
- **THEN** la operación se rechaza

### Requirement: Semilla de tipos básicos
El sistema SHALL sembrar `EM` (entrada manual, `s`),
`SM` (salida manual, `r`), `TA` (traspaso almacén, `x`)
y `DI` (devolución interna, `y`), todos Active. SHALL
permitir crear el resto a mano. El Index SHALL NOT
sembrar al abrirse.

#### Scenario: Semilla presente
- **WHEN** un actor autorizado lista los tipos tras la
  semilla
- **THEN** ve `EM`, `SM`, `TA` y `DI` con esos signos

### Requirement: CRUD Admin Configuración de tipos
El sistema SHALL exponer bajo Configuración el Index
ServerTable de tipos, con alta y edición, toggle
Active/Inactive y borrado. Functionality
`stock-movements` y permisos `stock-movements.*`. URIs
bajo `/admin/settings/stock-movements`. Un tipo Inactive
SHALL NOT usarse en líneas nuevas de kardex. SHALL NOT
borrar un tipo sembrado `EM`/`SM`/`TA`/`DI` ni un tipo
ya usado en el kardex.

#### Scenario: Usuario autorizado abre tipos
- **WHEN** un actor con `stock-movements.view` abre
  Configuración de tipos
- **THEN** ve el Index ServerTable

#### Scenario: Sin permiso view
- **WHEN** un actor sin `stock-movements.view` y sin
  Super Admin fuerza el Index
- **THEN** recibe 403

#### Scenario: Tipo sembrado no se borra
- **WHEN** se intenta borrar `EM`
- **THEN** la operación se rechaza

#### Scenario: Tipo usado no se borra
- **WHEN** se intenta borrar un tipo que ya tiene
  líneas de kardex
- **THEN** la operación se rechaza
