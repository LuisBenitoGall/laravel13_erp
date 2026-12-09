# Spec Delta

## ADDED Requirements

### Requirement: Create cliente en dos columnas sin pricing UI
El Create de cliente SHALL ofrecer dos columnas con separador
vertical: selección de Company existente e alta mínima (razón social,
nombre comercial, NIF), mutuamente excluyentes (XOR). SHALL NOT
mostrar modalidad de precio ni rates en Create. El alta de fila SHALL
persistir `pricing_mode` default `none` y `b2b=true`/`b2c=false`.

#### Scenario: Vincular existente
- **WHEN** un actor elige una Company del selector y guarda
- **THEN** se crea el vínculo cliente y se redirige al Edit

#### Scenario: Alta nueva
- **WHEN** un actor rellena el alta mínima y guarda
- **THEN** se crea Company tutelada, vínculo cliente, y redirect Edit

#### Scenario: XOR
- **WHEN** hay Company seleccionada
- **THEN** el formulario de alta está bloqueado
- **WHEN** el actor edita el alta
- **THEN** el selector no es usable en paralelo

#### Scenario: Create sin modalidad
- **WHEN** un actor abre Create cliente
- **THEN** no ve radios de modalidad de precio

### Requirement: Checkbox también como proveedor
En Create cliente, un checkbox desmarcado por defecto SHALL, si se
marca, crear además la fila CP inversa (sesión como customer).

#### Scenario: Solo cliente
- **WHEN** checkbox desmarcado
- **THEN** solo existe provider=sesión, customer=contraparte

#### Scenario: Dual
- **WHEN** checkbox marcado
- **THEN** existen ambas filas de sentido

### Requirement: Edit cliente con tab General
El Edit de cliente SHALL usar layout con tabs y, en este change, solo
el tab General (sin exigir UI de pricing en ese tab).

#### Scenario: Post-create
- **WHEN** Create cliente termina OK
- **THEN** el actor ve Edit con tab General

### Requirement: Flags b2b y b2c en el vínculo
Cada fila `customer_providers` SHALL persistir booleanos `b2b` y
`b2c` referidos al cliente de la fila. En altas de este circuito
empresa–empresa SHALL quedar `b2b=true` y `b2c=false`.

#### Scenario: Defaults circuito B2B
- **WHEN** se crea un vínculo desde Create cliente o proveedor
- **THEN** la fila tiene b2b true y b2c false

## MODIFIED Requirements

### Requirement: Vínculo comercial cliente del tenant
El sistema SHALL persistir un vínculo `CustomerProvider` por tenant
vendedor (`provider_id`) hacia una Company en rol cliente
(`customer_id`), con como máximo una fila por par
`(provider_id, customer_id)` entre no eliminados. El aislamiento del
listado **Clientes** SHALL filtrar por `provider_id` (ancla
BelongsToCompany con columna `provider_id`). El listado **Proveedores**
SHALL filtrar por `customer_id` = sesión (fuera del scope de “mis
ventas”).

#### Scenario: Alta vínculo
- **WHEN** un actor autorizado crea un cliente comercial eligiendo una
  Company distinta de la de sesión
- **THEN** existe una fila con `provider_id` = company de sesión y ese
  `customer_id`

#### Scenario: Duplicado rechazado
- **WHEN** se intenta crear el mismo par provider–customer otra vez
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o edita clientes comerciales
- **THEN** solo se ven filas del `provider_id` de sesión

#### Scenario: Tenant proveedores
- **WHEN** se lista proveedores comerciales
- **THEN** solo se ven filas del `customer_id` de sesión
