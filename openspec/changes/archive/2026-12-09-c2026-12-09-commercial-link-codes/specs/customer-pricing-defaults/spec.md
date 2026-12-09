# Spec Delta — customer-pricing-defaults

## ADDED Requirements

### Requirement: Códigos en Edit cliente (tab General)
El Edit de cliente (sesión = `provider_id` de la fila) SHALL permitir
gestionar **solo** el lado customer_* en el tab General según
`commercial-link-codes` (selector de patrón XOR legacy; código emitido
RO con reset). SHALL NOT tener tab «Códigos» ni exponer/editar el lado
provider_*. Authz: `customers.update`.

#### Scenario: Emisión lado propio
- **WHEN** el actor elige un patrón Active de cliente y el lado customer
  está vacío
- **THEN** al guardar se asignan `customer_code` y
  `customer_numbering_pattern_id`

#### Scenario: Sin código de proveedor en ficha cliente
- **WHEN** el actor abre Edit cliente
- **THEN** no se muestra ni se acepta mutación del lado provider_*
