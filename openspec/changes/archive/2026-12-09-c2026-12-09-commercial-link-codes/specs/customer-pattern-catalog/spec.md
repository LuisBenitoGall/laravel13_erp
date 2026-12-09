# Spec Delta — customer-pattern-catalog

## Purpose

CRUD de patrones de numeración de códigos de cliente
(`doc_type=customer`) bajo Empresas.

## ADDED Requirements

### Requirement: CRUD patrones de cliente
El sistema SHALL exponer Index (`ServerTable`), Create y Edit de patrones
con `doc_type=customer` de la CurrentCompany, soft delete con
`customer-patterns.delete`, y middleware de Module `companies`. Rutas bajo
`/admin/companies/customer-patterns*` (R-URL-01). Create SHALL ofrecer
builder de segmentos (≥1 digits) con preview; Edit SHALL NOT permitir
reeditar segmentos.

#### Scenario: Listado autorizado
- **WHEN** un actor con `customer-patterns.view` y módulo `companies`
  disponible navega a `/admin/companies/customer-patterns`
- **THEN** ve el ServerTable de patrones de cliente de su company

#### Scenario: Alta con preview
- **WHEN** un actor autorizado compone segmentos válidos y guarda
- **THEN** el patrón queda persistido solo con `doc_type=customer`

#### Scenario: Sin permiso o ajeno
- **WHEN** un actor sin permiso o de otra company fuerza mutaciones
- **THEN** recibe 403 o rechazo de perímetro

### Requirement: Functionality customer-patterns y menú
El sistema SHALL registrar Functionality slug `customer-patterns` bajo
Module `companies`, permisos
`customer-patterns.{view,viewAny,create,update,delete}`, e ítem de menú
«Patrones de clientes» bajo Empresas (tras Clientes), visible con capas
del módulo y `customer-patterns.view`.

#### Scenario: Entrada de menú
- **WHEN** un actor con Module `companies` disponible y
  `customer-patterns.view` obtiene el menú
- **THEN** ve Empresas → Patrones de clientes apuntando al listado

### Requirement: Solo doc_type customer en este CRUD
Este CRUD SHALL filtrar y crear únicamente patrones con
`doc_type=customer`.

#### Scenario: No mezcla tipos
- **WHEN** se lista el Index de patrones de cliente
- **THEN** no aparecen patrones product ni provider
