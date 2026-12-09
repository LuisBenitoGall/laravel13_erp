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

### Requirement: Tutora gestiona sedes de la tutelada
La company tutora SHALL poder crear, editar, activar/desactivar y
eliminar Workplaces con `company_id` = Company tutelada desde la ficha
comercial del vínculo (Cliente o Proveedor), con los permisos
`workplaces` correspondientes. SHALL NOT exigir que esas sedes vivan en
la matriz tutora.

#### Scenario: Alta sede tutelada
- **WHEN** la tutora crea un centro de trabajo desde el tab CP de la
  tutelada
- **THEN** existe un Workplace con `company_id` = tutelada

### Requirement: Tutela y centros de coste de la tutelada
Sobre Worksites con `company_id` = Company tutelada, desde la ficha
comercial del vínculo: cualquier actor autorizado del circuito MAY
crear (siempre Active); la company tutora SHALL poder editar,
activar/desactivar y eliminar con los permisos `worksites` de la
acción. SHALL NOT exigir que esos CC vivan en la matriz tutora.

#### Scenario: Tercero da de alta CC tutelada
- **WHEN** un actor no tutora con permisos crea un centro de coste
  desde el tab CP de la tutelada
- **THEN** existe un Worksite Active con `company_id` = tutelada

#### Scenario: Solo tutora ciclo de vida
- **WHEN** un actor no tutora intenta editar o eliminar un CC de la
  tutelada
- **THEN** la operación falla (403)

### Requirement: Tutela y direcciones de CC de la tutelada
Sobre `WorksiteLocation` de Worksites con `company_id` = Company
tutelada, desde la ficha comercial: cualquier actor autorizado del
circuito MAY crear; la tutora SHALL poder editar, activar/desactivar
y eliminar con los permisos `worksites` de la acción.

#### Scenario: Tercero da de alta location tutelada
- **WHEN** un actor no tutora con permisos crea una dirección desde
  el drill-down de un CC de la tutelada
- **THEN** existe la location con `company_id` = tutelada

#### Scenario: Solo tutora ciclo de vida location
- **WHEN** un actor no tutora intenta editar o eliminar esa location
- **THEN** la operación falla (403)

### Requirement: Tutora gestiona contactos de usuarios de la tutelada
La company tutora SHALL poder crear, editar (teléfonos), eliminar y
marcar primario de emails adicionales y teléfonos de Users vinculados
a la Company tutelada desde el modal edit del tab Usuarios del vínculo
comercial, con el perímetro de gestión del tab.

#### Scenario: Tutora añade email al contacto
- **WHEN** la tutora añade un email adicional desde el edit comercial
- **THEN** existe el `UserEmail` del User de la tutelada

#### Scenario: No tutora 403
- **WHEN** un actor sin ser tutora de la contraparte intenta mutar
  emails/phones del contacto vía nested CP
- **THEN** la operación falla (403)
