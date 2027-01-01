# Gate C — Revisión de cierre — `c2027-01-01-inventory-lots-nested-rows`

- **Dictamen:** **OK CON CONDICIONES**
- **Fecha:** 2027-01-01
- **Rama:** `c2027-01-01-inventory-lots-nested-rows`
- **Revisor:** Test Architecture (Gate C, OpenCode, solo lectura)

## Entradas verificadas

- `docs/audits/c2027-01-01-inventory-lots-nested-rows-gate-a.md` — dictamen **OK** (ronda 2).
- `docs/tests/c2027-01-01-inventory-lots-nested-rows.md` — matriz con **Registro Gate B relleno** (fecha 2027-01-01, dictamen OK, suites y baseline ajeno documentados).
- `docs/audits/c2027-01-01-inventory-lots-nested-rows-25.md` — **APPROVED WITH OBSERVATIONS** (Spec Compliance WARN, Design Compliance WARN, ERP/Performance/Security PASS; sin CRITICAL ni HIGH).
- `docs/prompts/c2027-01-01-inventory-lots-nested-rows.md`, `openspec/changes/c2027-01-01-inventory-lots-nested-rows/` (`proposal.md`, `design.md`, `specs/inventory-lots/spec.md`, `specs/server-table-reference/spec.md`, `tasks.md`).
- `AGENTS.md` y `docs/standards/module-playbook.md` §9.
- Código y tests del change: `resources/js/Components/Table/ServerTable.tsx`, `resources/js/Pages/Inventory/Lots/Index.tsx`, `resources/css/tabulator-erp.css`, `tests/Feature/Admin/ServerTableNestedRowsTest.php`, `tests/Feature/Inventory/LotCrudTest.php`; docs `frontend.md`, ficha `Inventory.md`, `glossary.md`, `module-map.md`.

## Verificación de `tasks.md` y matriz

- Tasks 1.1–4.3, 5.1, 5.2, 5.4 y 5.5 con evidencia en código/docs/tests. **Task 5.3 permanece sin casilla marcada** (`tasks.md` línea 132), con nota explícita de 20 y registro Gate B: las suites del change están verdes y el fallo de `ModuleTableReferenceTest` es baseline ajeno. Se acepta como **excepción documentada no bloqueante**; 30 debe dejarla cerrada al archivar.
- Matriz `docs/tests/<change>.md`: casos P0/P1 cubiertos por tests reales, sin relajar aserciones:
  - Contrato `nestedRows` (A01–A06), Nested Tables/`rowFormatter`/`new Tabulator`/sin `dataTree` (B01–B09), Acciones/chevron/ancho/acciones hijas (C01–C07), acordeón/cierre/`reloadNonce` (D01–D12), carga/vacío/error (E01–E05), Index de Lotes y camino único de borrado (F01–F10), contrato JSON/tenancy/V-21/rutas (G01–G07), i18n (H01–H02), CSS `#E6F6F2` (I01–I03), docs/norma (J01–J03) y regresiones de listados planos (K01–K06).
  - `tests/Feature/Admin/ServerTableNestedRowsTest.php` (11 tests de fuente/contrato) y `tests/Feature/Inventory/LotCrudTest.php` (32 tests, incl. Index adaptado y Features HTTP de Lotes/tenancy/V-21).
  - Feature/integración existentes de contrato JSON de sublíneas, 404 tenant/trashed/sin flag, 403 sin `lots.view`, V-21, `AdminUriPrefixTest`, `ServerTableEndpointPrefixTest` e `I18nJsonTest` en verde.
- **E2E:** `design.md` D7 declara **N/A**; no hay tasks de 40 ni `tests/Browser/` asociados. No hay nada que devolver a 40.

## Evidencia de tests y calidad (re-ejecutado en Gate C)

PHP 8.3 de Laragon (`C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`); tests sobre SQLite `:memory:` + `RefreshDatabase`; sin reset de BD de desarrollo.

| Comando | Resultado |
|---|---|
| `php artisan test tests/Feature/Admin/ServerTableNestedRowsTest.php tests/Feature/Inventory/LotCrudTest.php --compact` | **43 passed**, 578 assertions (Gate B registró 573; los cambios posteriores de tests/código siguen en verde) |
| `php artisan test tests/Feature/Inventory/LotTest.php tests/Feature/Inventory/LotMovementTest.php tests/Feature/Inventory/StoresModuleAccessTest.php tests/Unit/Components/TableFiltersChannelTest.php tests/Architecture/I18nJsonTest.php tests/Architecture/ServerTableEndpointPrefixTest.php tests/Architecture/AdminUriPrefixTest.php --compact` | **82 passed**, 431 assertions |
| `php artisan test tests/Feature/Admin/ModuleTableReferenceTest.php tests/Feature/Admin/ServerTableSmokeTest.php --compact` | 20 passed, **2 failed + 1 error baseline ajenos** (slug `configuracion` ausente en `AdminCatalogSeeder`; 422 vs redirect en status inválido). No toca ficheros del change |
| `npx openspec validate c2027-01-01-inventory-lots-nested-rows --strict` | **Change ... is valid** (`php artisan openspec` no está definido como comando artisan) |
| `php vendor/bin/pint --test` | **passed** |
| `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G` | **passed**, 0 errores |
| `npm run build` | **exit 0** (`✓ built`) |
| `npm run typecheck` | Falla solo por deuda baseline en páginas ajenas (`CommercialLinkWorksitesPanel`, `DelegationLinkedWorkplacesTable`, `Gallery/Index`, `Worksites/Index`, `Stores/Index`); **0 errores** en `ServerTable.tsx` y `Lots/Index.tsx` |
| `npm run lint` | 29 problemas baseline (27 errores, 2 warnings); **0 en `Lots/Index.tsx`**; en `ServerTable.tsx` persisten los 2 `react-hooks/refs` (líneas 961 y 1082) ya presentes en HEAD |
| `php artisan route:list --path=stocks/lots` | 8 rutas, mismas que antes; sin rutas nuevas (R-URL-01) |

**Separación de fallos:** todos los fallos observados en `typecheck`, `lint` y los tests backend ajenos son deuda baseline preexistente fuera del diff del change (`git diff --name-only` solo toca docs, `ServerTable.tsx`, `Lots/Index.tsx`, `tabulator-erp.css`, `LotCrudTest.php` + nuevo test). No hay fallos propios del change.

## Disposición de las observaciones de 25

| Observación 25 | Severidad | Disposición Gate C |
|---|---|---|
| Columnas hijas pueden heredar `headerFilter` (`nestedColumnDefinitions` no fuerza `headerFilter: false`) | MEDIUM (deuda/riesgo) | **Aceptada como deuda documentada**. Lotes no declara filtros en hijas, por lo que el scenario «Hija sin paginación ni toolbar» se cumple en este corte; el endurecimiento del wrapper opt-in queda como deuda para el siguiente consumidor de `nestedRows`. No bloquea archive; candidato a change futuro. |
| Task 5.3 sin marcar (`tasks.md`) | LOW | **Aceptada como excepción documentada**. Evidencia de suites verdes del change y baseline ajeno está en la nota de 20 y en Gate B. Condición administrativa para 30: cerrar la casilla al archivar. |
| Altura del holder vía `normalizeHeight` + CSS `:has`, no vía `reformat` post-montaje | LOW | **Aceptada**. Ajuste de layout documentado; el mecanismo Nested Tables y el acordeón se mantienen y están cubiertos por test de fuente. |
| Aserciones UI por lectura de fuente (E2E §4 N/A) | LOW (technical debt) | **Aceptada** por diseño D7 y matriz. No incumple el corte. |
| Riesgo residual de `router.delete` + `preserveState`/acordeón tras delete | LOW (riesgo) | **Aceptada**. Alineado con D4 y cubierto por tests de fuente; el recorrido manual de 30 (§9.4) lo validará en navegador. |

No hay observaciones CRITICAL/HIGH pendientes ni bloqueos de implementación. No se requiere devolución a 10, 20, 25 ni 40.

## Definition of Done (playbook §9)

| Punto | Estado | Evidencia / nota |
|---|---|---|
| 1. Checklists §3–§8 completas | **Cumple con nota** | Ficha `Inventory.md` actualizada (alcance, checklist V-01..V-21, decisión 19); change de UI sin capas nuevas. Nota administrativa: task 5.3 sin casilla, documentada. |
| 2. `composer test` verde, incluidos tenancy y vinculaciones | **Cumple en alcance** | Suites del change + regresión directa verdes (125 tests, 1009 assertions). Fallos baseline ajenos (`ModuleTableReferenceTest`/`ServerTableSmokeTest`/`CompanyUsersBulkTest`) documentados y fuera del diff. R-TEN-05 y V-21 verdes en `LotCrudTest`/`StoresModuleAccessTest`. |
| 3. PHPStan y Pint verdes | **Cumple** | `pint --test` passed; `phpstan analyse` 0 errores. |
| 4. Recorrido manual del flujo principal en navegador | **Condición para 30** | No es fallo de Gate C; lo ejecuta y registra 30-testing (§9.4). |
| 5. i18n sin claves faltantes en es/en | **Cumple** | Claves de Lotes y `nestedRows` presentes en `es`, `en` y `ca`; `ServerTableNestedRowsTest` (test H01) e `I18nJsonTest` verdes. |
| 6. Ficha del módulo y `module-map.md` al día | **Cumple** | `docs/modules/Inventory.md` (decisión 19, checklist), `glossary.md` (`nestedRows`) y `module-map.md` actualizados y asertados por test J. |
| 7. Change de OpenSpec archivado | **Condición para 30** | Lo hace 30-testing como último acto tras las condiciones anteriores. |

## Condiciones para 30-testing

1. **Recorrido manual en navegador (§9.4)**: abrir/cerrar acordeón en Lotes, cambio de página/filtro/orden/tamaño, estado vacío, carga/error, acciones Ver/Eliminar con ConfirmDialog del Index y recarga del producto abierto tras delete sin remontar el `ServerTable` (incluye validar el riesgo residual de `router.delete` con `preserveState`).
2. **Cierre administrativo de la checklist**: dejar marcada/justificada la task 5.3 en `tasks.md` (su nota ya documenta suites verdes y baseline ajeno) antes de archivar.
3. **Archive**: sincronizar specs si procede y archivar el change con `/opsx-archive` una vez cumplidas 1–2. El MEDIUM de `headerFilter` en columnas hijas queda como deuda técnica aceptada/documentada para un eventual change de endurecimiento de `nestedRows`; no bloquea el archive de este corte.

## Dictamen

**OK CON CONDICIONES.** No hay correcciones bloqueantes ni fallos propios del change. Las suites del change, regresión directa, Pint, PHPStan, build, `openspec validate --strict` y rutas están en verde; E2E es N/A; las observaciones de 25 están aceptadas/documentadas. El siguiente paso es **30-testing en Cursor** con las condiciones indicadas (recorrido manual §9.4, cierre de task 5.3 y archive).
