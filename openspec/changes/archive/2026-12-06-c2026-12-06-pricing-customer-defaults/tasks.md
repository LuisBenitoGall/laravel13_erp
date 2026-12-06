# Tasks

> Fase 1: slice mínimo `CustomerProvider` + pricing defaults.
> E2E §4: N/A. Fases 2–5: no implementar (solo docs).

## 1. Datos — CustomerProvider (pricing)

- [x] 1.1 Migración `customer_providers` (`company_id`,
      `customer_company_id`, `pricing_mode`, `discount_rates` JSON,
      `margin_rate`, unique par, FKs, softDeletes si el resto de
      maestros). Verificar migrate fresca.
- [x] 1.2 Modelo `CustomerProvider` + enum `CustomerPricingMode` +
      casts/factory. Verificar unit/factory.
- [x] 1.3 Test R-TEN-05 aislamiento por `company_id`. Verificar Pest.

## 2. Backend

- [x] 2.1 Actions Create/Update (o sync) + FormRequest: modos,
      lista ≥1 en discount, margen obligatorio en margin, clean al
      cambiar radio, no self-customer. Verificar Feature 422/OK.
- [x] 2.2 Policy + rutas Index/Create/Store/Edit/Update (prefijo
      companies/customers). Verificar authz Feature.
- [x] 2.3 V-07: PermissionSeeder `customers.*` + matriz roles.
      Verificar seed/test permisos.
- [x] 2.4 V-08: menú Clientes bajo `empresas`. Verificar visibilidad
      con/sin permiso.
- [x] 2.5 V-20: Auditable configurado. Verificar log en create/update.

## 3. Frontend

- [x] 3.1 Index ServerTable clientes comerciales. Verificar carga.
- [x] 3.2 Create/Edit: picker Company cliente + radio modalidad +
      lista % / margen. Verificar source + i18n es/en/ca.
- [x] 3.3 form-layout-polish en campos %. Verificar maquetación.

## 4. Docs + cierre

- [x] 4.1 `Admin.md` + `Catalog.md` (roadmap F1–5 + invariantes) +
      `module-map.md` (+ glosario tip si hace falta). Verificar texto.
- [x] 4.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- Siguiente explore/brief: **Fase 2** (Worksite defaults + tests
  acumulativos F1+F2).
- E2E 40: no aplica.
