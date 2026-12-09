# Spec Delta — company-tutelage

## ADDED Requirements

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
