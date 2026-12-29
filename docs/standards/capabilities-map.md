# Mapa de capabilities (contexto on-demand)

Índice breve para agentes 10/20/25/30: **qué cargar** según el tipo de trabajo.
No sustituye `openspec/specs/` ni `docs/standards/`; evita inyectar el catálogo
entero en cada hilo.

Uso: abrir este fichero + las filas del patrón que aplique + solo las specs del
change (`openspec/changes/<change>/specs/`). Skills: activar on-demand.

Always-on Cursor (presupuesto): `00-project` + `01-kernel` + `laravel-boost` +
`codegraph`. Detalle: `docs/standards/tooling.md` (bloque Boost solo en
`CLAUDE.md`).

## Patrones → contexto mínimo

| Patrón de change | Standards | Capabilities / specs típicas | Skills |
|---|---|---|---|
| **Módulo nuevo (SaaS)** | kernel · module-playbook · module-map · architecture · frontend · templates-* · glossary · libraries | ficha `docs/modules/<M>.md`; specs del change; `tenant-module-access-contract` / menú si toca capas | `new-module` · `openspec-propose`/`openspec-apply-change` · `tenancy-rbac` |
| **Entidad tenant CRUD** | architecture · frontend · templates-* | `server-table-reference` · `form-kit` · spec de la entidad | `laravel-best-practices` · `inertia-react-development` · `tenancy-rbac` |
| **Catálogo global Admin** | architecture · frontend | specs `admin-*-catalog` hermanas; `admin-sole-domain` si aplica | `laravel-best-practices` · `inertia-react-development` |
| **Shell / menú / branding** | frontend · kernel (menú) | `shell-*` · `menu-*` · `erp-branding` | `inertia-react-development` · `tenancy-rbac` |
| **Auth / login / registro** | kernel | `admin-ui-login` · `auth-*` · `password-reset` | `tenancy-rbac` · `laravel-best-practices` |
| **Storage / ficheros** | architecture | specs de la entidad (p. ej. `user-images`, `admin-gallery`, `user-docs`) | `laravel-best-practices` |
| **Solo hardening / tooling** | tooling · kernel si authz | delta del change | `agent-setup` si deps/MCP |

## Ejemplo de referencia: RRHH (oleada 1)

Change: `c2026-11-23-rrhh-contract-types-employees`. Ficha: `docs/modules/HR.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\HR`; Module slug `rrhh` (Optional) |
| Entidades | `ContractType` (`contract-types`), `Employee` (`employees`) |
| Standards | kernel · playbook · module-map (HR→Admin D) · architecture · frontend · glossary (Empleo ≠ UserCompany) |
| Specs del change | `hr-contract-types` · `hr-employees` · `hr-module` · (mapa = este doc) |
| Reutilizar | Workplace (Admin, solo lectura) · User/UserCompany · ServerTable · form kit |
| Skills | `new-module` · `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `v1-reference` (solo lectura) |
| Tests mínimos | R-TEN-05 por entidad · V-21 acceso módulo · membresía user_companies · ≤1 active · renovación |
| No cargar | resto de `openspec/specs/*` Admin/catálogos; fichajes/calendarios (NonGoals) |

Al archivar el change, mantener esta fila alineada con las specs principales
archivadas (`openspec/specs/hr-*` tras sync/archive).

## Ejemplo de referencia: Catalog (oleada 1)

Change: `c2026-11-26-catalogue-product-crud`. Ficha: `docs/modules/Catalog.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Catalog`; Module slug `products` (Basic); ruta `/products` |
| Entidades | `Product` (`products`) |
| Standards | kernel · playbook · module-map (Catalog→Admin D) · architecture · frontend · glossary (Product / catalogue) |
| Specs del change | `catalogue-module` · `catalogue-products` |
| Reutilizar | ServerTable · form kit · `RecordEditLayout` / `RecordSummary` · AuthorizeBasicModules |
| Skills | `new-module` · `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `form-layout-polish` · `inertia-react-development` |
| Tests mínimos | R-TEN-05 · V-21 · Create→Inactive · type inmutable · soft delete · flags stock/lotes solo physical + Edit |
| No cargar | precios/familias/tarifas; Sales/Inventory (salvo flags Product); resto de Admin catalogs |

Specs delta (mientras el change esté abierto):
`openspec/changes/c2026-11-26-catalogue-product-crud/specs/catalogue-module/spec.md`,
`…/catalogue-products/spec.md`. Tras archive: `openspec/specs/catalogue-*`.

## Ejemplo de referencia: Inventory / Stocks (oleada 1)

Change: `c2026-12-22-stocks-stores`. Ficha: `docs/modules/Inventory.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Inventory`; Module slug `stocks` (Optional); ruta `/admin/stocks/stores` |
| Entidades | `Store` (`stores`, `StoreType`) |
| Standards | kernel · playbook · module-map (Inventory→Admin D) · architecture · frontend · glossary (Store / StoreType) |
| Specs del change | `stocks-module` · `inventory-stores` |
| Reutilizar | ServerTable · form kit · cascada geo (lectura Town Admin) · UniqueSlug · Auditable |
| Skills | `new-module` · `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `form-layout-polish` · `inertia-react-development` · `v1-reference` |
| Tests mínimos | R-TEN-05 · V-21 · tipo obligatorio · featured por tipología · guarda tipo si featured · usable L×A×H |
| No cargar | kardex/reservas/lotes; Catalog Product; Sales/Purchasing; resto de Admin catalogs |

## Ejemplo de referencia: Inventory / contrato mapa (oleada 1 mapa)

Change: `c2026-12-22-inventory-store-map-contract`. Ficha: `docs/modules/Inventory.md`.
Plan: `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Inventory`; Module `stocks`; sin rutas nuevas |
| Entidades | `Store.has_map`; `StoreZone` (`store_zones`); `StoreBin` (`store_bins`) |
| Standards | kernel · playbook · module-map · architecture · glossary (StoreZone / StoreBin / has_map) |
| Specs del change | `inventory-store-map-contract` · `inventory-stores` |
| Reutilizar | Store · BelongsToCompany · Auditable · Actions |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `testing-best-practices` |
| Tests mínimos | alta Store `has_map` false · zona sin mapa rechazada · dos plantillas · unique códigos · R-TEN-05 Actions · sin rutas de mapa |
| No cargar | kardex; Catalog Product UI; CRUD stores frontend salvo assert sin `has_map`; canvas |

## Ejemplo de referencia: Inventory / zonas UI (oleada 2 mapa)

Change: `c2026-12-23-inventory-store-zones`. Ficha: `docs/modules/Inventory.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Inventory`; Module `stocks`; rutas nested `/admin/stocks/stores/{store}/zones*` |
| Entidades | `Store.has_map`; `StoreZone`; `StoreBin` (cascada rename, sin CRUD UI) |
| Standards | kernel · playbook · frontend (RecordEditLayout, ServerTable) · glossary |
| Specs del change | `inventory-store-zones` · `inventory-stores` · `inventory-store-map-contract` |
| Reutilizar | EnableStoreMap · CreateStoreZone · StorePolicy · form kit · worksite locations nested table |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` |
| Tests mínimos | tabs Edit · enable map · unique zona · cascada rename · plantilla bloqueada · R-TEN-05 · V-21 · 403 |
| No cargar | kardex; canvas; CRUD huecos; Catalog Product |

## Ejemplo de referencia: Inventory / huecos a mano (oleada 3 mapa)

Change: `c2026-12-23-inventory-store-bins`. Ficha: `docs/modules/Inventory.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Inventory`; Module `stocks`; rutas nested `/admin/stocks/stores/{store}/zones/{zone}/bins*` |
| Entidades | `StoreBin` (`status`); `StoreZone.template`; `Store.has_map` |
| Standards | kernel · playbook · frontend (ServerTable) · glossary |
| Specs del change | `inventory-store-bins` · `inventory-store-zones` · `inventory-stores` · `inventory-store-map-contract` |
| Reutilizar | CreateStoreBin · StoreZonePolicy · StoreMapTemplate · ServerTable nested |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` |
| Tests mínimos | alta por tramos · unique · Active/Inactive · R-TEN-05 · V-21 · 403 |
| No cargar | kardex; canvas; generador; Catalog Product |

## Ejemplo de referencia: Inventory / generador de huecos (oleada 4 mapa)

Change: `c2026-12-23-inventory-store-bin-generator`. Ficha: `docs/modules/Inventory.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Inventory`; Module `stocks`; `POST …/bins/generate*` |
| Entidades | `StoreBin`; `StoreZone.template`; unique `(store_id, code)` |
| Standards | kernel · playbook · frontend (ViewActionBar, form kit) · glossary |
| Specs del change | `inventory-store-bin-generator` · `inventory-stores` · `inventory-store-map-contract` |
| Reutilizar | StoreMapTemplate · CreateStoreBin · StoreBinPolicy · página Bins |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` |
| Tests mínimos | rangos · preview · choque aborta · tope · R-TEN-05 · V-21 · 403 |
| No cargar | kardex; canvas; Catalog Product; ampliar mapa |

## Ejemplo de referencia: Inventory / ampliar huecos (oleada 5 mapa)

Change: `c2026-12-23-inventory-store-bin-expand`. Ficha: `docs/modules/Inventory.md`.

| Qué | Cargar |
|---|---|
| Dominio | `App\Domains\Inventory`; Module `stocks`; `POST …/bins/expand*` |
| Entidades | `StoreBin`; unique `(store_id, code)`; skip withTrashed |
| Standards | kernel · playbook · frontend (ViewActionBar) · glossary |
| Specs del change | `inventory-store-bin-expand` · `inventory-stores` · `inventory-store-map-contract` |
| Reutilizar | StoreBinRangeExpander · GenerateStoreBins (no tocar choque) · página Bins |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` |
| Tests mínimos | skip existentes · cero nuevos · preview · tope · Generar sigue abortando · R-TEN-05 · V-21 · 403 |
| No cargar | kardex; canvas; Catalog Product |

## Ejemplo de referencia: Inventory / kardex persistible (oleada 6)

Change: `c2026-12-23-inventory-stock-kardex`. Fichas: Inventory + Admin.

| Qué | Cargar |
|---|---|
| Dominio | Admin `StockMovement`; Inventory `Stock`; lee Catalog Product |
| Entidades | `stock_movements` global; `stocks` tenant, sin soft delete |
| Standards | kernel · playbook · glossary · R-BD-02/03 |
| Specs del change | `admin-stock-movements-catalog` · `inventory-stock-kardex` · `inventory-stores` · `inventory-store-map-contract` · `catalogue-product-stock-flags` · `menu-core-pillars` |
| Reutilizar | CRUD Units · StoreBin status · Product unidades |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` · `v1-reference` |
| Tests mínimos | semilla · CRUD tipos · RecordStock s/r/y · rechazo x/Inactive/sin flag · saldo − · R-TEN-05 · V-21 tipos |
| No cargar | StockTotal; lotes; canvas; UI saldo |

## Ejemplo de referencia: Inventory / existencias (oleada 7)

Change: `c2026-12-24-inventory-stock-inventory`. Ficha: Inventory.

| Qué | Cargar |
|---|---|
| Dominio | Inventory; Functionality `inventory`; lee Catalog Product |
| Entidades | `Stock` (lectura); `Store` / `StoreBin`; sin tabla nueva |
| Standards | kernel · playbook · frontend (ServerTable) · glossary |
| Specs del change | `inventory-stock-inventory` · `inventory-stock-kardex` · `inventory-stores` · `inventory-store-bins` · `inventory-store-zones` · `inventory-store-map-contract` · `stocks-module` |
| Reutilizar | ServerTable · RecordEditLayout tabs · UpdateStoreBinStatus |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `v1-reference` |
| Tests mínimos | Index oculta 0 · negativo · detalle celdas · sin mapa · tab Existencias · candado · guest solo Index · R-TEN-05 · V-21 · i18n Celda |
| No cargar | histórico; alta; StockTotal; lotes; canvas |

## Ejemplo de referencia: Inventory / alta de stock (oleada alta)

Change: `c2026-12-24-inventory-stock-entry`. Ficha: Inventory.

| Qué | Cargar |
|---|---|
| Dominio | Inventory; alta HTTP en `inventory`; lee Catalog Product y Admin tipos |
| Entidades | `Stock` (+`operation`); `StockTotal`; sin histórico UI |
| Standards | kernel · playbook · frontend (ViewActionBar, form kit) · glossary · R-BD-02/03 |
| Specs del change | `inventory-stock-entry` · `inventory-stock-kardex` · `inventory-stock-inventory` · `stocks-module` |
| Reutilizar | RecordStock · StockBalance · RecordEditLayout · Inventory Index |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` · `v1-reference` |
| Tests mínimos | CTA create · 403 · tipos Active · DI suma · traspaso · mismo almacén · celda x · StockTotal · negativo origen · R-TEN-05 · V-21 · V-01 cuadre |
| No cargar | histórico; lotes; canvas; pantalla StockTotal |

## Ejemplo de referencia: Inventory / histórico (oleada histórico)

Change: `c2026-12-25-inventory-stock-history`. Ficha: Inventory.

| Qué | Cargar |
|---|---|
| Dominio | Inventory; lectura de `Stock`; Functionality `inventory` |
| Entidades | `Stock` (solo lectura); sin tabla nueva |
| Standards | kernel · playbook · frontend (ServerTable) · glossary |
| Specs del change | `inventory-stock-history` · `inventory-stock-inventory` · `inventory-stock-kardex` · `inventory-stock-entry` · `stocks-module` |
| Reutilizar | Inventory Index/Show · StockBalance · ServerTable date_between |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `v1-reference` |
| Tests mínimos | CTA Acciones · todos los almacenes · signo · filtros fecha · Index muestra 0 · guest histórico · guest no detalle · R-TEN-05 · V-21 |
| No cargar | lotes; canvas; pantalla StockTotal; listado empresa |

## Ejemplo de referencia: Inventory / puesto de movimientos

Change: `c2026-12-26-inventory-stock-movements`. Ficha: Inventory.

| Qué | Cargar |
|---|---|
| Dominio | Inventory; alta HTTP en `inventory`; lee Catalog Product y Admin tipos |
| Entidades | `Stock`; sin tabla nueva |
| Standards | kernel · playbook · frontend (ViewActionBar, form kit) · glossary |
| Specs del change | `inventory-stock-movements` · `inventory-stock-entry` · `inventory-stock-inventory` · `inventory-stock-kardex` · `stocks-module` |
| Reutilizar | RecordStock · TransferStock · StockBalance · Inventory Index · bins JSON |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `inertia-react-development` · `form-layout-polish` · `v1-reference` |
| Tests mínimos | CTA puesto vacío · fila solo artículo · carga sin Mostrar · traspaso origen · recordar contexto · últimos 5 company · `/create` ausente · 403 · R-TEN-05 · V-21 · V-01 |
| No cargar | lotes; canvas; pantalla StockTotal; listado empresa |

## Ejemplo de referencia: Inventory / layout del puesto

Change: `c2026-12-26-inventory-movements-layout`. Ficha: Inventory.

| Qué | Cargar |
|---|---|
| Dominio | Inventory; misma URI del puesto |
| Entidades | `Stock`; sin tabla nueva |
| Standards | kernel · playbook · frontend · glossary |
| Specs del change | `inventory-stock-movements` |
| Reutilizar | Movements.tsx · InventoryMovementForm · bins JSON |
| Skills | `tenancy-rbac` · `openspec-*` · `inertia-react-development` · `form-layout-polish` · `v1-reference` |
| Tests mínimos | layout escritorio/móvil · CTA Tabulator + Warehouse · cabecera Acciones centrada · título Movimiento en {almacén} · fila · aviso · scroll si cabe/no cabe · resalte ≤ 0 · últimos 5 a la izquierda · 403 · R-TEN-05 · V-21 |
| No cargar | lotes; canvas; pantalla StockTotal; listado empresa |

## Ejemplo de referencia: Inventory / lotes maestro+kardex

Change: `c2026-12-29-inventory-lots`. Ficha: Inventory.

| Qué | Cargar |
|---|---|
| Dominio | Inventory; lee Catalog Product (`stock_management`, `batch_management`) |
| Entidades | `Lot`; `Stock` (`lot_id`, `result` por lote); `StockTotal` suma |
| Standards | kernel · playbook · glossary · R-BD-02/03 · R-TEN-05 |
| Specs del change | `inventory-stock-lots` · `inventory-stock-kardex` · `inventory-stock-inventory` · `inventory-stock-history` · `inventory-stock-entry` · `inventory-stock-movements` · `catalogue-product-stock-flags` |
| Reutilizar | RecordStock · TransferStock · StockBalance · StockTotalSync |
| Skills | `tenancy-rbac` · `openspec-*` · `laravel-best-practices` · `v1-reference` |
| Tests mínimos | lote nace con cantidad · `1` oculto · `1` reservado · result por lote · Index suma · FIFO parte líneas · traspaso hereda · negativo último lote · R-TEN-05 · V-21 · sin UI lote |
| No cargar | patrones; caducidad; selector de lote; canvas; series |

## Mantenimiento

- Cada módulo nuevo añade una fila “Ejemplo” o amplía la tabla de patrones si
  introduce un tipo de trabajo distinto.
- No duplicar el contenido de las specs aquí: solo punteros.
