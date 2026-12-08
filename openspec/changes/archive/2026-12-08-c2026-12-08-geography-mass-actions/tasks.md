# Tasks

## 1. Backend — Country bulk

- [x] 1.1 Actions `BulkUpdateCountryStatus` + `BulkDeleteCountries` (preflight todo-o-nada reutilizando reglas `DeleteCountry`); verificar Feature: status OK; delete OK; delete bloqueado sin parciales
  - Subtarea: reglas de `DeleteCountry` / `DeleteProvince` extraídas a `ensureDeletable()` público (mismo comportamiento unitario) para el preflight sin duplicarlas.
- [x] 1.2 FormRequests + rutas `countries/bulk-status|bulk-delete` + controller; authz `countries.*`; verificar 403 sin permiso
  - Nota: `settings` es AdminOnly → un no-SA recibe 403 del gate de módulo antes de la Policy; los tests de permiso bulk aíslan `EnsureModuleIsActive` para ejercitar la Policy.

## 2. Backend — Province / Town bulk

- [x] 2.1 Bulk status/delete Province (scope al `country` padre; preflight `DeleteProvince`); verificar Feature nested + todo-o-nada
- [x] 2.2 Bulk status/delete Town (scope al `province` padre); verificar Feature nested
- [x] 2.3 Rutas named + `route:list` coherente R-URL-01 `/admin/settings/...`; verificar nombres

## 3. Frontend — tres Indexes

- [x] 3.1 `Countries/Index`: `massActions` activar/desactivar/eliminar + toast error; verificar smoke/table refresh
  - Verificado con `tsc` (sin errores en el fichero), ESLint, `npm run build` y Feature Index. Smoke visual en navegador no realizado (requiere login); E2E N/A.
- [x] 3.2 `Provinces/Index` + `Towns/Index` igual; verificar mass en nested
- [x] 3.3 i18n claves flash/confirm si faltan; verificar keys es/en
  - Añadidas en es/en/ca (A–Z): `paises_*`, `provincias_*`, `poblaciones_*` (activados/desactivados/eliminados), `confirmar_eliminar_{paises,provincias,poblaciones}_masivo`, `eliminacion_masiva_bloqueada` (nombre de la fila bloqueante + motivo unitario). `I18nJsonTest` verde.

## 4. Cierre

- [x] 4.1 Suite Country/Province/Town (bulk) verde; Pint dirty + PHPStan tocados; `openspec validate c2026-12-08-geography-mass-actions`
  - Preexistentes ajenos al change (no tocados): `CountryTest` «usuario con countries.view abre el Index» y `GeographyCatalogTest` «options acepta usuarios con countries.view» dan 403 porque `settings` es AdminOnly.

## Correcciones 20 (post-25 + smoke Luis)

- [x] Diagnóstico mass «desactivar» países: persistencia OK (`BulkUpdateCountryStatus` → Inactive). La sensación de fallo viene de selección **solo página cargada** + `ActiveFirstOrder` (tras desactivar, la página 1 se rellena con otros Active no seleccionados). Sin select-all server-side (design).
- [x] Feedback flash con `:count` en activate/deactivate (Country/Province/Town); comentario UI selección=página; toast `onError` ya cubría max:100.
- [x] Pest regresión: subconjunto Inactive + no tocados Active + table JSON `status: inactive`; max 101 → 422; Index `countries.view` con `withoutMiddleware(EnsureModuleIsActive)`; bulk-delete bloqueado por `vatTypes`.

## Workflow follow-up

- Revisión Luis → `/opsx-apply` → 25 → 30 archive.
- E2E 40: N/A.
- Mass en otros catálogos Admin: fuera de alcance.
