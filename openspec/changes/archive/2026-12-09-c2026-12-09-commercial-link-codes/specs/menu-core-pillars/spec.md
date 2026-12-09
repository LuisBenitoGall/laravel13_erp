# Spec Delta — menu-core-pillars

## ADDED Requirements

### Requirement: Menú Empresas con patrones de cliente y proveedor
El pilar Empresas SHALL incluir «Patrones de clientes»
(`customer-patterns` → `/admin/companies/customer-patterns`)
inmediatamente tras Clientes, y «Patrones de proveedores»
(`provider-patterns` → `/admin/companies/provider-patterns`)
inmediatamente tras Proveedores, sin sustituir esas entradas.

#### Scenario: Orden relativo
- **WHEN** un actor con permisos `.view` de esas Functionalities ve el
  menú Empresas
- **THEN** el orden incluye … Clientes → Patrones de clientes → …
  Proveedores → Patrones de proveedores …
