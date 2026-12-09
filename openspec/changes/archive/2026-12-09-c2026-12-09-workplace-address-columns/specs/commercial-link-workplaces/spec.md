# Spec Delta — commercial-link-workplaces

## ADDED Requirements

### Requirement: Tab sedes con columnas geo separadas
El ServerTable del tab Centros de trabajo en Edit Cliente/Proveedor
SHALL mostrar las mismas columnas geo que el Index de sesión:
Dirección, CP, Población, Provincia y País, cada una con filtro
like/string. SHALL mantener nombre, principal y estado.

#### Scenario: Mismo layout en ficha CP
- **WHEN** un actor abre el tab Centros de trabajo en Edit Cliente o
  Proveedor
- **THEN** ve el mismo desglose de columnas geo y filtros que el Index
  de workplaces de sesión
