# Spec Delta

## Purpose

CRUD de patrones de referenciación de productos (`doc_type=product`) bajo
Catálogo: Functionality `product-patterns`, ServerTable e Inertia, con
permisos Spatie propios.

## ADDED Requirements

### Requirement: CRUD patrones de producto
El sistema SHALL exponer Index (`ServerTable`), Create y Edit de patrones
con `doc_type=product` de la CurrentCompany, soft delete con
`product-patterns.delete`, y middleware de Module `products`. Rutas bajo
`/admin/products/patterns*`. Create SHALL ofrecer builder de segmentos
(texto, dígitos, year) con preview del ejemplo; Edit SHALL NOT permitir
reeditar segmentos.

#### Scenario: Listado autorizado
- **WHEN** un actor con `product-patterns.view` y módulo `products`
  disponible navega a `/admin/products/patterns`
- **THEN** ve el ServerTable de patrones de producto de su company

#### Scenario: Alta con preview
- **WHEN** un actor autorizado compone segmentos válidos (≥1 digits) y
  guarda
- **THEN** el patrón queda Active/Inactive según formulario y el listado
  muestra la representación del patrón

#### Scenario: Sin permiso o ajeno
- **WHEN** un actor sin permiso o de otra company fuerza mutaciones
- **THEN** recibe 403 o rechazo de perímetro

### Requirement: Functionality product-patterns y menú
El sistema SHALL registrar Functionality slug `product-patterns` bajo
Module `products`, permisos
`product-patterns.{view,viewAny,create,update,delete}`, e ítem de menú
«Artículos patrones» bajo Catálogo, visible con capas del módulo y
`product-patterns.view`.

#### Scenario: Entrada de menú
- **WHEN** un actor con Module `products` disponible y
  `product-patterns.view` obtiene el menú
- **THEN** ve Catálogo → Artículos patrones apuntando al listado

#### Scenario: Sin product-patterns.view
- **WHEN** un actor tiene `catalogue.view` pero no `product-patterns.view`
- **THEN** ve Artículos y no ve Artículos patrones

### Requirement: Solo doc_type product en este CRUD
Este CRUD SHALL filtrar y crear únicamente patrones con
`doc_type=product`. SHALL NOT exponer UI de patrones de presupuesto,
pedido, albarán o factura.

#### Scenario: No lista otros doc_type
- **WHEN** existen patrones de otro `doc_type` en la misma company
- **THEN** el Index de Artículos patrones no los muestra
