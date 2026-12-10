# Spec Delta — commercial-link-customer-tariffs

## ADDED Requirements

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

## MODIFIED Requirements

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
