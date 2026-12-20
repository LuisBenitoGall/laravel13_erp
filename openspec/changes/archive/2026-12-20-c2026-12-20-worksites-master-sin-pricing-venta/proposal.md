# Proposal

## Why

La ficha Edit de «Mis» centros de coste expone un tab Tarifas que
asigna las tarifas de venta de la sesión a CC propios. El vendedor
aplica tarifas o márgenes a clientes, sobre CC del cliente. Esa
puerta confunde el maestro del CC con el pricing comercial.

## What Changes

- **BREAKING** (HTTP): mutar o leer el pool CC×provider deja de
  autorizarse por ser dueño del CC (`worksites.update` sobre CC de
  la sesión). Solo circuito commercial-link (sesión = proveedor;
  CC de la contraparte).
- Edit maestro `/admin/companies/worksites/{id}/edit`: sin tab
  Tarifas ni Márgenes; sin props de pool (`assigned_tariffs`,
  `tariff_options`, `can.manage_tariffs`).
- Retirar `WorksiteTariffsPanel` si queda sin uso. Conservar
  diálogos/hooks del modal del Edit cliente.
- Rutas nested `admin.worksites.tariffs.*` y
  `admin.worksites.profit-margins.*` se mantienen (las usa el
  modal; `{id}` = CC del cliente).
- Cascada, pools, Acciones del tab CC del Edit cliente: sin cambio
  de comportamiento de resolve/UI cliente.
- Specs, Admin.md, tests: Edit maestro sin pool; mutación sobre CC
  propio denegada; commercial-link sobre CC de cliente sigue OK.

## Capabilities

### New Capabilities

- (ninguna)

### Modified Capabilities

- `worksites`: Edit maestro sin gestión de tarifas/márgenes de venta.
- `commercial-link-worksite-tariffs`: UI solo modal Edit cliente;
  authz sin puerta dueño del CC.
- `commercial-link-worksite-profit-margins`: misma authz commercial-link;
  reafirmar ausencia de pestaña en Edit maestro.

## Impact

- Admin: `Worksites/Edit`, `WorksiteController::edit`,
  `WorksiteTariffAuthorization`, posible borrado de
  `WorksiteTariffsPanel`.
- Tests Feature de pools CC (happy-path HTTP hoy usa CC del
  provider; pasar a CC de contraparte tutelada).
- Docs Admin.md / comentarios. Sin migración. E2E: N/A.
