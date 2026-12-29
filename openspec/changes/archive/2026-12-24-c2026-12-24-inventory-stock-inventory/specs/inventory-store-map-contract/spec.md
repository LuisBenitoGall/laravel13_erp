# Spec Delta

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del mapa
(`has_map`, zona, celda, unicidad, tenant, status de la celda).
La UI de zonas SHALL vivir en `inventory-store-zones`. La UI
de celdas SHALL vivir en `inventory-store-bins`. El generador
SHALL vivir en `inventory-store-bin-generator`. Ampliar SHALL
vivir en `inventory-store-bin-expand`. El kardex persistible
SHALL vivir en `inventory-stock-kardex`. La consulta de
existencias SHALL vivir en `inventory-stock-inventory`.
SHALL NOT exponer canvas. SHALL NOT añadir Functionality de
menú del mapa.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks del contrato del
  mapa
- **THEN** no hay canvas
