# Módulo Inventory (Stocks) — almacenes

> Ficha playbook §1. Change: `c2026-12-22-stocks-stores`.
> Module SaaS slug: **`stocks`**. Dominio PHP: `App\Domains\Inventory`.
> Functionality oleada 1: **`stores`** (Almacenes).

## Propósito y alcance

**Entra (oleada 1):**

- Reabrir el dominio PHP **Inventory** (mapa: capa 2 Operaciones).
- Module Optional **`stocks`** + Functionality **`stores`** + menú + permisos.
- Entidad **Store** (`stores`): CRUD por company de sesión; N almacenes;
  tipo obligatorio; `featured` manual ≤1 por (company + tipología);
  dirección y cubicaje opcionales; status Active/Inactive; soft delete.
- URIs bajo `/admin/stocks/stores*` (R-URL-01).

**No entra (esta oleada):**

- Stock, kardex, consolidado, reservas, lotes, nº de serie.
- Mapa / ubicaciones internas del almacén.
- Vínculo operativo almacén↔producto.
- Código, teléfono, `sale_store`, `calculate_stock` y flags v1 similares
  (change siguiente). Fax, clave de reruns, `modify_cost_price`.
- Observaciones.
- Auto-promoción de `featured`; featured único por empresa.
- Almacén por defecto en `TenantProvisioned`.
- Migración de datos v1.

## Entidades

| Entidad | Tabla | Dominio | Notas |
|---|---|---|---|
| `Store` | `stores` | Inventory | `BelongsToCompany`; soft delete; tipo `StoreType`; `featured` por tipología |
| `StoreType` | enum PHP | Inventory | `regular` / `incident` / `internal_consumption` (v1 `r`/`i`/`c`) |

`Town` / geografía se **leen** desde Admin (cascada país→provincia→población).
Inventory no escribe catálogos Admin.

## Dependencias

- **Admin** (matriz module-map: Inventory → Admin = D): Company sesión,
  Town/Province/Country (lectura).
- **Catalog** (Inventory → Catalog = D en el mapa): **sin lectura** en esta
  oleada (vínculo producto llega con stock).

## Librerías

Ninguna fuera del canon (`docs/standards/libraries.md`).

## Permisos y roles

| Functionality slug | Permisos Spatie | Roles seed (matriz) |
|---|---|---|
| `stores` | `stores.{view,viewAny,create,update,delete}` + comodín `stocks.access` | manager: CRUD; guest: view |

Module level: **Optional**. Optional no se auto-autoriza al crear company;
el manager recibe permisos al autorizar el Module (`AuthorizeModuleForCompany`).

## Referencia v1

| v1 | v2 |
|---|---|
| `Store` / `stores` | `Store` / `stores` |
| Module `stocks`; Functionality stores | Module `stocks`; Functionality `stores` |
| Tipos `r`/`i`/`c`; tipo no editable en Edit | Enum string; tipo editable salvo `featured` |
| `featured` único por company; 1.er almacén auto-featured | ≤1 por (company + tipología); manual; cero permitido; sin auto-promoción |
| `address`, `cp`, `town_id` | mismos; provincia/país derivados de `town_id` |
| Sin dimensiones | largo/ancho/alto (m) + `usable_volume` (m³) opcionales |
| `code`, `phone`, `fax`, `contact`, `observations`, flags | **Aplazados** (NonGoals) |
| Rutas `admin/stores*` | `/admin/stocks/stores*` |

No clonar Livewire/Blade/yajra.

## Migración de datos v1→v2

**No aplica** en oleada 1 (sin import). Tablas v2 nacen vacías.

## Checklist de vinculaciones (§6)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01 | No | El maestro Store no mueve ni reserva stock |
| V-02 | No | Sin asientos |
| V-03 | No | Sin efectos |
| V-04 | No | Sin numeración de documento |
| V-05 | No | Sin PDF/Excel propio (export ServerTable genérico OK) |
| V-06 | No | Sin notificaciones/realtime |
| V-07 | Sí | Permisos `stores.*` + `stocks.access` |
| V-08 | Sí | Menú Module `stocks` + ítem Almacenes |
| V-09 | Sí | Module activable `stocks` (Optional) |
| V-10 | No | Sin precios/tarifas |
| V-11 | No | Sin vínculo a obras |
| V-12 | No | `name` string; sin translatable |
| V-13 | No | Sin fiscalidad |
| V-14 | No | Sin portal |
| V-15 | No | Sin migración v1 |
| V-16 | No | Sin cron |
| V-17 | No | Sin colas |
| V-18 | No | Sin onboarding / TenantProvisioned store |
| V-19 | No | Sin API externa |
| V-20 | Sí | Auditable (`created_by`/`updated_by`) en Store |
| V-21 | Sí | Rutas `/admin/stocks/stores*` bajo `module:stocks` + Feature acceso tenant |
| R-TEN-05 | Sí | Store con `company_id` |
| E2E | N/A | No toca flujos de `e2e.md` §4; Feature HTTP basta |

## Decisiones de producto (explore + 10)

1. Entidad `Store` (glosario; no `Warehouse`). Dominio PHP `Inventory`.
2. Module slug **`stocks`** (continuidad v1 / misma tensión que `rrhh`).
3. Featured manual; ≤1 por tipología; cero OK; sin auto-promoción.
4. Tipo editable si no featured.
5. Cubicaje opcional; usable por defecto L×A×H; override; UI pregunta al
   cambiar medidas si el usable era manual.
6. Unidades fijas: metros y m³.
7. Código/teléfono/flags = change siguiente.
8. Migración v1: no aplica en este corte.
