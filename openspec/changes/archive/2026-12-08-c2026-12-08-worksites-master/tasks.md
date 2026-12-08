# Tasks

> **Corrección de Luis (2026-12-08, durante apply):** el label UI del maestro
> Worksite es **«Centros de coste»** (es) / «Cost centers» (en) / «Centres de
> cost» (ca), **no** «Obras». Código sigue `Worksite` / `worksites` /
> Functionality `worksites`. Donde proposal/design/spec dicen «Obras» en menú o
> UI, prevalece esta corrección (pendiente de sincronizar el texto de los
> artefactos por 10-architecture).

## 1. Datos — esquema Worksite maestro

- [x] 1.1 Migración: nullificar (o borrar) `customer_product_prices.worksite_id` no nulls; verificar FK no bloquea el drop/redefinición de `worksites`
- [x] 1.2 Migración: redefinir `worksites` a `company_id`, `name`, `slug`, `billing_center` (bool default false), `status`, timestamps, softDeletes; sin `customer_provider_id` / `provider_id` / rates; índices unique `(company_id, slug)` con soft-deletes según patrón Workplace; verificar `php artisan migrate` en local
  - Nota: la tabla se recrea (`dropIfExists` + `create`) tras soltar/reponer la FK de `customer_product_prices.worksite_id`; las filas F2 no se migran (mapeo ambiguo, design). `php artisan migrate` aplicado en local sin reset.
- [x] 1.3 Actualizar Model `Worksite` (`BelongsToCompany` con `company_id`, Auditable, SoftDeletes, casts `billing_center`/`status`, sin relación CP) + Factory + PHPDoc; verificar factory crea fila válida
- [x] 1.4 Eliminar o vaciar helpers solo-F2 (`NormalizeWorksitePricing` si queda sin uso); grep sin referencias a columns retiradas

## 2. Backend — CRUD Company-owned

- [x] 2.1 Reescribir Actions Create/Update/Delete (o Destroy) Worksite: `UniqueSlug` por company con `withTrashed`, campos del maestro, sin pricing; verificar Action vía test o tinker mínimo
- [x] 2.2 FormRequests Store/Update + TableRequest alineados al maestro (`name`, `billing_center`, `status`; sin rates); verificar reglas de validación
- [x] 2.3 Policy `WorksitePolicy` + Resource sin rates; tenancy por `company_id`; verificar authorize en feature tests posteriores
- [x] 2.4 Rutas: resource `worksites` bajo prefix `companies` (`admin.worksites.*`, table, status opcional); retirar nested `customers.worksites*`; verificar `php artisan route:list --name=worksites`
- [x] 2.5 Controller Inertia Index/Create/Store/Edit/Update/Destroy(+status) calcando Workplace; verificar respuestas Inertia de smoke en tests §5

## 3. Pricing compat (mínimo)

- [x] 3.1 `ResolveEffectiveCustomerPricing`: ficha solo desde CustomerProvider; ignorar rates de Worksite; verificar unit/feature existentes adaptados pasan
- [x] 3.2 `UpdateCustomerProvider`: quitar reset de pricing en Worksites; verificar test de cambio de modalidad ya no exige unset de obras
- [x] 3.3 Ajustar validación pactados: `worksite.company_id` = `customer_provider.provider_id`; verificar test de integridad agreed-prices
- [x] 3.4 Retirar/adaptar tests F2 de herencia/override/reset obra; suite motor F4 sin overrides; verificar `php artisan test --compact` filtrado Worksite/CustomerProvider/SalePrice/Agreed

## 4. Frontend + i18n + menú (V-08)

- [x] 4.1 Páginas `Admin/Worksites` Index/Create/Edit + Form (ServerTable, FormKit, sin pricing UI); retirar `Admin/Customers/Worksites/**` y CTAs “gestionar obras” en ficha cliente; verificar build/tsc o smoke Inertia
- [x] 4.2 i18n es/en (y ca si aplica): menú Obras, labels maestro, ayuda; retirar copy de overrides en obra; verificar claves usadas existen
  - Nota (corrección Luis): claves `centros_de_coste`, `nuevo_centro_coste`, `edicion_centro_coste`, `centro_coste_{creado,actualizado,eliminado}`, `precio_pactado_centro_coste_ajeno` (es/en/ca); retiradas `obras`, `obra_nueva`, `edicion_obra`, `obra_{creada,actualizada,eliminada}`, `precio_pactado_obra_ajena`. Label de Functionality en seeder/Realign = Centros de coste / Cost centers / Centres de cost.
- [x] 4.3 `MenuFunctionalityHref` + `RealignMenuCatalog`: orden `workplaces → worksites → customers → …`; href `admin.worksites.index`; verificar menú/test de orden o seed realign
  - Nota: las Functionalities de `companies` tienen `sort` null → orden por slug (`workplaces` < `worksites`); no se fija un `sort` global del módulo (fuera de alcance). `FUNCTIONALITY_MAP` reordenado según design.
- [x] 4.4 Tipos TS Worksite alineados al Resource; verificar no quedan props `discount_rates`/`margin_rate` en UI

## 5. Tests entidad + vinculaciones

- [x] 5.1 Reescribir `WorksiteTest` (CRUD, auth permisos, soft delete, slug); verificar suite del archivo verde
- [x] 5.2 Test R-TEN-05 cross-company Worksite; verificar aislamiento
- [x] 5.3 Test V-08: ítem menú Obras inmediatamente tras Centros de trabajo para rol con permisos; verificar assert de orden/labels
  - Nota: assert de label = `__('centros_de_coste')` = «Centros de coste».
- [x] 5.4 Test V-07: permisos `worksites.*` siguen gobernando el CRUD nuevo; verificar 403 sin permiso
- [x] 5.5 Confirmar Auditable (V-20) en create/update (assert activity o convención del proyecto); verificar test o checklist documentada si el proyecto no testea activity en maestros
  - Nota: `Auditable` del proyecto solo rellena `created_by`/`updated_by` (sin activity log); `WorksiteTest` los asserta en create/update.

## 6. Docs + registro

- [x] 6.1 Actualizar `docs/modules/Admin.md` ficha Worksite (Company-owned, rutas, menú, sin rates; backlog tarifa-por-CC); verificar texto coherente con CustomerProvider
  - Nota: alineados también `docs/modules/Catalog.md` (roadmap F2 retirada) y `docs/standards/architecture.md` R-TEN-02 (Worksite ya no es excepción de ancla).
- [x] 6.2 Actualizar `docs/standards/glossary.md` si la definición de Worksite/Obra aún dice hijo de CP; verificar entrada
- [x] 6.3 `openspec validate c2026-12-08-worksites-master`; Pint dirty + PHPStan en archivos tocados; verificar verde

## Workflow follow-up

- Revisión humana (Luis) de artefactos antes de `/opsx-apply`.
- Tras apply: auditoría 25 → (E2E N/A) → 30-testing / archive.
- Change futuro: pivote/tarifa por CC si negocio lo retoma.
- 10-architecture: sincronizar «Obras» → «Centros de coste» en proposal/design/spec (`Requirement: Menú Obras tras Centros de trabajo`).
- LOW 20-correcciones (docs): glosario § reglas + filas Workplace/pactado; Catalog.md; Admin.md «pactados por centro de coste». OpenSpec sync = 10.
