# Spec Delta

## MODIFIED Requirements

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar reservas, lotes, vínculo
almacén↔producto en UI, código, teléfono, fax, observaciones
ni flags v1 (`sale_store`, `calculate_stock`,
`modify_cost_price`, clave de reruns). SHALL NOT migrar datos
v1. El CRUD de almacenes SHALL NOT ofrecer canvas ni
pantallas de kardex. El contrato persistible del mapa vive
en `inventory-store-map-contract`. Las zonas viven en
`inventory-store-zones`. Los huecos en UI viven en
`inventory-store-bins`. El generador vive en
`inventory-store-bin-generator`. Ampliar vive en
`inventory-store-bin-expand`. El kardex persistible vive en
`inventory-stock-kardex`. Create de almacén SHALL NOT
mostrar el mapa. Edit SHALL ofrecer el tab Zonas.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este corte
- **THEN** no hay kardex, canvas, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas ni huecos
