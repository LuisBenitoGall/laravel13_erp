# Spec Delta

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del mapa
(`has_map`, zona, hueco, unicidad, tenant, status del hueco).
La UI de zonas SHALL vivir en `inventory-store-zones`. La UI
de huecos SHALL vivir en `inventory-store-bins`. El generador
SHALL vivir en `inventory-store-bin-generator`. Ampliar SHALL
vivir en `inventory-store-bin-expand`. El kardex persistible
SHALL vivir en `inventory-stock-kardex`. SHALL NOT exponer
canvas ni pantallas de kardex. SHALL NOT añadir Functionality
de menú.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks
- **THEN** no hay kardex ni canvas
