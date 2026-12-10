## Purpose

Asignación de N tarifas de venta del maestro Catalog a un vínculo
CustomerProvider (vendedor = sesión), con una por defecto, gestionable
solo desde Edit cliente comercial.

## Requirements

### Requirement: Tabla customer_provider_tariffs
El sistema SHALL persistir asignaciones en `customer_provider_tariffs`
con `customer_provider_id`, `tariff_id`, `is_default`, Auditable
(`created_by`/`updated_by`), timestamps y soft delete. SHALL NOT
copiar `discount_rate` al pivote. Unique `(customer_provider_id,
tariff_id)` entre no eliminados. Como máximo una fila `is_default`
true por CP entre no eliminados.

#### Scenario: Alta con default
- **WHEN** un actor autorizado asigna una tarifa a un CP sin pool
- **THEN** existe la fila y queda `is_default` true

#### Scenario: Segunda tarifa
- **WHEN** asigna otra tarifa distinta al mismo CP
- **THEN** existen dos filas y sigue habiendo exactamente un default

#### Scenario: Duplicado rechazado
- **WHEN** se intenta asignar de nuevo la misma tarifa al mismo CP
- **THEN** la operación se rechaza

### Requirement: Tarifas del tenant vendedor y Active
Las tarifas asignables SHALL pertenecer a la company del
`provider_id` del CP (sesión) y SHALL estar Active. SHALL rechazar
tarifas de otra company o Inactive.

#### Scenario: Tarifa de otra company
- **WHEN** se intenta asignar un `tariff_id` cuyo `company_id` no es
  el `provider_id` del CP
- **THEN** la operación se rechaza

### Requirement: Acciones de fila del pool con iconos
En el tab Tarifas del Edit cliente, las acciones de fila del pool
SHALL usar iconos (`Star` para default, `Trash2` para desvincular)
sin labels de botón tipo «Quitar» o «Marcar por defecto».
Desvincular SHALL exigir ConfirmDialog. El alta (Select + submit)
MAY conservar texto de botón.

#### Scenario: Desvincular con confirm
- **WHEN** el actor pulsa el icono eliminar de una tarifa asignada
- **THEN** ve ConfirmDialog y solo tras confirmar se desvincula

#### Scenario: Marcar default con Star
- **WHEN** el actor pulsa Star en una tarifa no default
- **THEN** esa pasa a ser la default sin botón de texto

### Requirement: Gestión UI y rutas solo Edit cliente
El sistema SHALL exponer listado/alta/cambio de default/baja del pool
en Edit cliente bajo `/admin/companies/customers/{customerProvider}/…`
con authz `customers.*`. SHALL NOT montar UI ni aceptar mutaciones de
este pool en Edit proveedor. Las acciones de fila del pool SHALL
seguir el patrón de iconos + confirm del requisito de acciones de
fila.

#### Scenario: Edit cliente gestiona pool
- **WHEN** un actor con `customers.update` abre Edit cliente
- **THEN** puede asignar, marcar default (Star) y desvincular
  tarifas del CP (Trash2 + ConfirmDialog)

#### Scenario: Edit proveedor sin pool
- **WHEN** un actor abre Edit proveedor
- **THEN** no ve UI de tarifas de este capability

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** solo aplica a CPs con `provider_id` = company de sesión
  (R-TEN-05)

### Requirement: Sin discount_rate en el pivote
El porcentaje de descuento de una asignación SHALL obtenerse siempre
de `tariffs.discount_rate`, nunca de columnas en
`customer_provider_tariffs`.

#### Scenario: Lectura del %
- **WHEN** se muestra o resuelve una tarifa asignada
- **THEN** el % proviene del maestro Tariff
