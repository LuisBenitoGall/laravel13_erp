# Spec Delta — worksites

## ADDED Requirements

### Requirement: Edit maestro Mis CC sin pricing de venta
La ficha Edit de centros de coste de la company de sesión
(`/admin/companies/worksites/{worksite}/edit`) SHALL NOT exponer
gestión de tarifas ni de márgenes de venta (tabs, paneles o props
de pool). Esa ficha gestiona el maestro del CC (datos, direcciones,
estado), no condiciones de venta.

#### Scenario: Sin tab Tarifas ni Márgenes
- **WHEN** un actor autorizado abre Edit de un CC de su sesión
- **THEN** no ve pestaña Tarifas ni pestaña Márgenes ni UI para
  asignar el pool de venta de ese CC

#### Scenario: Props sin pool
- **WHEN** se carga esa ficha Edit
- **THEN** la página no recibe listados ni opciones de tarifas o
  márgenes del pool CC×provider
