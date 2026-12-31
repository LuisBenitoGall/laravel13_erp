# Spec Delta

## MODIFIED Requirements

### Requirement: Fuera de alcance de este corte
Catalog SHALL NOT crear pantallas de lote.
El CRUD visible de `Lot` SHALL vivir en
Inventory (`inventory-lots`). Catalog SHALL
seguir persistiendo `batch_management`.
Siguen fuera kardex, reservas, nº de serie
e Index de flags en Catalog.

#### Scenario: Sin kardex ni Index
- **WHEN** se revisan rutas y UI de Catalog
- **THEN** no hay kardex ni columnas nuevas
  en el Index de productos

#### Scenario: Lote oculto fuera de Catalog
- **WHEN** un producto físico guarda
  `batch_management` falso
- **THEN** Catalog no crea pantallas de lote; el
  maestro de lote vive en Inventory

#### Scenario: Catalog sin CRUD de lotes
- **WHEN** se revisan rutas de Catalog
- **THEN** no hay alta ni listado de lotes

#### Scenario: Flag on no abre Catalog
- **WHEN** un producto guarda
  `batch_management` verdadero
- **THEN** Catalog no crea pantallas de lote
