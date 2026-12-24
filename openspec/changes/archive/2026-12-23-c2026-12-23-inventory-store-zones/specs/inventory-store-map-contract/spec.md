# Spec Delta

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del mapa
(`has_map`, zona, hueco, unicidad, tenant). La UI de zonas y el
encendido del mapa SHALL vivir en `inventory-store-zones`. SHALL
NOT exigir ya que Stocks carezca de pantallas de zona. SHALL NOT
exponer CRUD de huecos, generador, canvas, kardex ni movimientos.
SHALL NOT añadir Functionality de menú.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks
- **THEN** no hay CRUD de huecos, kardex ni canvas
