# Spec Delta

## MODIFIED Requirements

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer un menú propio de
kardex. El histórico de movimientos SHALL vivir en
Inventario según `inventory-stock-history`. El alta
manual SHALL vivir en Inventario según la oleada de
alta. La consulta de saldo de existencias SHALL vivir
en `inventory-stock-inventory`. El CRUD de almacenes
SHALL mostrar existencias según ese capability.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en este corte
- **THEN** el histórico de movimientos se consulta
  desde Inventario
