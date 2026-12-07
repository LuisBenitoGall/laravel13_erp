# Design

## Context

F1–F3 archivadas. Helpers vivos:
`ResolveEffectiveCustomerPricing`, `LookupCustomerProductPrice`,
`Product::currentPrice()`. Brief:
`docs/prompts/c2026-12-07-pricing-resolve-engine.md`.

## Goals / Non-Goals

**Goals:**
- Servicio que **calcula** precio de partida (opción B).
- Matriz de tests F1–F4; docs roadmap.

**Non-Goals:**
- UI, pedidos, descuentos de documento, snapshot (F5).
- CRUD pactados; mutar ProductPrice.
- Mostrar desglose al cliente final.

## Decisions

### D1 — Nombre y ubicación

- Clase: `ResolveStartingSalePrice`
- Namespace: `App\Domains\Admin\Support`
- Orquesta lookup F3 + ficha F2 + PVP Catalog (lectura).

### D2 — Algoritmo

Entrada: `Product`, `CustomerProvider`, `?Worksite`.

1. Cargar PVP = `product->currentPrice` (`base_sale_price`,
   `currency_id`). Si no hay → resultado con
   `resolved_price = null`, `warning = missing_pvp` (no excepción).
2. Si hay PVP: `LookupCustomerProductPrice`. Si hay fila →
   `resolved_price = pactado.price`, origen `agreed_*`
   (worksite|customer). **No** aplicar ficha.
3. Si no hay pactado: `ResolveEffectiveCustomerPricing`:
   - `none` / is_pvp → `resolved_price = PVP`
   - `discount` → cascada sobre PVP (D3)
   - `margin` → PVP × (1 + margen/100) (D3)

Redondeo importe venta: **3 decimales** (R-BD-02), bcmath/string
decimal — no float.

### D3 — Aritmética

**Cascada descuentos** (lista ordenada):

```
p₀ = PVP
pᵢ = pᵢ₋₁ × (1 − rateᵢ/100)   para cada rate de la lista
resolved = round3(pₙ)
```

**Margen sobre PVP** (brief: calcular sobre el PVP):

```
resolved = round3(PVP × (1 + margin_rate/100))
```

(Markup sobre venta base; no es margen sobre coste. Si F5/negocio
exigiera otra base, change futuro.)

### D4 — Forma del resultado (DTO array tipado)

```
resolved_price: string|null     # decimal3 o null
currency_id: int|null           # del ProductPrice vigente si existe
origin: enum/string
  agreed_worksite | agreed_customer | sheet_discount |
  sheet_margin | pvp | missing_pvp
warning: null | 'missing_pvp'
breakdown: array (solo contrato proveedor)
  base_sale_price?, discount_rates?, margin_rate?,
  agreed_price?, sheet_source? (customer|worksite|pvp)
```

Documentar en Catalog/Admin: **breakdown = proveedor**; UI/portal
cliente (futuro) consume solo `resolved_price` (+ moneda).

### D5 — Aviso sin PVP

No lanzar excepción por defecto: resultado estructurado con
`warning = missing_pvp` y `resolved_price = null`, clave i18n
`producto_sin_precio` (o equivalente) documentada para quien
muestre el aviso. Callers F5 podrán decidir fail-hard después.

### D6 — Vinculaciones / HTTP

| V | ¿Sí? | Nota |
|---|---|---|
| V-07 / V-08 | No | sin HTTP |
| V-20 | N/A | sin entidad nueva |
| E2E §4 | N/A | |

Tenant: el caller pasa `CustomerProvider` ya del tenant; el servicio
no bypasea scopes de lookup.

### D7 — Docs

`Catalog.md` / `Admin.md` roadmap F4 hecha; tip glosario si hace
falta “precio de partida” / servicio.

## Risks / Trade-offs

- [Margen sobre PVP vs coste] → brief dice sobre PVP; documentado en
  D3; revisar en F5 si el documento usa otra base.
- [Cascada vs suma] → roadmap = cascada; tests con 2–3 %.
- [Desglose filtrado] → F4 no tiene UI; el contrato del DTO basta
  para que F5/UI no filtren mal.

## Migration Plan

Ninguna migración. Solo clase + tests + docs + i18n de aviso.

## Open Questions

Ninguna bloqueante.
