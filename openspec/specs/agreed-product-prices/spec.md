## Purpose

Persistencia y lookup del precio pactado: importe fijo por producto ×
cliente comercial × obra opcional, sin motor de partida ni UI CRUD de
ficha en esta fase.

## Requirements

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

### Requirement: Lookup de pactado sin motor F4
El sistema SHALL exponer un helper de dominio que, dados
CustomerProvider, Product y Worksite opcional, devuelva el pactado
aplicable o null: primero coincidencia por obra; si no hay, fila con
`worksite_id` null; si no, null. SHALL NOT aplicar PVP ni tarifas F1/F2
en ese helper.

#### Scenario: Prioridad obra sobre cliente
- **WHEN** existen pactados a nivel cliente y a nivel obra para el mismo
  producto y se consulta con esa obra
- **THEN** el lookup devuelve el de la obra

#### Scenario: Fallback a nivel cliente
- **WHEN** no hay pactado de obra y sí hay con `worksite_id` null
- **THEN** el lookup devuelve el de nivel cliente

#### Scenario: Sin pactado
- **WHEN** no hay filas para ese CP+producto (ni obra ni null)
- **THEN** el lookup devuelve null

### Requirement: Moneda vigente del producto
Al interpretar un precio pactado, la moneda SHALL ser la del
`ProductPrice` vigente del producto. La fila pactada SHALL NOT tener
campo de moneda propio.

#### Scenario: Lectura de moneda
- **WHEN** un actor/test interpreta un pactado cuyo producto tiene PVP
  vigente con moneda
- **THEN** esa moneda es la asociada al importe pactado

### Requirement: Aislamiento tenant vía CustomerProvider
Las lecturas y mutaciones de `CustomerProductPrice` SHALL limitarse a
filas cuyo `customer_providers.provider_id` es la company de sesión
(CurrentCompany). Cross-tenant SHALL fallar o no devolver filas
(R-TEN-05).

#### Scenario: Otro provider no ve pactados
- **WHEN** un actor autenticado en company B consulta o muta un pactado
  cuyo CustomerProvider pertenece a company A
- **THEN** no obtiene la fila / la mutación no aplica al tenant A

### Requirement: Sin UI CRUD de ficha en esta fase
Este capability SHALL NOT exigir pantallas Inertia de alta/edición de
pactados en Edit Customer ni Edit Product.

#### Scenario: Alcance sin UI de ficha
- **WHEN** se revisa el alcance implementado del change
- **THEN** no hay CRUD Inertia de pactados en fichas cliente/producto

### Requirement: Auditable
`CustomerProductPrice` SHALL usar Auditable (V-20) en create/update.

#### Scenario: Log de creación
- **WHEN** se crea un pactado vía Action
- **THEN** queda rastro auditable de la creación
