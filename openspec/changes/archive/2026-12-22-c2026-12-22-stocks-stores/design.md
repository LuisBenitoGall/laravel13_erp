# Design

## Context

Ver proposal.md — Why. Brief: `docs/prompts/c2026-12-22-stocks-stores.md`.
Ficha: `docs/modules/Inventory.md`. v1: `Store` / `stores`, tipos `r`/`i`/`c`,
`featured` único por company, primer almacén auto-featured, tipo no editable
en update. v2 (debate 2026-12-22): featured por tipología, tipo editable con
guarda featured, cubicaje opcional. Specs: `stocks-module`, `inventory-stores`.

E2E §4: **N/A** (CRUD maestro; no toca login/cambio de empresa ni flujos
listados).

## Goals / Non-Goals

**Goals:**

- Dominio Inventory + Module `stocks` + CRUD `Store` conforme specs.
- Featured por (company + tipología); guarda de tipo; usable L×A×H + override.
- URIs `/admin/stocks/stores*`; V-21; R-TEN-05.

**Non-Goals:**

- Stock/kardex/reservas/lotes/series; mapa de ubicaciones; vínculo producto.
- Código, teléfono, fax, observaciones, `sale_store`, `calculate_stock`,
  `modify_cost_price`, clave de reruns.
- Auto-promoción de featured; featured único por empresa.
- Almacén default en `TenantProvisioned`; migración v1.
- Reabrir pricing, Premium, Mis centros de coste.

## Decisions

### D1 — Dominio PHP y rutas

- Dominio **`App\Domains\Inventory`**. Rutas `routes/domains/inventory.php`,
  prefijo `stocks`, middleware `auth` + `company` + `module:stocks`.
  `bootstrap/app.php` carga el fichero con `->prefix('admin')` (R-URL-01).
- URI Functionality: `/admin/stocks/stores*` (no hoja `/admin/stocks`:
  vendrán más Functionalities). Nombres de ruta `stocks.stores.*`.
- Alternativa descartada: absorber Store en Admin — el mapa reserva Inventory
  (capa 2). Alternativa descartada: dominio PHP `Stocks` — no inventar otra
  capa.

### D2 — Module y Functionality

- Module slug **`stocks`**, level **Optional**, labels UI «Stocks».
- Functionality slug **`stores`**, label «Almacenes». Permisos `stores.*` +
  `stocks.access`. Menú: Module `stocks` después de `products`.
- Optional: no auto-autorizar; Mis módulos Encender/Apagar. Manager recibe
  permisos al autorizar (`AuthorizeModuleForCompany` / sync manager).
- Alternativa slug `inventory`: descartada (Luis: `stocks`, continuidad v1).

### D3 — Naming y schema `stores`

- Modelo `Store` (glosario; no `Warehouse`). Tabla `stores`.
- Columnas: `company_id`, `name`, `slug`, `type` string(32), `featured` bool
  default false, `status` Active/Inactive default **Active**, `address`
  nullable, `cp` nullable, `town_id` nullable FK `towns` `nullOnDelete`,
  `length_m` / `width_m` / `height_m` `decimal(10,3)` nullable,
  `usable_volume` `decimal(14,3)` nullable, `usable_volume_manual` bool
  default false, softDeletes, Auditable.
- Índices `(company_id, type)`, `(company_id, slug)`, `(company_id, status)`.
- `BelongsToCompany` + factory. Sin `code`/`phone`/flags.
- Decimales 3: medidas y m³ (R-BD-02, cantidades de proceso). Casts
  `decimal:3`.
- Alternativa float: prohibida. Alternativa unidades configurables:
  descartada (debate: metros y m³ fijos).

### D4 — StoreType

- Enum PHP `StoreType`: `Regular = 'regular'`, `Incident = 'incident'`,
  `InternalConsumption = 'internal_consumption'`. Columna string, no ENUM
  MySQL (R-BD-09).
- Create y Update aceptan `type`. Update rechaza cambio de tipo si
  `featured` es true (422 / error de validación). UI Edit deshabilita el
  selector mientras featured.
- Alternativa chars v1 `r`/`i`/`c`: descartada (identificadores EN).
- Alternativa tipo inmutable como v1: descartada (debate: editable).

### D5 — Featured

- Manual. Unicidad: ≤1 `featured=true` por (`company_id`, `type`) entre no
  eliminados. Cero permitido. Create siempre `featured=false` (no copiar
  auto-featured del primer almacén v1).
- Marcar featured: Action transaccional desmarca el featured previo del
  **mismo** tipo. Permiso `stores.update`. Solo Active.
- Desmarcar, desactivar o soft-delete del featured: **no** promocionar otro.
  Desactivar pone `featured=false`.
- Featured de tipo A no afecta al featured de tipo B.
- Alternativa unique parcial MySQL: no portable/fiable con soft delete;
  la Action + test cierran la invariante.
- Alternativa featured único por company (v1): descartada (debate).

### D6 — Dirección y geo

- Persistencia: solo `address`, `cp`, `town_id`. País/provincia se derivan
  de `town_id` en props Edit.
- Cascada UI: endpoints JSON propios
  `/admin/stocks/stores/geo/countries`, `.../countries/{country}/provinces`,
  `.../provinces/{province}/towns`, autorizados con `stores.create` **o**
  `stores.update`. Lectura de catálogo Admin (R-DOM-01). Inventory no
  escribe Town.
- Alternativa reutilizar `/admin/companies/workplaces/geo/*`: descartada
  (acopla authz de workplaces/worksites a Stocks).

### D7 — Cubicaje

- Si hay las tres medidas y `usable_volume` viene vacío: persistir
  L×A×H redondeado a 3 decimales y `usable_volume_manual=false`.
- Si el usuario informa usable distinto del producto (cuando hay L×A×H)
  o informa usable sin las tres medidas: persistir ese valor y
  `usable_volume_manual=true`. Si el usable coincide con L×A×H:
  `usable_volume_manual=false`.
- Medidas incompletas (falta alguna): no calcular; usable puede quedar
  null o el valor manual.
- Medidas y usable, si vienen, SHALL ser > 0.
- Update: si `usable_volume_manual` era true y cambia alguna medida, el
  request SHALL incluir `usable_volume_choice` = `recalculate` | `keep`.
  Sin esa clave → rechazo. `recalculate` exige las tres medidas y pone
  usable = L×A×H y manual false. `keep` conserva el usable persistido
  (salvo que el usuario envíe un usable nuevo explícito).
- Si el usable no era manual y cambian las tres medidas: recalcular
  L×A×H sin preguntar.
- UI: al cambiar una medida con usable manual, diálogo Recalcular /
  Conservar.
- Alternativa pisar siempre el usable: descartada (debate: override).
- Alternativa preguntar también si el usable era automático: innecesaria.

### D8 — Slug

- UniqueSlug desde `name` en create; inmutable en update (patrón Tariff).
  Unicidad por company entre no eliminados.
- Alternativa regenerar slug al renombrar (Company): descartada.

### D9 — UI

- Index ServerTable: name, type, featured, status, town (label), created_at;
  filtros; acciones status / featured / edit / delete según permiso.
  Featured en Acciones = icono estrella (v1: estrella warning si ya es
  principal; botón estrella para marcar). Sin switch de featured.
  Estrella featured clicable para desmarcar (v2: cero featured permitido).
  Marcar/desmarcar featured y delete persisten sin recargar la vista
  (R-FE-10: `row.update` / quitar fila in situ).
- Create/Edit: form kit + HelpTip scope `stores`. Create: name, type,
  dirección, medidas. Edit: + status; type bloqueado si featured.
  RecordSummary de Edit: creado/actualizado; sin slug.
  Formulario Create/Edit: sin campo slug.
- Cascada país→provincia→población. i18n es/en/ca. Sin Show.
- Featured label UI: «Principal».

### D10 — Authz y registro

- Policy: tenant + Spatie; `viewAny()`→`.view`, `view()`→`.viewAny`.
- `RealignMenuCatalog` + `AdminCatalogSeeder` + `MenuFunctionalityHref`.
- Actualizar `AdminUriPrefixTest` y listas kernel/architecture de domain
  files para incluir `inventory.php`.
- V-21: plantilla templates-backend §13. V-20: Auditable (sin
  activitylog nuevo).

### D11 — Reglas v1 no portadas

- Tipo inmutable en update.
- Featured único por company; primer almacén auto-featured; unfeature
  masivo de toda la company al marcar principal.
- Código, contacto, flags, password, observations.

### Excepciones a standards

- **Module slug `stocks`**: kernel §4 pide slug de Module en inglés.
  Decisión Luis 2026-12-22 (continuidad v1; misma tensión que `rrhh`).
  Functionality `stores` sí cumple inglés.

## Risks / Trade-offs

- [Carrera al marcar dos featured del mismo tipo] → Mitigation: Action
  en transacción con lock de filas del tipo; test de unicidad.
- [Usable manual vs recálculo silencioso] → Mitigation: choice
  obligatorio; test de rechazo sin choice.
- [Slug `stocks` vs kernel EN] → Mitigation: excepción explícita; no
  renombrar en apply.
- [town_id de catálogo global] → Mitigation: `exists` sobre `towns`;
  no R-TEN-07 de company (Town no es tenant).

## Migration Plan

1. Docs (ficha, glossary, map) — en propose.
2. Migración `stores` + seed Module/Functionality.
3. Backend Inventory + rutas + bootstrap.
4. Frontend Index/Create/Edit.
5. Tests. Rollback: reverse migration; desactivar Module `stocks`.
   Sin `migrate:fresh` de la BD local.

## Open Questions

Ninguna bloqueante. Copy i18n fino y columnas extra de ServerTable las
fija 20 siguiendo frontend.md y maestros hermanos.
