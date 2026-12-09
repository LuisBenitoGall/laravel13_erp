# Spec Delta — commercial-link-worksites

## ADDED Requirements

### Requirement: Drill-down a direcciones del CC
El tab Centros de coste SHALL permitir pasar de la lista de Worksites
al listado de direcciones de un CC seleccionado (y volver), según
`commercial-link-worksite-locations`. El modal create/edit del CC
SHALL NOT absorber el CRUD de locations.

#### Scenario: Row action direcciones
- **WHEN** el actor elige ver direcciones de un CC en el tab
- **THEN** el panel muestra el drill-down de locations de ese CC

#### Scenario: Modal CC sin locations
- **WHEN** se abre el modal create/edit del CC
- **THEN** no incluye panel ni tabs de direcciones
