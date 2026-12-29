# Spec Delta

## MODIFIED Requirements

### Requirement: Edit de almacén con tab Zonas
El Edit de un almacén SHALL usar tabs. SHALL existir el tab General
con la ficha vigente, el tab Zonas para el mapa de ese almacén y el
tab Existencias según `inventory-stock-inventory`. SHALL NOT haber
Index de zonas de toda la company. Las URIs SHALL cumplir R-URL-01.
El listado de zonas SHALL limitarse a ese almacén.

#### Scenario: Edit muestra tabs
- **WHEN** un actor con permiso de edición abre un almacén
- **THEN** ve los tabs General, Zonas y Existencias de ese
  almacén

#### Scenario: Zonas de otro almacén
- **WHEN** se listan o mutan zonas desde el Edit de un almacén
- **THEN** solo aplican zonas de ese almacén y de la company de
  sesión (R-TEN-05)
