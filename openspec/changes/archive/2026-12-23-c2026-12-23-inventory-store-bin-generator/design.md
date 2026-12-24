# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-23-inventory-store-bin-generator.md`.
Huecos a mano archivados. Página nested; CTA superior solo
Añadir; `CreateStoreBin` por tramos; unique withTrashed.

E2E §4: **N/A** (generación nested; Feature HTTP basta).

Boost MCP no disponible: se reutilizan plantilla, Policy y
página de huecos ya presentes.

## Goals / Non-Goals

**Goals:**

- CTA Generar arriba + diálogo de rangos.
- Preview y persistencia en dos pasos.
- Aborto total si hay choque.
- Tope técnico 2000.

**Non-Goals:**

- Reabrir alta a mano, unique o Active/Inactive.
- Ampliar / saltar existentes.
- Canvas; stock; Functionality nueva.

## Decisions

### D1 — UI: diálogo en la página de huecos

- CTA `Generar` en `ViewActionBar`, junto a Añadir.
- Diálogo: un desde–hasta por segmento de la plantilla;
  zona fija; botón Previsualizar; luego Confirmar.
- Preview: recuento + hasta 8 códigos de muestra.
- Tras persistir: refrescar ServerTable (R-FE-10).
- i18n es/en/ca. Form kit + `form-layout-polish`.
- Alternativa wizard: descartada (plan: formulario).
- Alternativa CTA en fila de zona: descartada (Luis:
  página de huecos).

### D2 — Rutas y authz

Prefijo `/admin` + `stocks` + `module:stocks`.
`generate` y `generate/preview` **antes** de `{bin}`.

| Método | URI | Nombre |
|---|---|---|
| POST | `…/bins/generate/preview` | `stocks.stores.zones.bins.generate.preview` |
| POST | `…/bins/generate` | `stocks.stores.zones.bins.generate` |

- Policy: `StoreBin::create` sobre la zona (mismo
  `stores.update` del padre).
- Preview y persist revalidan rangos en servidor.
- Persist no confía en la lista de la preview: reexpande.

### D3 — Expansión de rangos

Formas admitidas (debate):

- Letra suelta `A–Z`: desde ≤ hasta, un carácter.
- Número: solo dígitos, mismo ancho, desde ≤ hasta;
  se conserva el ancho (`01` → `01`,`02`,…).
- Cualquier otra forma (`AA–AC`, `A1–A8`, `1–08`): rechazo.

Producto cartesiano en el orden de `template.segments`.
Componer con `StoreMapTemplate::composeBinCode`.

### D4 — Preview, choque y persistencia

- Action `GenerateStoreBins`: transacción; lock store;
  `sessionZone` + mapa on.
- Preview: expandir, contar, muestra, detectar choques
  withTrashed; no inserta. Si hay choque, preview lo
  informa y persist sigue abortando.
- Persist: reexpandir; si algún código existe, abortar
  todo; insertar todos Active, `company_id` del store,
  Auditable.
- Unique race: unique violation → mismo error de choque;
  rollback.
- No reutilizar N llamadas HTTP a `CreateStoreBin`.

### D5 — Tope 2000

- Brief: 10 propone tope; no había número de negocio.
- 2000 cubre un picking típico (p. ej. 3×8×4×2 = 192) y
  corta rangos accidentales (`A–Z` × `01–99` × …).
- Alternativa 500: descartada (un pasillo denso puede
  pasar de 500).
- Alternativa sin tope: descartada (riesgo de llenar el
  almacén).
- Luis puede cambiar el número en revisión.

### D6 — Alta a mano

- `POST …/bins` y `StoreBinDialog` no cambian de contrato.

## Risks / Trade-offs

- [Preview y persist divergen] → persist reexpande y
  recomprueba unique.
- [Choque con Inactive/trashed] → withTrashed, igual que
  el alta a mano.
- [2000 inserts] → un Action, un insert por hueco en la
  misma transacción; sin cola en este corte.

## Migration Plan

- Sin migración. Rollback = revertir código y rutas.
- Tests Feature; sin `migrate:fresh`.

## Open Questions

Ninguna. El tope 2000 queda en D5 para revisión de Luis.
