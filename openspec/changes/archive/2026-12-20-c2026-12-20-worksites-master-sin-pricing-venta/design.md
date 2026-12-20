# Design

## Context

See `proposal.md` — Why. Hoy `Worksites/Edit` tiene tab Tarifas y
`WorksiteController::edit` carga el pool. `WorksiteTariffAuthorization`
acepta `update` del Worksite **o** commercial-link manage. Los tests
HTTP felices mutan CC con `company_id` = provider. Márgenes ya no
tienen pestaña en el maestro; sí reutilizan la misma authz.

## Goals / Non-Goals

**Goals:** quitar UI/props/panel del maestro; authz solo
commercial-link; tests HTTP sobre CC de contraparte; docs/specs.

**Non-Goals:** vista lectura «qué me aplican proveedores» en Mis CC;
F3 pactado; F5; exclusiones; cambiar modal/gating del Edit cliente;
borrar pools/resolve; ampliar manage a clientes con cuenta propia
(sigue `allowsManageWorksites`: tutora o sesión = contraparte).

**Excepciones:** ninguna. **E2E:** N/A (`e2e.md` §4 no cubre este
maestro). **Ficha módulo nueva:** no; actualizar `Admin.md`.

## Decisions

### D1 — UI maestro

- `Worksites/Edit`: tabs General + Direcciones. Sin Tarifas/Márgenes.
- `WorksiteController::edit`: no llamar `WorksiteTariffPoolPayload`;
  `can` solo `delete`.
- Borrar `WorksiteTariffsPanel.tsx` si ningún import queda.
- Conservar Dialogs + hooks + `WorksiteTariffPoolPayload` (modal
  cliente y GET JSON nested).

**Descartado:** dejar el tab en solo lectura (sigue mezclando maestro
y venta; la vista de lo que me aplican proveedores es NonGoal).

### D2 — Authz

En `WorksiteTariffAuthorization::allowsManage`: eliminar el atajo
`$user->can('update', $worksite)`. Queda: CP
`provider_id` = sesión y `customer_id` = `worksite.company_id`, y
`CommercialLinkCounterpart::allowsManageWorksites`.

Aplica a index/store/update/destroy de **tarifas y márgenes** (el
controller de márgenes reutiliza la misma clase).

Actions de pool: sin cambio de firma; el corte es HTTP. Resolve y
seed de tests vía Action siguen pudiendo persistir filas.

SA: `Gate::before` ya no abre el pool por Policy del CC propio; hace
falta el vínculo commercial-link (perímetro intacto).

**Descartado:** mantener dueño solo para GET (dejaría rastro API).

### D3 — Tests HTTP

Los casos que hoy `POST/PUT/DELETE/GET` sobre
`makeWorksiteForProvider` / `makeWorksiteForMarginProvider` (CC de
la sesión) SHALL usar CC de **tutelada** + CP, como el caso «tutor
muta pool…». Añadir 403 explícito: dueño con `worksites.update`
sobre CC propio.

Tests de Action / cascada / pools duales (sin HTTP) pueden seguir
creando Worksites de cualquier `company_id`.

Rutas `admin.worksites.tariffs.*` y `profit-margins.*` siguen
existiendo.

### D4 — Docs / specs / V-*

- Specs: `worksites`, `commercial-link-worksite-tariffs`,
  `commercial-link-worksite-profit-margins`.
- Admin.md: Edit maestro sin tab Tarifas; authz pool = commercial-link.
- V-07/V-08: sin Functionality nueva. V-20: N/A (sin entidad nueva).
- R-URL-01: URIs nested se mantienen bajo `/admin`.
- Glossary / module-map: sin entidad nueva.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Suite HTTP rota al cerrar dueño | D3: retarget a CC tutelada |
| Cliente con cuenta propia | Fuera: no ampliar authz en este change |
| Confundir rutas nested con ficha maestro | Docs: rutas sirven al modal cliente |

## Migration Plan

1. Authz + Edit maestro + borrar panel si huérfano.
2. Retarget tests HTTP + 403 CC propio + assert Edit sin props.
3. Specs ya en el change; Admin.md. Rollback = revert código.

## Open Questions

Ninguna.
