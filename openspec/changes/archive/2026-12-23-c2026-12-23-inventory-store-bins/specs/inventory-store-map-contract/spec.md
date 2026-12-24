# Spec Delta

## ADDED Requirements

### Requirement: Status persistible del hueco
El hueco SHALL persistir status Active o Inactive. El alta
SHALL dejarlo Active. Un hueco Inactive SHALL conservar su
código único en el almacén.

#### Scenario: Alta persiste Active
- **WHEN** se persiste un hueco nuevo coherente con la plantilla
- **THEN** queda Active

#### Scenario: Inactive no recicla código
- **WHEN** un hueco queda Inactive
- **THEN** su código completo sigue ocupado en el almacén

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del mapa
(`has_map`, zona, hueco, unicidad, tenant, status del hueco).
La UI de zonas SHALL vivir en `inventory-store-zones`. La UI
de huecos SHALL vivir en `inventory-store-bins`. SHALL NOT
exponer generador, canvas, kardex ni movimientos. SHALL NOT
añadir Functionality de menú.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks
- **THEN** no hay generador, kardex ni canvas
