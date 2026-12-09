# Spec Delta — workplaces

## ADDED Requirements

### Requirement: Index con columnas geo separadas
El Index ServerTable de workplaces de sesión SHALL mostrar columnas
Dirección, CP, Población, Provincia y País, cada una con filtro
like/string de cabecera. SHALL mantener nombre, principal y estado.
Label de código postal = CP (abreviado).

#### Scenario: Cinco columnas filtrables en Index sesión
- **WHEN** un actor abre `/admin/companies/workplaces`
- **THEN** ve Dirección, CP, Población, Provincia y País con filtro
  cada una

#### Scenario: Filtro por población
- **WHEN** filtra la columna población por un fragmento del nombre
- **THEN** el table JSON solo incluye workplaces cuya población
  coincide
