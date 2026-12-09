# Spec Delta — company-tutelage

## ADDED Requirements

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
