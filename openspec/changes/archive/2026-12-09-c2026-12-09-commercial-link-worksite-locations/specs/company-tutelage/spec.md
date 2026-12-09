# Spec Delta — company-tutelage

## ADDED Requirements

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
