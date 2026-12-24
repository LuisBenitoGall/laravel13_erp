# Spec Delta

## MODIFIED Requirements

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar pantallas de kardex,
reservas, CRUD de lotes, nº de serie, Index de flags,
Functionality Batch, candados por movimientos ni el lote
único oculto cuando `batch_management` es `false`. El
kardex persistible SHALL vivir en `inventory-stock-kardex`.

#### Scenario: Sin kardex ni Index
- **WHEN** se revisan rutas y UI de este corte
- **THEN** no hay kardex, CRUD de lotes ni columnas nuevas
  en el Index de productos
