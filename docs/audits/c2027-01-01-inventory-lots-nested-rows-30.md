# Acta 30-testing — `c2027-01-01-inventory-lots-nested-rows`

Fecha: 2027-01-01 · Rol: 30-testing  
Rama: `c2027-01-01-inventory-lots-nested-rows` (HEAD `13283f0` + apply del change, sin commit)  
App local: `http://laravel13_erp.test` · BD `laravel13_erp` · `APP_ENV=local`  
Usuario de recorrido: `admin@erp.com` · empresa de sesión **ACME, S.A.**

Gate C: OK CON CONDICIONES (recorrido §9.4, cerrar task 5.3, archive).  
25: APPROVED WITH OBSERVATIONS. Gate A: OK (ronda 2). Gate B: OK.  
E2E §4: N/A (design D7). 30 no escribe `tests/Browser/`.

## 1. Recorrido manual DoD §9.4

Navegador real (MCP `cursor-ide-browser`). Se recorrió el flujo principal de
sublíneas anidadas, no una captura aislada.

Datos de desarrollo: productos `cosa`, `PRODUCTO CON LOTES`, `Tmp hist 30`.
No se ejecutó `migrate:fresh` ni ningún reset de `laravel13_erp`.

### Pasos y resultado

| # | Paso | Observado | Resultado |
|---|---|---|---|
| 1 | Login + empresa ACME, S.A. | Entra al ERP; menú Stocks → Lotes | OK |
| 2 | Index Lotes | ServerTable de 3 productos; chevron «Ver lotes»; sin bloque HTML bajo el paginador | OK |
| 3 | Clic en fila padre | No despliega ni oculta sublíneas | OK |
| 4 | Chevron de `cosa` | Cargando…; sublíneas dentro de la tabla; fondo `rgb(230,246,242)` = `#E6F6F2`; sin filtros ni paginador en la hija | OK |
| 5 | Clic en fila expandida y en celda anidada | El producto sigue abierto | OK |
| 6 | Acordeón: abrir otro producto | Se cierra el primero y se abre el segundo | OK |
| 7 | Reabrir el mismo chevron | Sublíneas ocultas | OK |
| 8 | Producto vacío `Tmp hist 30` | Aviso «Este producto aún no tiene lotes.» dentro de la fila | OK |
| 9 | Filtro de cabecera Producto | Cierra el acordeón | OK |
| 10 | Ordenar por Lotes (hallazgo 30) | Tras el fix, cierra acordeón: 0 holders, chevrons cerrados | OK |
| 11 | Cambiar tamaño de página 10→25 | Cierra el acordeón | OK |
| 12 | Alta lote vacío `WALK-NR-30` en Tmp hist 30 | Redirect Index; `lots_count` pasa a 1 | OK |
| 13 | Ver = histórico | `/admin/stocks/lots/7/history`; título «Histórico del lote WALK-NR-30» | OK |
| 14 | Eliminar con producto abierto | ConfirmDialog del Index muestra `WALK-NR-30`; tras confirmar, el producto **sigue abierto**, `lots_count` = 0 y aviso vacío. Valida el riesgo residual 25 de `router.delete` + `preserveState` + `reloadNonce` | OK |
| 15 | Restaurar page size | Queda en 25 | OK |

Lotes demo con saldo (`cosa`, `PRODUCTO CON LOTES`) no se borraron. El lote de prueba `WALK-NR-30` se eliminó al final.

### Hallazgo del recorrido y fix mínimo

Al ordenar por Lotes (y al cambiar tamaño de página) el producto seguía
desplegado con tabla hija vacía (solo cabeceras). Causa: `dataProcessed`
llamaba `closeNested(false)`, que limpiaba estado interno sin `row.reformat()`,
dejando chevron abierto y holder vacío. El test de fuente exigía
`closeNested(false)` y ocultaba el bug.

1. Se endureció `ServerTableNestedRowsTest`: exige `closeNestedRef.current(true)`
   en cambio de consulta y `!stillOnPage`, y prohíbe `closeNestedRef.current(false)`.
2. El test falló contra el código previo.
3. Fix mínimo en `ServerTable.tsx`: `closeNestedRef.current(true)` en ambos
   caminos de `dataProcessed`.
4. NestedRows+LotCrud: 43 passed, 579 assertions. Re-verificado en navegador
   (pasos 10–11).

### Dictamen §9.4

**OK.** El flujo coincide con specs/design (acordeón, chevron, vacío, color,
cierre por consulta, Ver/Eliminar, recarga tras delete sin remontar).

## 2. Contraste diff vs specs/design

Promesas cubiertas:

- Sublíneas dentro del mismo ServerTable (Nested Tables: `rowFormatter` +
  Tabulator hija). Sin Data Tree. R-FE-07: solo `ServerTable` instancia Tabulator.
- Opción opt-in `nestedRows` (`load`, `columns`, `rowActions?`, `emptyLabelKey`,
  `expandLabelKey`, `accordion?` default true, `reloadNonce?`). Sin la prop,
  listado plano.
- Hija local: sin paginación, toolbar, persistencia ni export. Lotes no declara
  filtros en columnas hijas.
- Acordeón de un producto; disparo solo por chevron; vacío con `lotes_sin_lotes`;
  fondo `#E6F6F2` en `tabulator-erp.css`.
- Cierre D5: mismo chevron, otro padre, página/filtro/orden/tamaño. No cierra
  por holder, fila padre ni `reloadNonce`.
- JSON padre sin colección `lots`. Endpoint actual de sublíneas. 8 rutas
  `/admin/stocks/lots*` (R-URL-01). V-21 y R-TEN-05 en Feature existentes.
- Delete: ConfirmDialog del Index; Eliminar hija sin `confirm`; doble
  `reloadNonce`; sin `key={refreshKey}`.
- Docs: `frontend.md` §3.8 y catálogo §4; ficha Inventory (decisión 19);
  glosario `nestedRows`; `module-map.md`.

Sin discrepancias silenciosas de regla de negocio. Sin rutas, migraciones ni
permisos nuevos. El MEDIUM de 25 (`nestedColumnDefinitions` no fuerza
`headerFilter: false`) queda como deuda aceptada por Gate C; Lotes no declara
filtros hijos. El LOW de altura (`normalizeHeight` + CSS `:has`) está aceptado.

## 3. Mínimos playbook §7

| Mínimo | Evidencia |
|---|---|
| Feature CRUD + validación | `LotCrudTest` (contrato Index adaptado + CRUD existente) |
| 403 sin permiso en cada ruta | Index/table/create/store/destroy/history/sublíneas en `LotCrudTest` |
| R-TEN-05 | Index de A no lista B; sublíneas 404 de producto ajeno |
| V-21 | `V-21 bloquea Lotes si stocks está apagado` |
| Transiciones de estado | N/A: `Lot` no tiene ciclo de estados |
| Vinculaciones | Solo V-21 aplica en este corte; cubierto |
| Arquitectura global | `KernelInvariantsTest`, `AdminUriPrefixTest`, `I18nJsonTest`, `ServerTableEndpointPrefixTest` verdes en el foco. Suite arch completa: 5 fallos baseline ajenos (`ArchitectureTest` / `EntityCompletenessTest`) |

## 4. Endurecimiento 30

- `tests/Feature/Admin/ServerTableNestedRowsTest.php`: el test de cierre por
  consulta exige `closeNested(true)` y `reformat` vía D5.
- `resources/js/Components/Table/ServerTable.tsx`: fix mínimo de `dataProcessed`.
- Tras el fix: `npm run build` para servir el bundle; recorrido revalidado.

No se amplió alcance. No se implementó el saneado de `headerFilter` en hijas
(deuda Gate C / change futuro).

## 5. Tests, calidad y baseline ajeno

PHP 8.3 de Laragon. Tests SQLite `:memory:` + `RefreshDatabase`.

| Comando | Resultado |
|---|---|
| NestedRows + LotCrud (post-fix y post-ficha) | **43 passed**, 579 assertions |
| Foco change + LotTest + LotMovement + StoresModuleAccess + TableFilters + I18n + ServerTableEndpoint + AdminUri + KernelInvariants + ModuleTableReference + ServerTableSmoke | 156 tests, **153 passed**, 1178 assertions; 2 failed + 1 error = baseline `ModuleTableReferenceTest` / `ServerTableSmokeTest` |
| Suite completa `pest --compact` con `-d memory_limit=2G` | 1771 tests, 1539 passed, 10518 assertions, 142 failed + 90 errors — **ningún fallo en Inventory/Lots ni NestedRows** |
| `pint --dirty` | passed |
| `phpstan analyse` | 0 errores |
| `openspec validate c2027-01-01-inventory-lots-nested-rows --strict` | válido (antes del archive) |
| `openspec validate --specs` | 138 passed, 1 failed: `contents-help` (ajeno, igual que el acta 30 de lots-crud) |
| `npm run typecheck` | Falla solo por deuda baseline ajena; 0 errores en ServerTable / Lots/Index |
| `npm run lint` | 29 problemas baseline; Lots/Index 0; ServerTable solo 2 `react-hooks/refs` (961, 1082) ya en HEAD |
| `php artisan route:list --path=stocks/lots` | 8 rutas, sin nuevas |

Primer `artisan test --compact` con `-d memory_limit=2G` abortó: el proceso
hijo de Pest no heredó el límite y agotó 512M. La suite válida es la de
`pest` lanzado con 2G.

Fallos baseline ajenos (no se arreglan aquí):

1. Feature/Admin: mayoría 403 / slug `configuracion` / `CompanyUsersBulkTest`.
2. Architecture: `ArchitectureTest` (`env` en seeder Catalog; modelos Admin sin
   `BelongsToCompany`; controllers Admin con facade `DB`); `EntityCompletenessTest`.
3. `tests/Browser/Auth/*`: 8 assertion error + Playwright outdated + unique
   `functionalities.slug`. E2E §4 de este change es N/A.
4. `Feature/Auth/OnboardCompanyTest` y `Feature/Console/ModuleAuditTest`.

## 6. Observaciones 25 / Gate C (documentadas)

- **MEDIUM** `nestedColumnDefinitions` no fuerza `headerFilter: false`. Deuda
  del wrapper opt-in para el siguiente consumidor. No bloquea: Lotes no declara
  filtros hijos.
- **LOW** Task 5.3: cerrada en este acta con nota de suites y baseline.
- **LOW** Altura del holder vía `normalizeHeight` + CSS `:has`.
- **LOW** Aserciones UI por lectura de fuente (E2E N/A).
- **LOW** Riesgo `router.delete` + `preserveState`: **cerrado** en el recorrido
  §9.4 (paso 14).

Candidato a change futuro: endurecer `nestedRows` para sanear filtros de
cabecera en columnas hijas.

## 7. DoD playbook §9

| Punto | Estado |
|---|---|
| 1. Checklists §3–§8 | OK — tasks 1.1–5.5 `[x]`; ficha, glossary, module-map. Change de UI sin capas nuevas. |
| 2. Suite verde | OK con salvedad baseline documentada (§5) |
| 3. PHPStan y Pint | OK |
| 4. Recorrido manual | **OK** — este acta §1 |
| 5. i18n es/en/ca | OK — claves `lotes_desplegar`, `lotes_sin_lotes`, `cargando`, `error_carga`; `I18nJsonTest` |
| 6. Ficha y module-map | OK — ficha «como quedó» (sublíneas anidadas, archivado) |
| 7. Archive OpenSpec | OK — ver §8 |

## 8. Cierre

- Specs sincronizadas a `openspec/specs/`: modificada `inventory-lots`
  (listado anidado + acordeón + fondo + cierre/recarga); modificada
  `server-table-reference` (opción `nestedRows`, Nested Tables, hija no
  paginada, norma frontend).
- Change archivado en
  `openspec/changes/archive/2027-01-01-c2027-01-01-inventory-lots-nested-rows/`.
- Sin commit, merge ni push. Sin reset de `laravel13_erp`.
- Dictamen 30: **archivado**, con salvedades baseline documentadas.
