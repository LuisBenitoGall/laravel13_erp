# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-22-inventory-store-map-contract.md`.
Plan: `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
Ficha: `docs/modules/Inventory.md`. Store CRUD y flags de producto
ya existen. v1 no tenía ubicaciones internas (`Stock.store_id`).
Specs: `inventory-store-map-contract`, `inventory-stores`.

E2E §4: **N/A** (sin UI ni flujo listado).

Boost MCP no está en esta sesión: el diseño usa Eloquent/JSON ya
presentes en el proyecto (`casts` array/JSON, unique compuesto).

## Goals / Non-Goals

**Goals:**

- Schema y Actions que hagan cumplir opt-in, plantilla y unicidad.
- Naming `StoreZone` / `StoreBin` en glosario.
- Tests de invariantes y R-TEN-05 sin rutas nuevas.

**Non-Goals:**

- UI, menú, Functionality, Policy HTTP, FormRequests, ServerTable.
- Encender/apagar mapa desde Edit (oleada 2).
- Generador, ciclo de vida operativo, canvas, kardex.
- Tablas de pasillo/módulo/nivel: el tramo intermedio vive en el
  código del hueco.

## Decisions

### D1 — Naming

- Zona UI «Zona» → modelo **`StoreZone`**, tabla `store_zones`.
- Hueco UI «Hueco» → modelo **`StoreBin`**, tabla `store_bins`.
- No `Location` / `store_locations` (`WorksiteLocation`).
- No `Warehouse*`. No `Bin` a secas (colisión futura con otros bins).
- Alternativa `StoreSlot`: descartada; hueco WMS habitual es bin.
- Alternativa árbol genérico de nodos: descartada en este corte
  (más esquema del que pide el contrato).

### D2 — Opt-in `stores.has_map`

- Columna boolean `has_map` default `false`. Fillable en modelo;
  `CreateStore` / `UpdateStore` **unen** o fuerzan `false` si viene
  en payload. El alta HTTP no enciende el mapa.
- Encender mapa: fuera de UI. Tests y oleada 2 usarán factory
  `hasMap()` o Action `EnableStoreMap` **sin ruta**. Esta oleada
  incluye `EnableStoreMap` (transacción, company de sesión, solo
  pasa `has_map` a true). No hay `DisableStoreMap` (ciclo de vida
  = oleada 5).
- Alternativa columna `uses_locations`: descartada; el debate habla
  de mapa.
- Alternativa no persistir flag y deducir mapa si hay zonas:
  descartada; un almacén puede tener mapa vacío (opt-in sin zonas).

### D3 — Schema zona y hueco

`store_zones`:

- `company_id`, `store_id` FK `stores` restrictOnDelete
- `code` string(32), `name` string(255)
- `template` JSON (D4)
- Auditable, softDeletes, timestamps
- unique `(store_id, code)` **sin** `deleted_at`: el código no se
  recicla (plan: no reutilizar)
- índices `(company_id, store_id)`

`store_bins`:

- `company_id`, `store_id` FK restrict, `store_zone_id` FK
  `store_zones` restrictOnDelete
- `code` string(84) = ruta completa
- Auditable, softDeletes, timestamps
- unique `(store_id, code)` sin `deleted_at`
- índices `(company_id, store_id)`, `(store_zone_id)`

`BelongsToCompany` en ambos. `company_id` SHALL coincidir con el
del `Store` padre (Action lo copia; no se fía del payload).

Stores unique de slug usa `deleted_at` para reutilizar slug. Aquí
la regla de negocio es la contraria: unique simple.

### D4 — Plantilla JSON

```json
{ "separator": "-", "segments": ["aisle", "rack", "level", "slot"] }
```

- `separator` fijo `"-"` en este corte.
- `segments`: lista ordenada, 1..4 claves, sin repetir, subset de
  `aisle` | `rack` | `level` | `slot` (pasillo, estantería/módulo,
  nivel, hueco). El orden SHALL ser el de esa lista canónica
  (no `slot` antes de `aisle`).
- Campa gruesa: `["slot"]`. Picking fino:
  `["aisle","rack","level","slot"]`.
- Código de zona: `^[A-Z0-9]{1,16}$`.
- Código de hueco: `{zone.code}` + por cada segment un `-` +
  `[A-Z0-9]{1,16}`. Ejemplo: zona `PCK`, plantilla fina, hueco
  `PCK-A-03-02-B`.
- Mayúsculas: la Action normaliza a upper antes de validar/persistir.
- Alternativa máscara libre tipo `PCK-{aisle}`: aplazada a oleada 2
  si la UI la pide; este contrato cierra segmentos.
- Alternativa persistir cada tramo en columnas: innecesario hasta
  CRUD/generador.

La zona **no** incluye su código dentro de `segments`: el código de
zona es siempre el primer tramo del hueco.

### D5 — Actions, sin HTTP

- `EnableStoreMap`, `CreateStoreZone`, `CreateStoreBin`:
  transacción, `CurrentCompany`, rechazo si store de otra company
  o `has_map` false (salvo Enable).
- Sin Update/Delete en este corte.
- Sin Policy/Controller/rutas: no hay superficie HTTP. R-TEN-05 se
  prueba invocando Actions (y query scoped) con dos companies.
- Alternativa CRUD “para probar”: contradice el brief.

### D6 — Store HTTP intacto

- Create/Edit/Index/Resource **no** exponen `has_map`.
- `StorePayload` / requests: `unset` de `has_map`.
- Feature existente de alta sigue verde; assert `has_map` false.

### D7 — Functionality

- Sigue solo `stores`. Sin permisos nuevos. Encender mapa y crear
  zona/hueco no son operaciones de usuario en esta oleada.

## Risks / Trade-offs

- [Sin UI, el contrato solo vive en tests] → Actions + factories
  realistas; oleada 2 monta zonas encima sin cambiar unique/códigos.
- [Plantilla rígida] → cubre picking fino y campa; máscara libre
  queda para oleada 2 si negocio la pide.
- [EnableStoreMap sin permiso HTTP] → no hay ruta; no hay bypass.
- [Unique sin deleted_at vs patrón stores] → deliberado: no reciclar
  códigos de mapa.

## Migration Plan

- Migraciones forward: `has_map` en `stores` (existentes = false);
  create `store_zones` y `store_bins`. Sin `migrate:fresh`.
- Rollback: down de esas migraciones. Sin datos de mapa en prod
  esperables.

## Open Questions

Ninguna que cambie spec o tasks. Functionality propia del mapa se
decide en oleada 2/3, cuando haya UI.
