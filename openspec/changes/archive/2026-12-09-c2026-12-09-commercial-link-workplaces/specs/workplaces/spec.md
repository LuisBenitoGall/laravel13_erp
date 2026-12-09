# Spec Delta — workplaces

## ADDED Requirements

### Requirement: Sedes de Company tutelada o contraparte comercial
El sistema MAY persistir Workplaces con `company_id` igual a una Company
tutelada (u otra contraparte comercial). Esas sedes SHALL NOT confundirse
con sedes del grupo societario de la matriz: el CRUD de grupo sigue bajo
`/admin/companies/workplaces` de la sesión matriz. La gestión en nombre
de una tutelada SHALL ocurrir vía el tab comercial
(`commercial-link-workplaces`) por la tutora.

#### Scenario: company_id = tutelada
- **WHEN** la tutora crea una sede desde el tab CP de una contraparte
  tutelada
- **THEN** el Workplace queda con `company_id` = id de la tutelada

#### Scenario: Index sesión no lista tuteladas ajenas
- **WHEN** la tutora lista `/admin/companies/workplaces` en su sesión
- **THEN** no ve por defecto las sedes cuya `company_id` es la tutelada
  (siguen en el tab CP)

## MODIFIED Requirements

### Requirement: Workplace de la company en sesión
El sistema SHALL persistir centros de trabajo (`Workplace`) con
`BelongsToCompany`. El Index y CRUD bajo `/admin/companies/workplaces`
SHALL acotarse a la company de sesión. SHALL NOT nombrar esta entidad
`Worksite` ni `Workspace` en código. La lectura/mutación de workplaces
de otra company SHALL fallar (404/403) **salvo** el circuito declarado
en `commercial-link-workplaces` (ficha CP + authz tutora/propia).

#### Scenario: Scope sesión
- **WHEN** un actor con company de sesión lista o crea workplaces en el
  Index global
- **THEN** solo opera sobre workplaces de esa company

#### Scenario: Aislamiento cruzado
- **WHEN** un actor intenta ver o mutar un workplace de otra company
  fuera del circuito comercial autorizado
- **THEN** la operación falla (404/403); no filtra datos ajenos
