# Proposal

## Why

La UI de asignación de tarifas no sigue el patrón de acciones del
ERP (textos en vez de iconos + confirm) y, en el circuito cliente,
mezcla tarifas del CC con el drill-down de Direcciones, lo que no
es descubrible ni intuitivo.

## What Changes

- Tab Tarifas Edit cliente: acciones de fila con `Star` /
  `Trash2` + `ConfirmDialog` (sin «Quitar» / «Marcar por defecto»
  como botones de texto).
- Circuito cliente — Centros de coste: quitar tarifas del
  drill-down Direcciones; nuevo `rowAction` que abre **modal** con
  Select de alta + tabla HTML sencilla (Por defecto / Marcar por
  defecto / desvincular+confirm).
- Sin cambios de BD, pivotes, resolve ni authz de negocio.
- Opcional en el mismo change: alinear iconos del tab Tarifas en
  Edit Worksite de sesión si aún diverge (sin ampliar negocio).

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `commercial-link-customer-tariffs`: patrón de acciones UI del
  pool en Edit cliente.
- `commercial-link-worksite-tariffs`: superficie UI en circuito
  cliente (modal desde lista CC; no drill-down Direcciones).

## Impact

- Front: `CustomerTariffsPanel`, `CommercialLinkWorksitesTab`,
  `CommercialLinkWorksitesPanel`, nuevo modal CC; i18n.
- Backend: reutilizar rutas/Actions existentes.
- E2E: N/A.
