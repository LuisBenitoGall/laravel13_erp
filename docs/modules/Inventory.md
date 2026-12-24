# Módulo Inventory (Stocks) — almacenes y mapa

> Ficha playbook §1. Changes: `c2026-12-22-stocks-stores` (CRUD Store);
> `c2026-12-22-inventory-store-map-contract` (contrato del mapa);
> `c2026-12-23-inventory-store-zones` (zonas en UI);
> `c2026-12-23-inventory-store-bins` (huecos a mano);
> `c2026-12-23-inventory-store-bin-generator` (generador);
> `c2026-12-23-inventory-store-bin-expand` (ampliar);
> `c2026-12-23-inventory-stock-kardex` (kardex persistible).
> Module SaaS slug: **`stocks`**. Dominio PHP: `App\Domains\Inventory`.
> Functionality vigente: **`stores`** (Almacenes).
> Plan de oleadas del mapa: `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.

## Propósito y alcance

**Entra (CRUD almacenes, archivado):**

- Dominio PHP **Inventory**. Module Optional **`stocks`** + Functionality
  **`stores`** + menú + permisos.
- Entidad **Store** (`stores`): CRUD por company; N almacenes; tipo;
  `featured` ≤1 por (company + tipología); dirección y cubicaje
  opcionales; status; soft delete; `has_map`.
- URIs bajo `/admin/stocks/stores*` (R-URL-01).

**Entra (contrato del mapa, archivado):**

- Opt-in `has_map` (alta = false). StoreZone / StoreBin persistibles.

**Entra (zonas UI, archivado):**

- Edit de almacén con tabs General | Zonas.
- Encender mapa; listar, crear y editar zonas (código, nombre,
  plantilla). Rename de código con cascada a huecos.
- Nested bajo `/admin/stocks/stores/{store}/…`. Permisos `stores.*`.

**Entra (huecos a mano, archivado):**

- Desde la fila de zona: listar, crear por tramos y
  Active/Inactive de huecos de esa zona.
- Código compuesto en servidor; unique en el almacén.
- Nested bajo `/admin/stocks/stores/{store}/zones/{zone}/bins*`.
- Sin editar código, sin borrar, sin Show.

**Entra (generador, archivado):**

- CTA Generar arriba en la página de huecos de una zona.
- Rangos con ancho; preview; persistir si no hay choque.
- Si un código ya existe, no se crea ninguno de la tanda.
- Alta a mano sigue. Tope técnico 2000 (design D5).

**Entra (ampliar, archivado):**

- CTA Ampliar arriba en la página de huecos de una zona.
- Mismos rangos; preview nuevos vs existentes.
- Salta códigos ocupados; crea solo los libres.
- Cero nuevos = error. Generar de la 4 no cambia.

**Entra (kardex persistible, archivado):**

- Catálogo global de tipos en Configuración (Admin) + semilla
  `EM`/`SM`/`TA`/`DI`.
- Línea `Stock` inmutable; saldo de producto+almacén;
  negativo permitido. Hueco según mapa; Inactive no se usa.
- Action para `s`/`r`/`y`. Sin UI de kardex. Sin traspaso `x`.

**No entra (siguen fuera):**

- UI de saldo y alta manual (oleadas 7–8); traspaso `x`.
- `StockTotal`, reservas, lotes, nº de serie.
- Borrar zonas; apagar mapa; canvas.
- Código, teléfono, flags v1, observaciones.
- Functionality propia del mapa o del kardex.
- Migración de datos v1.

## Entidades

| Entidad | Tabla | Dominio | Notas |
|---|---|---|---|
| `Store` | `stores` | Inventory | `BelongsToCompany`; `has_map` default false |
| `StoreType` | enum PHP | Inventory | `regular` / `incident` / `internal_consumption` |
| `StoreZone` | `store_zones` | Inventory | Zona; código único por almacén; plantilla JSON |
| `StoreBin` | `store_bins` | Inventory | Hueco; `code` = ruta completa; único por almacén; `status` Active/Inactive |
| `Stock` | `stocks` | Inventory | Kardex; sin soft delete; saldo `result` por producto+almacén |
| `StockMovement` | `stock_movements` | Admin | Tipo global; Functionality `stock-movements` |

`Town` / geografía se **leen** desde Admin. No usar `Location`
(`WorksiteLocation` es dirección de obra).

## Dependencias

- **Admin** (Inventory → Admin = D): Company sesión, Town, Unit,
  `StockMovement` (lectura).
- **Catalog** (Inventory → Catalog = D): Product
  (`stock_management`, unidad base).

## Librerías

Ninguna fuera del canon (`docs/standards/libraries.md`).

## Permisos y roles

| Functionality slug | Permisos Spatie | Roles seed (matriz) |
|---|---|---|
| `stores` | `stores.{view,viewAny,create,update,delete}` + comodín `stocks.access` | manager: CRUD; guest: view |

Zonas y huecos: Policy delega en `stores.update` del almacén padre.
Kardex archivado: sin HTTP ni Functionality propia.
Tipos de movimiento: Functionality Admin `stock-movements`
(ficha Admin). Module Optional `stocks`.

## Referencia v1

| v1 | v2 |
|---|---|
| `Store` / `stores` | `Store` / `stores` |
| Sin ubicaciones internas | Mapa opt-in; zonas; huecos; generador; ampliar |
| `stock_movements` por company; kardex `stocks` | Tipos globales; kardex `Stock` con hueco y saldo de almacén |
| Module `stocks`; Functionality stores | igual; tipos en Configuración `stock-movements` |

No clonar Livewire/Blade/yajra.

## Migración de datos v1→v2

**No aplica.**

## Checklist de vinculaciones (§6) — kardex persistible

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | Sí | Action `RecordStock` escribe kardex; sin StockTotal |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Sin numeración |
| V-05 | No | Sin PDF/Excel propio |
| V-06 | No | Sin notificaciones |
| V-07 | Sí | Functionality `stock-movements` (tipos); kardex sin HTTP |
| V-08 | Sí | Configuración → tipos de movimiento |
| V-09 | No | Modules `settings` y `stocks` ya existen |
| V-10 | No | Sin precios |
| V-11 | No | Sin obras |
| V-12 | No | Nombre de tipo sin translatable (como Units) |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding |
| V-19 | No | Sin API externa |
| V-20 | Sí | Auditable en create de tipo y línea |
| V-21 | Sí | Rutas de tipos bajo `module:settings` |
| R-TEN-05 | Sí | Líneas `Stock` de la company de sesión; tipos globales N/A |
| E2E | N/A | No toca flujos de `e2e.md` §4 |

## Decisiones de producto

1. `Store` / Inventory / `stocks` / `stores`.
2. Mapa opt-in; `StoreZone` / `StoreBin`.
3. Zonas dentro del Edit del almacén (tabs); sin Functionality propia.
4. Código de zona editable; cascada a huecos vivos y eliminados.
5. Sin borrar zonas en este corte.
6. Listado nested = ServerTable.
7. Huecos desde la fila de zona; alta por tramos; Active/Inactive;
   sin borrar ni editar código.
8. Generador por rangos en la página de huecos; choque aborta
   la tanda; preview antes de persistir.
9. Ampliar: segundo CTA; salta existentes; cero nuevos = error.
10. Kardex nace con almacén+hueco; saldo guardado por almacén;
    tipos globales; UI de stock en 7/8.
