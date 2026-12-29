# Spec Delta

## MODIFIED Requirements

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar pantallas de kardex,
reservas, CRUD de lotes, nº de serie, Index de flags
ni Functionality Batch. El lote de arranque oculto
cuando `batch_management` es `false` SHALL vivir en
`inventory-stock-lots`. El
kardex persistible SHALL vivir en `inventory-stock-kardex`.
Apagar `batch_management` con lotes existentes SHALL
seguir permitido.

#### Scenario: Sin kardex ni Index
- **WHEN** se revisan rutas y UI de este corte
- **THEN** no hay kardex, CRUD de lotes ni columnas nuevas
  en el Index de productos

#### Scenario: Lote oculto fuera de Catalog
- **WHEN** un producto físico guarda
  `batch_management` falso
- **THEN** Catalog no crea pantallas de lote; el
  maestro de lote vive en Inventory
