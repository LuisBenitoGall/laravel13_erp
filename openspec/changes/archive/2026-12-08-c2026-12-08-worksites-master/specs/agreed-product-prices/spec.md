# Spec Delta

## MODIFIED Requirements

### Requirement: Persistencia de precio pactado
El sistema SHALL persistir precios pactados en la entidad
`CustomerProductPrice` (tabla `customer_product_prices`) como filas de
alcance único: `customer_provider_id` + `product_id` + `worksite_id`
nullable + `price` (decimal venta). SHALL NOT almacenar `provider_id`
desnormalizado, ni moneda, ni `pricing_mode` / rates de ficha. Un
`worksite_id` no null SHALL referir a un Worksite Company-owned del
mismo tenant vendedor (`worksite.company_id` =
`customer_provider.provider_id`).

#### Scenario: Pactado a nivel cliente
- **WHEN** se crea un pactado con `worksite_id` null
- **THEN** la fila representa el precio fijo a nivel cliente comercial
  (válido también si el cliente no tiene obras)

#### Scenario: Pactado por obra
- **WHEN** se crea un pactado con `worksite_id` de una obra de la
  company `provider_id` del CustomerProvider
- **THEN** la fila aplica solo a esa obra

#### Scenario: Un row por alcance
- **WHEN** el mismo importe debe aplicar a dos obras
- **THEN** existen dos filas (una por `worksite_id`), no un pivote N:N

#### Scenario: Sin provider_id en la tabla
- **WHEN** se inspecciona el esquema de `customer_product_prices`
- **THEN** no existe columna `provider_id`

### Requirement: Integridad de obra y unicidad de alcance
Al crear o actualizar un pactado, el sistema SHALL rechazar un
`worksite_id` cuya `company_id` no coincida con el `provider_id` del
CustomerProvider. SHALL garantizar como máximo un pactado activo por
`(customer_provider_id, product_id, worksite_id)` incluyendo el caso
`worksite_id` null (validación de Action; índice DB según design).

#### Scenario: Obra de otro cliente
- **WHEN** se intenta guardar un pactado cuya obra pertenece a otra
  company distinta del `provider_id` del CustomerProvider
- **THEN** la operación falla de validación

#### Scenario: Duplicado nivel cliente
- **WHEN** ya existe un pactado activo con el mismo CP + producto y
  `worksite_id` null y se intenta crear otro igual
- **THEN** la operación falla
