# Spec Delta — company-tutelage

## ADDED Requirements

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
