# Spec Delta — commercial-link-worksite-tariffs

## ADDED Requirements

### Requirement: Tarifas CC fuera del drill-down Direcciones
En el tab Centros de coste del Edit cliente, el drill-down de
Direcciones SHALL NOT mostrar ni mezclar la gestión de tarifas del
pool CC×provider.

#### Scenario: Direcciones sin tarifas
- **WHEN** el actor abre Direcciones de un CC
- **THEN** solo ve el flujo de direcciones (sin panel de tarifas)

### Requirement: Modal de tarifas desde la lista de CC
En la lista de centros de coste del Edit cliente, el sistema SHALL
exponer un rowAction (icono) que abre un modal de tarifas de ese
Worksite para el provider de sesión. El modal SHALL permitir asignar
vía Select y listar asignaciones en tabla sencilla (no Tabulator):
nombre; indicador Por defecto en la default; botón Marcar por
defecto en las demás; desvincular con icono eliminar + ConfirmDialog
en todas.

#### Scenario: Acción Tarifas abre modal
- **WHEN** el actor usa la acción Tarifas en una fila de CC
- **THEN** se abre el modal de tarifas de ese worksite

#### Scenario: Listado en modal
- **WHEN** el modal está abierto con varias tarifas asignadas
- **THEN** se ve tabla con nombre, indicador en la default, Marcar
  por defecto en el resto, y desvincular+confirm en todas

#### Scenario: Asignar desde modal
- **WHEN** el actor elige una tarifa en el Select y asigna
- **THEN** queda en el pool de ese CC×provider de sesión y aparece
  en la tabla del modal

## MODIFIED Requirements

### Requirement: UI de gestión del pool CC×provider
El sistema SHALL exponer listado/alta/cambio de default/baja del pool
para el provider de sesión sobre un Worksite autorizado, bajo URIs
R-URL-01 anidadas al worksite. En Edit Worksite de sesión MAY usar
panel/tab dedicado. En el circuito cliente SHALL gestionarse vía
modal desde la lista de CC (no desde el drill-down de Direcciones).
Authz alineada a gestión del Worksite (`worksites.*` / reglas
commercial-link existentes).

#### Scenario: Edit Worksite sesión
- **WHEN** un actor con permiso gestiona un CC de su perímetro en
  Edit Worksite
- **THEN** puede asignar, marcar default y quitar tarifas de su
  pool (`provider_id` = sesión)

#### Scenario: Tenant
- **WHEN** se muta el pool
- **THEN** `provider_id` es la company de sesión y no se mutan pools
  de otro provider (R-TEN-05)

#### Scenario: Circuito cliente vía modal
- **WHEN** un actor con manage en Edit cliente abre Tarifas desde
  la fila de un CC
- **THEN** gestiona el pool en el modal (sin pasar por Direcciones)
