# Spec Delta — provider-pattern-catalog

## Purpose

CRUD de patrones de numeración de códigos de proveedor
(`doc_type=provider`) bajo Empresas.

## ADDED Requirements

### Requirement: CRUD patrones de proveedor
El sistema SHALL exponer Index (`ServerTable`), Create y Edit de patrones
con `doc_type=provider` de la CurrentCompany, soft delete con
`provider-patterns.delete`, y middleware de Module `companies`. Rutas bajo
`/admin/companies/provider-patterns*` (R-URL-01). Create SHALL ofrecer
builder de segmentos (≥1 digits) con preview; Edit SHALL NOT permitir
reeditar segmentos.

#### Scenario: Listado autorizado
- **WHEN** un actor con `provider-patterns.view` y módulo `companies`
  disponible navega a `/admin/companies/provider-patterns`
- **THEN** ve el ServerTable de patrones de proveedor de su company

#### Scenario: Alta con preview
- **WHEN** un actor autorizado compone segmentos válidos y guarda
- **THEN** el patrón queda persistido solo con `doc_type=provider`

#### Scenario: Sin permiso o ajeno
- **WHEN** un actor sin permiso o de otra company fuerza mutaciones
- **THEN** recibe 403 o rechazo de perímetro

### Requirement: Functionality provider-patterns y menú
El sistema SHALL registrar Functionality slug `provider-patterns` bajo
Module `companies`, permisos
`provider-patterns.{view,viewAny,create,update,delete}`, e ítem de menú
«Patrones de proveedores» bajo Empresas (tras Proveedores), visible con
capas del módulo y `provider-patterns.view`.

#### Scenario: Entrada de menú
- **WHEN** un actor con Module `companies` disponible y
  `provider-patterns.view` obtiene el menú
- **THEN** ve Empresas → Patrones de proveedores apuntando al listado

### Requirement: Solo doc_type provider en este CRUD
Este CRUD SHALL filtrar y crear únicamente patrones con
`doc_type=provider`.

#### Scenario: No mezcla tipos
- **WHEN** se lista el Index de patrones de proveedor
- **THEN** no aparecen patrones product ni customer
