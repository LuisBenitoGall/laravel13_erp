# Design

## Context

Fase 1: `CustomerProvider` con `provider_id`/`customer_id` +
`pricing_mode` / `discount_rates` / `margin_rate`. No existe `Worksite`
en código (≠ `Workplace`). See proposal.md — Why. Brief:
`docs/prompts/c2026-12-07-pricing-worksite-defaults.md`.

## Goals / Non-Goals

**Goals:**
- Slice mínimo Worksite + pricing unset/override.
- Reset al cambiar modalidad del cliente.
- Tests acumulativos F1+F2.

**Non-Goals:**
- Engorde obra (dirección, contactos, comercial, portal).
- Pactado / motor pedido / snapshot.
- Radio de modalidad independiente en el CC (el modo lo impone el
  cliente).

## Decisions

### D1 — Entidad `Worksite` (slice mínimo)

Tabla `worksites`:
- `customer_provider_id` (FK, required)
- `provider_id` (FK companies; denormalizado = CP.provider_id) para
  `BelongsToCompany` con `companyIdColumn(): provider_id`
- `name` (string; identidad mínima UI)
- `status` Active/Inactive (enum alineado a maestros Admin)
- `discount_rates` JSON nullable (array; vacío/null = unset discount)
- `margin_rate` decimal nullable (null = unset margin)
- softDeletes + Auditable

Sin columna `pricing_mode` en Worksite.

### D2 — Semántica unset vs override

Modo efectivo siempre = `CustomerProvider.pricing_mode`.

| Situación | Efecto (Fase 2 / futuro resolver) |
|---|---|
| Cliente `none` | PVP; rates del CC ignorados / UI no edita tarifas |
| Cliente `discount` + CC `discount_rates` vacío/null | Hereda lista del cliente |
| Cliente `discount` + CC lista ≥1 % | Sustituye lista del cliente |
| Cliente `margin` + CC `margin_rate` null | Hereda margen del cliente |
| Cliente `margin` + CC `margin_rate` set | Sustituye margen del cliente |

Validación al guardar override: mismos rangos `[0,100]` que Fase 1;
lista discount del CC si se envía no vacía debe tener ≥1 elemento
válido. Guardar “limpiar override” → unset.

Helper de dominio (p. ej. `ResolveEffectiveCustomerPricing`) para tests
Fase 2: entrada CP + Worksite? → modo + rates efectivos. **No** engancha
pedido aún.

### D3 — Reset al cambiar modalidad del cliente

En `UpdateCustomerProvider`, si `pricing_mode` cambia: poner
`discount_rates = null` (o `[]`) y `margin_rate = null` en todos los
Worksites del CP (misma transacción). Pedidos: N/A (no existen); spec
deja el invariante escrito.

### D4 — UI nested bajo cliente

Rutas bajo `/companies/customers/{customerProvider}/worksites`
(Index/Create/Edit) + sección/CTA en Edit del cliente. Sin menú lateral
nuevo de Obras (evita V-08 de módulo aparte); permisos: reutilizar
`customers.*` **o** Functionality `worksites` bajo `companies` — **elegir
`customers.update/create/view`** para el slice (menos superficie); si se
necesita permiso fino, Functionality `worksites` (V-07/V-08).

Decisión: **Functionality `worksites`** + menú opcional omitido (acceso
solo desde ficha cliente) → V-07 sí, V-08 no (sin entrada menú raíz).

### D5 — Vinculaciones

| V | ¿Sí? | Nota |
|---|---|---|
| V-07 | Sí | `worksites.*` |
| V-08 | No | sin ítem menú raíz; nested en Customers |
| V-11 | Sí | esta entidad ES Worksite |
| V-20 | Sí | Auditable |
| Resto | No | |

E2E §4: N/A.

### D6 — Docs / map

Actualizar `Admin.md`, `Catalog.md` roadmap (Fase 2 hecha),
`module-map.md`, tip glosario si hace falta.

## Risks / Trade-offs

- [Worksite mínimo vs obra completa] → naming correcto desde el día 1;
  engorde posterior.
- [Denormalizar provider_id] → consistencia al crear (copiar del CP);
  test que no se pueda cruzar de tenant.
- [Helper vs solo persistencia] → helper barato evita ambigüedad en
  tests acumulativos sin abrir Fase 4.

## Migration Plan

Migración `worksites` + seed permisos. Rollback drop table / revert.

## Open Questions

Ninguna bloqueante (UI nested y unset cerrados en design).
