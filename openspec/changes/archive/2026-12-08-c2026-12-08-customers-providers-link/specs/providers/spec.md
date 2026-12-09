# Spec Delta

## Purpose

Circuito Proveedores bajo Empresas: listar y gestionar vínculos donde
la company de sesión es el comprador (`customer_id`), simétrico al de
Clientes en alta/vínculo y Edit.

## ADDED Requirements

### Requirement: Menú y Functionality providers
El sistema SHALL registrar Functionality `providers` bajo Module
`empresas` y exponer el ítem Proveedores hacia
`/admin/companies/providers`, colocado **inmediatamente después** de
Clientes (orden tras workplaces/worksites/customers).

#### Scenario: Orden de menú
- **WHEN** un actor con permiso ve el menú Empresas
- **THEN** Proveedores aparece a continuación de Clientes

### Requirement: Index Proveedores por customer_id
El Index SHALL listar filas `customer_providers` con
`customer_id` = company de sesión (ServerTable), con Create/Edit bajo
`/admin/companies/providers*`. URIs SHALL cumplir R-URL-01.

#### Scenario: Solo mis compras
- **WHEN** la sesión es ACME y existen filas ACME→X (ACME vende) y
  Y→ACME (ACME compra)
- **THEN** el Index Proveedores muestra Y→ACME, no ACME→X

### Requirement: Create/Edit proveedor simétrico
Create proveedor SHALL usar el mismo patrón de dos columnas XOR y
checkbox “también como cliente”; Edit SHALL usar tabs con solo General
en este change; post-create redirect a Edit proveedor.

#### Scenario: Alta proveedor
- **WHEN** un actor vincula o crea contraparte como proveedor
- **THEN** existe fila con `customer_id` = sesión y
  `provider_id` = contraparte, y llega al Edit
