## Purpose

Circuito Proveedores bajo Empresas: listar y gestionar vínculos donde
la company de sesión es el comprador (`customer_id`), simétrico al de
Clientes en alta/vínculo y Edit.

## Requirements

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
checkbox “también como cliente”; Edit SHALL usar tabs con General y
Usuarios (véase `commercial-link-users`); post-create redirect a Edit
proveedor.

#### Scenario: Alta proveedor
- **WHEN** un actor vincula o crea contraparte como proveedor
- **THEN** existe fila con `customer_id` = sesión y
  `provider_id` = contraparte, y llega al Edit

#### Scenario: Tab Usuarios en Edit proveedor
- **WHEN** el actor abre Edit de un vínculo proveedor
- **THEN** puede seleccionar el tab Usuarios

### Requirement: Tab Centros de trabajo en Edit proveedor
El Edit de proveedor SHALL incluir el tab Centros de trabajo (véase
`commercial-link-workplaces`).

#### Scenario: Tab disponible
- **WHEN** el actor abre Edit de un vínculo proveedor
- **THEN** puede seleccionar el tab Centros de trabajo

### Requirement: Tab Centros de coste en Edit proveedor
El Edit de proveedor SHALL incluir el tab Centros de coste (véase
`commercial-link-worksites`).

#### Scenario: Tab disponible
- **WHEN** el actor abre Edit de un vínculo proveedor
- **THEN** puede seleccionar el tab Centros de coste

### Requirement: Códigos en Edit proveedor (tab General)
El Edit de proveedor (sesión = `customer_id` de la fila) SHALL permitir
gestionar **solo** el lado provider_* en el tab General según
`commercial-link-codes` (selector de patrón XOR legacy; código emitido
RO con reset). SHALL NOT tener tab «Códigos» ni exponer/editar el lado
customer_*. Authz: `providers.update`.

#### Scenario: Emisión lado propio
- **WHEN** el actor elige un patrón Active de proveedor y el lado
  provider está vacío
- **THEN** al guardar se asignan `provider_code` y
  `provider_numbering_pattern_id`

#### Scenario: Sin código de cliente en ficha proveedor
- **WHEN** el actor abre Edit proveedor
- **THEN** no se muestra ni se acepta mutación del lado customer_*
