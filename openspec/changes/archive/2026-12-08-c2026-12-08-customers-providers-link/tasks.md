# Tasks

## 1. Datos — tutela + flags CP

- [x] 1.1 Migración `companies.tutored_by_company_id` (+ índice/FK); verificar migrate
- [x] 1.2 Migración `customer_providers.b2b` / `b2c` (defaults circuito); verificar migrate + factory
- [x] 1.3 Model Company/CP + glosario tutela / b2b-b2c / Proveedores; verificar glossary.md

## 2. Backend — alta tutelada + vínculo

- [x] 2.1 Action `CreateTutoredCompany` (sin account/roles tenant pleno); verificar sin `company_accounts`
- [x] 2.2 Action(s) link cliente/proveedor + checkbox inverso en TX; NIF duplicado bloquea; verificar Feature dual row + b2b/b2c
- [x] 2.3 Create cliente sin pricing en Request; default `pricing_mode=none`; soft delete destroy si falta; verificar Create/Feature
- [x] 2.4 R-TEN-05 clientes (`provider_id`) y proveedores (`customer_id`); verificar tests aislamiento

## 3. Providers — menú y CRUD shell (V-07/V-08)

- [x] 3.1 RealignMenuCatalog + Functionality `providers` + permisos + href; orden tras customers; verificar menú/test
- [x] 3.2 Routes/Controller/Policy Index table Create Edit destroy providers; verificar route:list + Feature Index
- [x] 3.3 Test V-07/V-08 providers; verificar 403 sin permiso y entrada menú

## 4. Frontend Create XOR + Edit General

- [x] 4.1 Create cliente 2 columnas + XOR + checkbox + i18n; sin pricing; verificar UI/Feature — Nota: `CompanyStatus` no tiene Active/Inactive (Draft/Active/Closed); opciones/exists = Active + Draft (excluye Closed), NIF obligatorio
- [x] 4.2 Create proveedor simétrico; verificar Feature
- [x] 4.3 Edit cliente/proveedor `RecordEditLayout` solo tab General + redirect post-create; verificar Inertia

## 5. Docs + cierre

- [x] 5.1 Admin.md + module-map; backlog claim/notif/`*`/pricing Edit/CC; verificar docs
- [x] 5.2 Suite filtrada CustomerProvider + Providers + tutela verde; Pint + PHPStan; `openspec validate c2026-12-08-customers-providers-link`

## Correcciones 20 (UI Create)

- [x] Texto intro en card Create (cliente/proveedor) + i18n es/en/ca.
- [x] Opciones: `whereKeyNot(sesión)` obligatorio; label con NIF; test Create no incluye company de sesión.

## Workflow follow-up

- Revisión Luis → `/opsx-apply` → 25 → 30 archive.
- E2E 40: N/A.
- Siguientes: pricing en General, `*` tutela, claim, notificaciones, CC en ficha.
