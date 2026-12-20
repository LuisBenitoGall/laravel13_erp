# Spec Delta — commercial-link-worksite-tariffs

## ADDED Requirements

### Requirement: Mutación del pool CC solo vía vínculo cliente
Asignar, marcar default, quitar o listar (JSON) tarifas de un
worksite×provider SHALL autorizarse por el circuito commercial-link
(sesión = proveedor; CC de la contraparte; manage de worksites del
vínculo). SHALL NOT autorizarse solo por ser dueño del CC de la
sesión.

#### Scenario: CC propio no muta pool de venta
- **WHEN** un actor con `worksites.update` intenta mutar o listar el
  pool de tarifas sobre un CC de su propia company
- **THEN** la operación se rechaza

#### Scenario: Cliente sigue gestionando CC de contraparte
- **WHEN** el proveedor con manage commercial-link abre Acciones de
  un CC en Edit cliente (modo tarifa)
- **THEN** puede gestionar el pool de ese CC×provider en el modal

## MODIFIED Requirements

### Requirement: UI de gestión del pool CC×provider
El sistema SHALL exponer listado/alta/cambio de default/baja del pool
para el provider de sesión sobre un Worksite autorizado, bajo URIs
R-URL-01 anidadas al worksite. En el circuito cliente SHALL
gestionarse vía modal desde la lista de CC **cuando el modo del CP
es `discount`** (no desde el drill-down de Direcciones). El Edit
maestro Worksite de sesión SHALL NOT ofrecer panel ni tab de ese
pool. Authz = commercial-link manage (no dueño del CC de sesión).

#### Scenario: Edit Worksite sesión
- **WHEN** un actor con permiso gestiona un CC de su perímetro en
  Edit Worksite
- **THEN** no asigna, no marca default y no quita tarifas de venta
  desde esa ficha

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** `provider_id` es la company de sesión y no se mutan pools
  de otro provider (R-TEN-05)

#### Scenario: Circuito cliente vía modal
- **WHEN** un actor con manage en Edit cliente en modo `discount`
  abre Tarifas desde la fila de un CC
- **THEN** gestiona el pool en el modal (sin pasar por Direcciones)
