# Design

## Context

Estado actual: `Worksite` cuelga de `customer_providers`
(`customer_provider_id` + `provider_id` vía `BelongsToCompany` con
columna ancla `provider_id`) y guarda `discount_rates` / `margin_rate`.
CRUD nested bajo `/admin/companies/customers/{cp}/worksites*`;
Functionality `worksites` ya existe pero sin ítem de menú raíz (acceso
desde ficha cliente). `ResolveEffectiveCustomerPricing` y el reset al
cambiar `pricing_mode` del CP dependen de esos overrides. Pactados
(`customer_product_prices.worksite_id`) validan “obra del mismo CP”.

Motivación: ver proposal.md — Why. Patrón de referencia de maestro
Company-owned: `Workplace` (`company_id`, slug, status, Auditable,
ServerTable, menú Empresas).

E2E `docs/standards/e2e.md` §4: **N/A** (no toca flujos listados allí).

## Goals / Non-Goals

**Goals:**

- Esquema y modelo maestro `worksites` con `company_id` estándar.
- CRUD Inertia bajo `/admin/companies/worksites*` + menú tras Workplaces.
- Retirar nested CRUD/UI de overrides; dejar pricing F1/F3/F4 verde sin F2.
- Docs Admin/glosario/specs alineados; backlog explícito tarifa-por-CC.

**Non-Goals:**

- Pivote “tarifa por CC en vínculo” / reabrir F4 más allá del stub.
- Tutela, proveedores, b2b/b2c, engorde de obra, cambios a Workplace.
- CRUD de pactados por obra (sigue fuera; solo integridad FK).

## Decisions

### D1 — Pertenencia: `company_id` = company de sesión (matriz)

La obra/CC pertenece a la Company dueña (sesión al CRUD bajo Empresas),
igual que Workplace. Uso comercial: cualquier `CustomerProvider` con
`provider_id` = esa company puede referenciarla (pactados, motor).
**No** es hijo de `customer_id` ni de la fila CP.

Alternativas descartadas:

- FK única a `customer_providers` (estado actual; incorrecto).
- Dueño = Company cliente (`customer_id`): rompería el menú bajo
  Empresas de la sesión vendedora y el paralelo con Workplace.

### D2 — Columnas del maestro

| Columna | Decisión |
|---|---|
| `company_id` | FK + `BelongsToCompany` (columna por defecto) |
| `name` | requerido |
| `slug` | auto `UniqueSlug` por company, scope `withTrashed` (patrón Workplace); inmutable en Edit salvo regeneración si el Action de Workplace lo permite al cambiar name — **mismo contrato que Workplace** |
| `billing_center` | `boolean` default `false`; **sin** unicidad por company en este change (varios CC pueden marcarse; semántica de facturación = consumo futuro) |
| `status` | enum `WorksiteStatus` Active/Inactive (ya existe) |
| SoftDeletes + Auditable | sí (V-07/maestro Admin) |

Sin: `customer_provider_id`, `provider_id`, `discount_rates`, `margin_rate`.

### D3 — Rutas y menú (R-URL-01)

- Prefijo existente `companies` → URIs `/admin/companies/worksites` (+
  `/table`, Create/Edit, opcional `PATCH .../status` como Workplace).
- Named routes `admin.worksites.*` (dejar de usar
  `admin.customers.worksites.*`).
- `MenuFunctionalityHref`: `worksites` → `admin.worksites.index`.
- Orden `RealignMenuCatalog` companies:
  `… workplaces, worksites, customers, company-settings, …`
  (hoy `worksites` va después de `customers`; corregir).
- V-08: ítem menú “Obras” / i18n; permisos `worksites.*` ya
  realineados en F2 — no inventar slugs nuevos.

### D4 — Migración de datos

Slice F2/dev: **no migrar** filas CP-owned a company-owned (mapeo
ambiguo). Plan:

1. Nullificar `customer_product_prices.worksite_id` (o borrar filas con
   obra) para respetar `restrictOnDelete`.
2. Migración que redefine `worksites`: drop FKs/columnas viejas;
   añadir `company_id`, `slug`, `billing_center`; vaciar tabla si hace
   falta.
3. Factories/tests/seeders regenerados al nuevo shape.

Rollback: revertir migración + restaurar código nested (solo útil en
dev; no hay contrato de datos de producción asumido).

### D5 — Pricing mínimo (compat, no reabrir F4)

- `ResolveEffectiveCustomerPricing`: ficha efectiva = solo CP; argumento
  Worksite ignorado para rates (o firma simplificada si impacta poco).
- `UpdateCustomerProvider`: eliminar reset de rates en Worksites.
- `ResolveStartingSalePrice`: sigue aceptando Worksite opcional **solo**
  para lookup de pactado; sin matriz de overrides F2.
- Tests F2 de herencia/override/reset: eliminar o reescribir al maestro.
- Backlog documentado: “tarifa por CC” = change futuro (pivote/opción B).

### D6 — Pactados (`agreed-product-prices`)

Integridad: si `worksite_id` no null, `worksite.company_id` MUST =
`customer_provider.provider_id`. Lookup obra→cliente intacto.
Filas históricas con obra F2: quedan sin obra tras D4 (null).

### D7 — UI / playbook

Calcar Workplace (Index ServerTable, Create/Edit, FormKit, i18n), sin
dirección/geo ni panel delegaciones. Retirar
`Pages/Admin/Customers/Worksites/**` y enlaces “gestionar obras” en
ficha cliente. Show: no (Edit basta).

### D8 — Vinculaciones (§6) relevantes

| Id | Respuesta | Implicación |
|---|---|---|
| V-07 | Sí (realinear) | Permisos `worksites.*` + menú; Policy |
| V-08 | Sí | Ítem tras workplaces; href |
| V-11 | N/A como consumidor | Esta entidad **es** el maestro obra |
| V-20 | Sí (Auditable) | Trait Auditable |
| Resto | No / sin cambio | Sin eventos nuevos; module-map sin dep nueva |

Excepciones a standards: **ninguna**.

## Risks / Trade-offs

- [Pérdida datos F2 worksites/dev] → Aceptado; documentar en tasks;
  nullificar pactados por obra.
- [Suite pricing rota] → Tasks explícitas de stub + borrar tests F2
  overrides antes de DoD.
- [Consumidores que asumen CP-hijo] → Grep/CodeGraph en apply;
  actualizar Admin.md / glosario.
- [Varios `billing_center=true`] → Aceptado; unicidad = change futuro
  si negocio lo pide.

## Migration Plan

1. Artefactos OpenSpec aprobados → `/opsx-apply`.
2. Migración esquema + limpieza pactados por obra.
3. Modelo/Actions/Policy/routes/UI/menú.
4. Ajuste pricing helpers + tests.
5. Docs Admin/glosario; `openspec validate`; Pint/PHPStan/tests del
   change.

## Open Questions

Ninguna bloqueante. Unicidad de `billing_center` y pivote tarifa-CC
quedan fuera a propósito.
