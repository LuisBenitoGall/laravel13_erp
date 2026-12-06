# Design

## Context

ProductPrice Capa 0 está archivado (coste ref. + PVP + histórico). No
existe aún `CustomerProvider` ni Worksite. See proposal.md — Why.
Glosario: Cliente/Proveedor = roles de `CustomerProvider`; Obra =
`Worksite` (Fase 2).

## Goals / Non-Goals

**Goals:**
- Anclar Fase 1 en un slice mínimo de `CustomerProvider` usable en UI.
- Persistir modalidad + valores con validación clara.
- Dejar contrato escrito del roadmap 1–5 e invariantes.

**Non-Goals:**
- Engorde completo CustomerProvider (riesgo, pagos, SII, obras…).
- Worksite, pactados, resolver de pedido, cambios a `product_prices`.

## Decisions

### D1 — Anclaje: slice mínimo `CustomerProvider` (Admin)

- Tabla `customer_providers`: `company_id` (tenant vendedor,
  `BelongsToCompany`), `customer_company_id` (FK `companies` — el
  tercero en rol cliente), unique `(company_id, customer_company_id)`.
- Campos pricing Fase 1: `pricing_mode`, `discount_rates` (JSON),
  `margin_rate` (decimal nullable).
- **No** esperar un change prerequisito aparte: sin esta fila no hay
  “ficha de cliente” donde colgar el radio.
- Alternativa descartada: columnas en `companies` del tenant (mezcla
  tenant consigo mismo; no modela N clientes).
- Alternativa descartada: solo prerequisito vacío (bloquea el roadmap).

### D2 — Enum `CustomerPricingMode`

- Valores: `none` | `discount` | `margin` (string + enum PHP).
- Default al crear fila: `none`.
- UI: radio exclusivo.

### D3 — Persistencia de descuentos = JSON ordenado

- Columna JSON `discount_rates`: array de números (p. ej. `[10, 5, 2]`).
- Semántica: lista ordenada; cascada entre sí = Fases 4–5.
- En modo `discount`: **mínimo 1** elemento; cada % en `[0, 100]`.
- En modos `none`/`margin`: persistir `[]` (limpiar al cambiar radio).
- Alternativa tabla hija: más normalizada; overkill en Fase 1 (Luis
  aceptó JSON).

### D4 — Margen único

- `margin_rate` decimal(8,4) nullable; obligatorio y en `[0, 100]` si
  modo `margin`; null + clear discounts si no.

### D5 — Cambio de modalidad en Fase 1

- Al guardar otro radio: limpiar campos del modo anterior (lista↔margen).
- Reset de Worksite = **Fase 2** (aún no hay CC).

### D6 — UI y permisos

- Functionality `customers` bajo módulo `empresas` (Admin; Partners
  absorbido). Permisos `customers.*`; seed manager CRUD / guest view.
- Rutas tipo `/companies/customers` ServerTable + Create/Edit.
- Create: elegir `customer_company_id` desde Companies Active del
  directorio/universo razonable (no la propia matriz de sesión como
  cliente de sí misma); Edit: radio + lista dinámica de % o input
  margen.
- Policy + R-TEN-05 por `company_id` del vínculo.

### D7 — Vinculaciones V-01..V-20

| V | ¿Sí? | Nota |
|---|---|---|
| V-07 | Sí | permisos `customers.*` |
| V-08 | Sí | menú Clientes |
| V-09 | No | reutiliza módulo `empresas` |
| V-10 | No | esta fase no resuelve precio de línea |
| V-11 | No | Worksite = Fase 2 |
| V-20 | Sí | Auditable en `CustomerProvider` |
| Resto | No | |

E2E §4: **N/A**.

### D8 — Docs / module-map

- Actualizar `Admin.md`, `Catalog.md` (backlog fases), `module-map.md`
  (CustomerProvider mínimo en Admin; Catalog sigue D hacia Admin).
- Tip glosario si hace falta (`pricing_mode` / rates).

### D9 — Roadmap e invariantes (solo documentar)

Ver Notes del brief / spec. No código de resolver.

## Risks / Trade-offs

- [CustomerProvider mínimo vs engorde futuro] → columnas pricing
  namespaced; resto null/ausente hasta changes de terceros.
- [Elegir cualquier Company como cliente] → validar ≠ company de
  sesión; directorio puede ser amplio — aceptable en Fase 1.
- [JSON poco queryable] → OK hasta reporting; Fase 2+ puede normalizar
  si hace falta.

## Migration Plan

Migración `customer_providers` + seed permisos/menú. Rollback = revert
migrate + quitar UI.

## Open Questions

Ninguna bloqueante (lista vacía en discount resuelta en D3: ≥1).
