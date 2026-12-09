# Spec Delta — providers

## ADDED Requirements

### Requirement: Códigos en Edit proveedor (tab General)
El Edit de proveedor (sesión = `customer_id` de la fila) SHALL permitir
gestionar **solo** el lado provider_* en el tab General según
`commercial-link-codes` (selector de patrón XOR legacy; código emitido
RO con reset). SHALL NOT tener tab «Códigos» ni exponer/editar el lado
customer_*. Authz: `providers.update`.

#### Scenario: Emisión lado propio
- **WHEN** el actor elige un patrón Active de proveedor y el lado
  provider está vacío
- **THEN** al guardar se asignan `provider_code` y
  `provider_numbering_pattern_id`

#### Scenario: Sin código de cliente en ficha proveedor
- **WHEN** el actor abre Edit proveedor
- **THEN** no se muestra ni se acepta mutación del lado customer_*
