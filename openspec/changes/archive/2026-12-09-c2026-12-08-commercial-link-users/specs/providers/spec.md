# Spec Delta — providers

## MODIFIED Requirements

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
