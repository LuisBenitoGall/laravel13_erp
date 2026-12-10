# Design

## Context

See `proposal.md` — Why. Maestro `Tariff` listo; CP tiene
`pricing_mode` + `discount_rates` + `margin_rate`; UI pricing en
General aún no; `CommercialLinkGeneral` compartido cliente/proveedor.
Brief: N+default, tabla pivote, solo Edit cliente, sin % libres.

## Goals / Non-Goals

**Goals:** `customer_provider_tariffs`; UI cliente-only; drop
`discount_rates`; sync mínimo mode; resolve ficha desde tarifa
default; docs cascada futura.

**Non-Goals:** CC×provider×tariff; márgenes/`ProfitMargin`; override
pedido; rediseño amplio F4; productos excluidos; JSON en CP.

**Excepciones a standards:** ninguna.

**E2E (rol 40):** no aplica.

**Ficha módulo nueva:** no (amplía Admin/Catalog docs).

## Decisions

### D1 — Tabla y modelo

- Tabla `customer_provider_tariffs`, modelo
  `CustomerProviderTariff` (Admin, junto a CPP).
- Columnas: `id`, `customer_provider_id`, `tariff_id`, `is_default`
  bool default false, `created_by`/`updated_by`, timestamps,
  softDeletes.
- Unique `(customer_provider_id, tariff_id)` (filas vivas vía Action
  + soft delete patrón repo).
- ≤1 `is_default` true por CP: Action (marcar default desmarca
  otras; primera asignación ⇒ default).
- Sin `discount_rate`, sin `company_id` denormalizado (tenant vía
  CP.`provider_id`).

### D2 — Reglas de negocio del pool

- Tariff asignable: `company_id` = CP.`provider_id` = CurrentCompany,
  status Active, no soft-deleted.
- Primera fila del CP: `is_default=true` y si `pricing_mode` era
  `none` → `discount`.
- Set default: una sola true.
- Delete última fila: si mode era `discount` → `none`.
- Delete default cuando quedan otras: promover otra (p. ej. la más
  reciente) a default, o exigir default explícito antes — **promover
  automáticamente** la primera restante para no dejar pool sin
  default.
- Duplicado mismo `tariff_id`: reject.

### D3 — Quitar `discount_rates`

- Migración: drop column `discount_rates` (JSON/array) de
  `customer_providers`.
- `NormalizeCustomerPricing` / `UpdateCustomerProvider` /
  FormRequests / Resource: dejar de leer/escribir rates libres.
- Modo `margin` + `margin_rate` **se mantienen** (márgenes assignment
  = futuro).
- Tests F1 que usaban `discount_rates` → reescribir vía factory de
  `CustomerProviderTariff` + Tariff.

**Alternativa descartada:** dejar columna nullable “deprecated” —
contradice brief (eliminar valores libres).

### D4 — Ajuste mínimo del motor (A del brief)

- `ResolveEffectiveCustomerPricing`: en `discount`, cargar tarifa
  default del CP → `discount_rates` efectivos = `[tariff.discount_rate]`
  (string decimal4); sin default → rates null / is_pvp como none para
  esa rama.
- `ResolveStartingSalePrice`: sin cambio de firma; consume la ficha
  ya adaptada.
- **No** implementar pool CC ni override pedido.

**Alternativa B (descartada aquí):** change motor aparte dejando
resolve roto/ignorando discount — peor DX.

### D5 — UI y rutas

- Panel/tab **solo** en `Customers/Edit` (p. ej. tab «Tarifas» o
  sección dedicada **no** dentro de `CommercialLinkGeneral` sin gate).
- Preferencia: **tab «Tarifas»** en RecordEditLayout del cliente
  (evita filtrar el General compartido).
- Rutas nested R-URL-01, p. ej.:
  - `GET/POST …/customers/{cp}/tariffs`
  - `PATCH/DELETE …/customers/{cp}/tariffs/{assignment}`
  (nombres exactos a convención Admin commercial-link).
- Authz: `customers.view` lectura opciones/listado;
  `customers.update` mutaciones. Sin Functionality nueva.
- Select de tarifas: Active del tenant; mostrar name + %.

### D6 — Providers

- `Providers/Edit`: cero props/rutas/UI de este capability.
- Gate de rutas: CP con `provider_id` = sesión (misma que customers).

### D7 — Vinculaciones / docs

- V-07/V-08: no (sin Functionality nueva).
- V-20: sí (Auditable en assignment).
- R-TEN-05: sí (CP + tariff company).
- E2E N/A.
- Actualizar Admin.md / Catalog.md / roadmap pricing; glossary si
  hace falta término de asignación.
- Documentar cascada futura CC→CP→PVP sin implementarla.

### D8 — Sync modality vs pool

| Evento | Effect |
|--------|--------|
| Attach primera tarifa, mode `none` | mode → `discount` |
| Attach con mode `margin` | pool ok; resolve sigue en margin |
| Detach última, mode `discount` | mode → `none` |
| Mode → `margin` vía Update CP | pool intacto; resolve usa margin |

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Tests F1 rotos al drop column | Reescribir en el mismo change |
| Pool sin default | Promoción automática D2 |
| General compartido | Tab propio D5 |
| Datos `discount_rates` en BD local | Drop; entornos sin producción real |

## Migration Plan

1. Crear `customer_provider_tariffs` + model/Actions.
2. UI + rutas cliente.
3. Adaptar Normalize/Update/Resolve + drop `discount_rates`.
4. Docs + tests. Rollback = revert migraciones (orden inverso).

## Open Questions

Ninguna bloqueante.
