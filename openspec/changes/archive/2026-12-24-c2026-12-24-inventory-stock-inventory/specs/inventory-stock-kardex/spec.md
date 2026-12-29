# Spec Delta

## MODIFIED Requirements

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer listado de
movimientos ni alta manual de kardex. La consulta de
saldo de existencias SHALL vivir en
`inventory-stock-inventory`. El CRUD de almacenes
SHALL mostrar existencias según ese capability.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay listado de movimientos ni alta
  manual de kardex
