# Acta 30-testing — `c2026-12-30-inventory-lots-crud`

Fecha: 2026-12-31 · Rol: 30-testing  
Rama: `c2026-12-30-inventory-lots-crud` (HEAD `a39eed8` + apply del change, sin commit)  
App local: `http://laravel13_erp.test` · BD `laravel13_erp` · `APP_ENV=local`  
Usuario de recorrido: `admin@erp.com` · empresa de sesión **ACME, S.A.** (id 3)

Gate C: OK con condición pre-archive (recorrido §9.4 + documentar salvedades).  
25: APPROVED WITH OBSERVATIONS. Gate B: OK para el alcance de Lotes.  
E2E §4: N/A (design). 30 no escribe `tests/Browser/`.

## 1. Recorrido manual DoD §9.4

Navegador real (MCP `cursor-ide-browser`). Un screenshot no sustituye el flujo: se recorrió login, menú, CRUD y puesto, comprobando comportamiento.

Capturas de apoyo (fuera del repo):  
`C:\Users\Luis\AppData\Roaming\Cursor\browser-screenshots\lots-30-*.png`

Datos de desarrollo usados: productos `cosa` (51), `Tmp hist 30` (53), `PRODUCTO CON LOTES` (54); lotes `1` y `A-0001` de `cosa`; almacén `Tmp bins 20` (store 6) con celdas `PCK-*`. El almacén Principal tenía mapa y 0 celdas; no se usó para la entrada.

No se ejecutó `migrate:fresh` ni ningún reset de `laravel13_erp`.

### Pasos y resultado

| # | Paso | URL / acción | Observado | Resultado |
|---|---|---|---|---|
| 1 | Login + empresa activa | `GET /login` → sesión ACME, S.A. | Entra al ERP; selector de empresa muestra ACME, S.A. | OK |
| 2 | Menú Lotes tras Inventario | Expandir Stocks | Ítems: Almacenes, Inventario, Lotes (en ese orden) | OK |
| 3 | Index Lotes | `GET /admin/stocks/lots` | ServerTable de productos con `batch_management`: cosa (2), PRODUCTO CON LOTES (2), Tmp hist 30 (0). Total 3. Captura `lots-30-index.png` | OK |
| 4 | Sublíneas | Desplegar `cosa` | Columnas Código, Fecha, Saldo, Ubicaciones, Acciones. Lote `1` saldo 8,000 en Tmp bins 20; `A-0001` saldo 0,000 con Ver/Eliminar. Captura `lots-30-sublines.png` | OK |
| 5 | Código `1` reservado | Create, código `1` | Mensaje visible: «El código de lote 1 está reservado.» Captura `lots-30-create-code-1.png` | OK |
| 6 | Alta de lote vacío | Create producto Tmp hist 30, código `WALK-30` | Redirect Index; sublínea `WALK-30` fecha 31/12/2026, saldo 0,000, sin ubicaciones. Captura `lots-30-walk30-empty.png` | OK |
| 7 | Ver = histórico | Histórico de `WALK-30` | Título «Histórico del lote WALK-30»; tabla vacía (alta sin kardex). Captura `lots-30-history-walk30.png` | OK |
| 8 | Delete lote vacío | Eliminar `WALK-30` | Flash «Lote eliminado»; desaparece del listado | OK |
| 9 | Delete lote con saldo ≠ 0 | Lote `1` de `cosa` (saldo 8,000) | La UI no ofrece Eliminar en la sublínea. Forzando DELETE Inertia, error visible: «No se puede eliminar un lote con saldo distinto de cero en algún almacén.» Capturas `lots-30-cosa-saldo.png`, `lots-30-delete-rejected.png` | OK |
| 10 | Puesto flag on | Puesto de `cosa` (`batch_management` on), EM | Campo **Lote \***; selector «Elegir lote». Capturas `lots-30-puesto-cosa.png`, `lots-30-puesto-selector-lote.png` | OK |
| 11 | Entrada sobre lote | EM 3,000, almacén Tmp bins 20, celda PCK-A-03-02-B, lote A-0001 | Flash «Movimiento de stock apuntado»; últimos movimientos muestran 3,000 | OK |
| 12 | Histórico y saldo tras entrada | Ver `A-0001` de `cosa`; Index | Histórico: 31/12/2026, Tmp bins 20, Entrada manual, 3.000 / 3.000, celda PCK-A-03-02-B. Index: `A-0001` saldo 3,000, ubicación Tmp bins 20 (3,000), sin Eliminar. Capturas `lots-30-history-a0001.png`, `lots-30-a0001-saldo.png` | OK |
| 13 | Puesto flag off | Producto Tmp hist 30 con `batch_management` apagado | Formulario de entrada sin campo Lote. Captura `lots-30-puesto-flag-off.png` | OK |
| 14 | Restaurar dato de prueba | Edit producto 53 | `batch_management` vuelto a `true` (UI y BD) | OK |

Este change no tiene Edit: el código de lote no se modifica. El ciclo cubierto es crear → listar → ver → borrar, más el puesto.

### Incidencias del recorrido

- Sidebar colapsado: hubo que pulsar «Expandir menú» para ver Stocks.
- DELETE de lote con saldo: un fetch sin CSRF dio 419; se rehízo con cabeceras Inertia y se comprobó el error en el Index.
- Create con código `1` se validó sobre Tmp hist 30; el alta `WALK-30` usó el mismo producto y luego se borró.
- Flag de Tmp hist 30 se apagó solo para el paso 13 y se restauró.

### Dictamen §9.4

**OK.** El flujo principal se recorrió en navegador y el comportamiento coincide con specs/design (CRUD sin Edit, código `1` reservado, lote vacío, delete solo si saldo 0, puesto con/sin flag, entrada sobre lote).

## 2. Contraste diff vs specs/design

Promesas cubiertas por el apply:

- Functionality `lots` bajo `stocks`; menú tras Inventario; URIs `/admin/stocks/lots*` con `module:stocks` (R-URL-01).
- Index por producto con sublíneas; Ver = histórico `lots.viewAny`; Delete solo vacío; sin rutas Edit/Update; `LotPolicy` sin `update`.
- Alta de lote vacío; código CI; `1` reservado; restore de soft-deleted.
- Puesto: flag on pide lote en entrada; flag off no pide; salida/traspaso `lot_id` opcional, si no FIFO.
- Ficha Inventory, glossary y module-map actualizados. i18n es/en/ca.

Sin discrepancias silenciosas de regla de negocio. Sin Edit colado. `AGENTS.md` y `.opencode/` son ajenos al change y no se tocan.

## 3. Mínimos playbook §7

| Mínimo | Evidencia |
|---|---|
| Feature CRUD + validación | `LotCrudTest` (33) |
| 403 sin permiso en cada ruta | Index/table/create/store/destroy/history/sublíneas |
| R-TEN-05 | Index de A no lista B; histórico/delete de lote ajeno 404; mismo código en otra company no colisiona |
| V-21 | `V-21 bloquea Lotes si stocks está apagado` |
| Transiciones de estado | N/A: `Lot` no tiene ciclo de estados |
| Vinculaciones V-01 / V-07 / V-08 / V-21 | Entrada sobre lote + StockTotal; permisos/menú; V-21 |
| Arquitectura global | Ver salvedad baseline §5 |

## 4. Endurecimiento 30

Huecos que Gate C pidió verificar:

- Duplicado exacto `L-1` y case `l-1`: ya en `LotCrudTest` (`assertSessionHasErrors('code')`).
- FIFO HTTP con flag on sin `lot_id`: el test «salida con lot_id…; sin lot_id sigue FIFO» no hacía POST FIFO; `LotTest` cubría Action con flag off. Se añadieron:
  - `salida HTTP flag on sin lot_id reparte FIFO`
  - `traspaso HTTP flag on sin lot_id hereda FIFO 6+4`  
  en `tests/Feature/Inventory/LotMovementTest.php`. Ambos verdes.

No se amplió alcance ni se cambió código de producción.

## 5. Tests, calidad y baseline ajeno

| Comando | Resultado |
|---|---|
| `LotCrudTest` + `LotMovementTest` | 53 passed (33+20), incluye FIFO HTTP |
| Inventory + ProductStockFlags + AdminUriPrefix + I18nJson + PlatformRoles | 400 passed (antes de los 2 tests FIFO HTTP; re-ejecución de Lotes posterior en verde) |
| Architecture + CompanyRoles + PlatformRoles | 49 passed, 6 failed — baseline ajeno |
| Suite completa `artisan test --compact` (equivalente a `composer test` con PHP de Laragon) | 1761 tests, 1529 passed, 142 failed — **ningún fallo en Inventory/Lots/Catalog flags** |
| `pint --dirty` | passed |
| `phpstan analyse` | 0 errores |
| `openspec validate c2026-12-30-inventory-lots-crud` | válido |
| `openspec validate --all` | 139 passed, 1 failed: `contents-help` (spec superseded sin requirements; ajeno) |

Fallos baseline confirmados ajenos a Lotes (no se “arreglan” aquí):

1. `ArchitectureTest`: `env` en `CatalogConstructionDemoSeeder`; modelos sin `BelongsToCompany`; controllers Admin con facade `DB`.
2. `EntityCompletenessTest`: artefactos ausentes en entidades Admin/Catalog/Calendar ajenas. El caso `Lot` no aparece en la lista de ausentes.
3. `CompanyRolesTest`: 403 al crear company. A04 queda respaldado por `PlatformRolesTest` (guest 0 permisos; re-ejecutado 25/25).
4. Suite completa: 128 fallos `Feature/Admin` (mayoría 403). Diagnóstico puntual: `settings` es **AdminOnly**; un actor no SA con `banks.view` recibe 403 porque `ModuleActivationChecker::isActive('settings')` es false. Super Admin sí abre el Index. El apply de Lotes no toca el nivel de `settings`. `CompanyDirectoryTest` usa slug `empresas` frente al catálogo `companies`. Deuda Admin preexistente; fuera de alcance.
5. `Feature/Console/ModuleAuditTest`: exit 1 en dry-run; ajeno.
6. `tests/Browser/Auth/*`: 8 assertion error en este entorno. E2E §4 de este change es N/A; 30 no escribe Browser.

`composer test` no está en PATH de Cursor (`php` ausente); se ejecutó `& php.exe artisan test --compact` con el binario de Laragon. `npm run typecheck` / `lint` mantienen deuda preexistente en pantallas ajenas (Gate C); no se reabre en 30.

## 6. Observaciones 25 (documentadas, sin implementar)

- **MEDIUM** N+1 en sublíneas (`LotController::productLots` + `LotBalance`): rendimiento, no corrección.
- **MEDIUM** D8/locations vs almacén soft-deleted: `LotBalance::isEmpty` y `locations` pueden divergir; el borrado sigue bloqueado (lado seguro).
- **MEDIUM** duplicación de filtros `historyTable` entre `LotController` e `InventoryController`.
- **LOW** filtro de cabecera `lots_count` no declarado en `LotTableRequest`; Select de lote no vuelve a vacío; prop `can` del histórico no declarada en `History.tsx`; hrefs hardcodeados; Create fuera de `RecordEditLayout` + RHF/zod.
- **Riesgos MEDIUM** unique SQLite case-sensitive (CI MySQL cubre `LOWER(code)`); lock de `DeleteLot` vs FIFO; `DeleteStore` con saldo de lote.

Candidatos a change futuro: patrones de lote, renombrar código/`1`, caducidad/FEFO, OT, series, columna lote en histórico de producto, atajo de sublínea al puesto, y la deuda 25 anterior.

## 7. DoD playbook §9

| Punto | Estado |
|---|---|
| 1. Checklists §3–§8 | OK — tasks 1–6 `[x]`; ficha, glossary, module-map |
| 2. Suite verde | OK con salvedad baseline documentada (§5) |
| 3. PHPStan y Pint | OK |
| 4. Recorrido manual | **OK** — este acta §1 |
| 5. i18n es/en/ca | OK — `I18nJsonTest` + claves de Lotes/puesto |
| 6. Ficha y module-map | OK |
| 7. Archive OpenSpec | OK — ver §8 |

## 8. Cierre

- Specs sincronizadas a `openspec/specs/`: nueva `inventory-lots`; modificadas `inventory-stock-lots`, `inventory-stock-movements`, `inventory-stock-entry`, `inventory-stock-history`, `stocks-module`, `catalogue-product-stock-flags`.
- Change archivado en `openspec/changes/archive/2026-12-31-c2026-12-30-inventory-lots-crud/`.
- Sin commit, merge ni push (Luis no lo pidió). `AGENTS.md` y `.opencode/` intactos y fuera del archive.
- Dictamen 30: **archivado**, con salvedades baseline documentadas.
