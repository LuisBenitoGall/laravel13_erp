## Purpose

Tutela de Companies sin cuenta SaaS propia: ancla
`tutored_by_company_id` distinta de Delegación (`parent_id`), y alta
mínima tutelada desde el circuito comercial.

## Requirements

### Requirement: Ancla de tutela en Company
El sistema SHALL persistir `tutored_by_company_id` nullable en
`companies` (FK a Company tutora). SHALL NOT usar `parent_id` para
tutela. Una Company con cuenta SaaS activa de matriz SHALL NOT quedar
con tutor no null en el flujo de este capability.

#### Scenario: Alta tutelada desde Create comercial
- **WHEN** un actor crea una empresa nueva desde Create cliente o
  proveedor
- **THEN** la Company tiene `tutored_by_company_id` = company de
  sesión y no recibe `company_accounts` de tenant pleno

#### Scenario: Distinto de Delegación
- **WHEN** se inspecciona una Company tutelada
- **THEN** su tutela no se expresa con `parent_id` de grupo societario

### Requirement: Semántica tutelada
Una Company SHALL considerarse tutelada cuando tiene tutor y carece de
cuenta SaaS propia (matriz sin `company_accounts` Active), según design.

#### Scenario: Tutelada operable como contraparte
- **WHEN** existe una Company tutelada
- **THEN** puede ser `customer_id` o `provider_id` en un vínculo
  `customer_providers` de otro tenant

### Requirement: Contactos de Company tutelada sin acceso ERP
La company tutora SHALL poder crear o vincular Users a una Company
tutelada por ella (desde el circuito comercial) **sin** asignar roles ni
permisos Spatie de ERP y **sin** provisionar cuenta SaaS en la tutelada.
El detach del pivote SHALL NOT borrar el User.

#### Scenario: Vínculo sin rol
- **WHEN** la tutora da de alta o vincula un contacto a la tutelada
- **THEN** existe fila `user_companies` hacia la tutelada y el User no
  recibe rol Spatie por esa operación

#### Scenario: Detach conserva User
- **WHEN** la tutora desvincula el contacto
- **THEN** el User sigue existiendo sin ese pivote
