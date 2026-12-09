# Spec Delta — commercial-link-codes

## Purpose

Códigos bilaterales de cliente/proveedor en la relación
`customer_providers`, con legado XOR, emisión por patrón y edición
**solo del lado propio del circuito** (sin mezclar ficha cliente/proveedor).

## ADDED Requirements

### Requirement: Códigos bilaterales en customer_providers
El sistema SHALL persistir en `customer_providers` `customer_code`,
`provider_code`, `customer_numbering_pattern_id`,
`provider_numbering_pattern_id`, `legacy_customer_code` y
`legacy_provider_code`. SHALL NOT almacenar esos códigos en `companies`.
Por cada lado (cliente/proveedor) SHALL aplicarse XOR entre código nuevo
y legacy. La resolución efectiva SHALL ser código nuevo, si no legacy, si
no el `customer_id` o `provider_id` del polo (Company).

#### Scenario: Código vive en la relación
- **WHEN** ACME identifica a PROVEX como proveedor
- **THEN** el código de proveedor se guarda en la fila CP, no en la
  Company PROVEX

#### Scenario: XOR nuevo y legacy
- **WHEN** un lado ya tiene código nuevo
- **THEN** no puede persistirse a la vez el legacy de ese mismo lado (y
  a la inversa)

#### Scenario: Resolución de visualización
- **WHEN** se muestra o busca el código efectivo de un polo
- **THEN** se usa nuevo, si falta legacy, si falta el id de Company del
  polo

### Requirement: Emisión por NumberingPattern en Edit (tab General)
El código nuevo del lado propio SHALL emitirse en el tab **General** del
Edit del circuito vía `NumberingService` y un `NumberingPattern` Active
del `doc_type` customer o provider de la CurrentCompany. Create del
vínculo SHALL NOT exigir ni asignar esos códigos. SHALL NOT existir un
tab propio «Códigos». El código emitido (con FK de patrón) SHALL
mostrarse RO con acción explícita de reset (`clear_own_code`) que
limpia código + FK; no se regenera ni cambia de patrón sin reset previo.
SHALL NOT existir código manual suelto (`*_code` sin patrón): solo
emisión por patrón o legacy.

#### Scenario: Asignación en Edit General
- **WHEN** en General del circuito correspondiente se elige un patrón
  Active y aún no hay código emitido ni legacy en ese lado
- **THEN** al guardar se persisten el código formateado y la FK al
  patrón

#### Scenario: Reset tras emisión
- **WHEN** el lado ya tiene código con FK de patrón y el actor confirma
  eliminar/reset
- **THEN** se anulan código y FK y vuelve a mostrarse el selector de
  patrón (si no hay legacy)

### Requirement: Solo el lado propio del circuito
En Mis clientes la sesión (`provider_id`) edita **únicamente** el lado
customer_* (patrón XOR legacy). En Mis proveedores (`customer_id`) edita
**únicamente** el lado provider_*. SHALL NOT mutar ni mostrar en el
formulario de edición la mitad ajena: el código de cliente se gestiona
en la ficha de cliente y el de proveedor en la de proveedor, aunque la
relación sea ambivalente. La API del circuito SHALL rechazar campos del
lado ajeno.

#### Scenario: Proveedor no edita código de cliente
- **WHEN** el actor está en Edit proveedor
- **THEN** no ve ni puede enviar `customer_code` /
  `legacy_customer_code` / `customer_numbering_pattern_id`

#### Scenario: Cliente no edita código de proveedor
- **WHEN** el actor está en Edit cliente
- **THEN** no ve ni puede enviar `provider_code` /
  `legacy_provider_code` / `provider_numbering_pattern_id`

### Requirement: Unicidad por tenant emisor
Los códigos `provider_code` y `legacy_provider_code` no nulos SHALL ser
únicos entre filas con el mismo `customer_id`. Los `customer_code` y
`legacy_customer_code` no nulos SHALL ser únicos entre filas con el
mismo `provider_id`.

#### Scenario: Rechazo duplicado
- **WHEN** se intenta guardar un código ya usado en otra fila del mismo
  polo emisor
- **THEN** la validación rechaza el guardado
