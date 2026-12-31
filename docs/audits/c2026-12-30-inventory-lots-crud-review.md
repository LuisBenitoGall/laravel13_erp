# Gate C — Revisión de cierre `c2026-12-30-inventory-lots-crud`

Fecha: 2026-12-31 · Revisor: Test Architecture (Gate C)
Rama: `c2026-12-30-inventory-lots-crud` (working tree, sin commit del change)

## Entradas verificadas

- Informe 25 (`APPROVED WITH OBSERVATIONS`): sin CRITICAL ni HIGH; 3 MEDIUM,
  5 LOW y 3 riesgos documentados; el agente 25 no modificó archivos.
- Gate B (`docs/tests/c2026-12-30-inventory-lots-crud.md`): matriz de 91
  casos, huecos P0/P1 cerrados, dictamen OK para el alcance de Lotes.
- `tasks.md`: tareas 1–6 marcadas `[x]`; E2E §4 N/A sin tasks 40.
- Código y tests del working tree (HEAD `a39eed8` + apply del change).

## E2E

- **N/A** confirmado: el design lo declara por ser CRUD; no hay tasks 40 ni
  cambios en `tests/Browser`.

## Matriz y evidencia de tests

- Foco Lotes: `LotCrudTest.php` + `LotMovementTest.php` → **51 passed**.
- Suite final `tests/Feature/Inventory` + `ProductStockFlagsTest`:
  **368 tests, 368 passed, 2331 assertions**.
- Suite amplia con Architecture: **382 tests, 377 passed, 5 failed**; los 5
  fallos son deuda baseline ajena (`ArchitectureTest` x3 y
  `EntityCompletenessTest` x2; artefactos ausentes en entidades ajenas). El
  caso `Lot` de `EntityCompletenessTest` está cubierto sin `UpdateLotRequest`.
- A04: `PlatformRolesTest` verde (guest local con 0 permisos);
  `CompanyRolesTest` falla por baseline ajeno en el POST de creación de
  company (403, ficheros no tocados por Lotes).
- Calidad: `pint --test` OK, `phpstan analyse` 0 errores,
  `openspec validate c2026-12-30-inventory-lots-crud` válido.
  `npm run typecheck` y `npm run lint` mantienen errores/warnings preexistentes
  en pantallas ajenas; ninguno en `Lots/*`, `History.tsx`, `Movements.tsx` ni
  `InventoryMovementForm.tsx`.

## DoD playbook §9 (punto a punto)

| Punto | Estado | Evidencia / salvedad |
|---|---|---|
| 1. Checklists §3–§8 completas | OK | Tasks 1–6 `[x]`; ficha `docs/modules/Inventory.md`, glossary y module-map actualizados |
| 2. `composer test` verde | OK con salvedad documentada | `Inventory` + `ProductStockFlags` 368/368; fallos baseline ajenos en Architecture/EntityCompleteness y `CompanyRolesTest` (no causados por el change) |
| 3. PHPStan y Pint verdes | OK | `pint --test` y `phpstan` limpios |
| 4. Recorrido manual del flujo en navegador | OK (30) | Recorrido 2026-12-31 registrado en `docs/audits/c2026-12-30-inventory-lots-crud-30.md` §1; dictamen §9.4 OK |
| 5. i18n sin claves faltantes es/en/ca | OK | `I18nJsonTest` verde + test de claves usadas por Lotes/puesto en es/en/ca |
| 6. Ficha del módulo y module-map al día | OK | `Inventory.md`, `module-map.md`, `glossary.md` actualizados |
| 7. Change OpenSpec archivado | OK (30) | Specs sincronizadas; archive en `openspec/changes/archive/2026-12-31-c2026-12-30-inventory-lots-crud/`. Evidencia §9.4 en `docs/audits/c2026-12-30-inventory-lots-crud-30.md` |

## Observaciones de 25 y disposición Gate C

No bloquean el alcance; quedan documentadas para 30 / deuda futura sin
ampliar alcance en este change:

- **MEDIUM** D8/locations divergen si el almacén está soft-deleted
  (`LotBalance::isEmpty` vs `locations`): el borrado sigue bloqueado (lado
  seguro); documentar/valorar en change posterior.
- **MEDIUM** N+1 en sublíneas de Lotes (`LotController::productLots` +
  `LotBalance`): rendimiento, no corrección; deuda de optimización.
- **MEDIUM** duplicación de filtros `historyTable` entre `LotController` e
  `InventoryController`: deuda de mantenimiento.
- **LOW** filtro de cabecera `lots_count` no declarado en `LotTableRequest`;
  Select de lote no vuelve a vacío; prop `can` del histórico no declarada en
  `History.tsx`; hrefs hardcodeados; Create fuera de `RecordEditLayout` +
  RHF/zod.
- **Riesgos MEDIUM** unique SQLite case-sensitive (CI MySQL cubre con
  `LOWER(code)`), lock de `DeleteLot` vs FIFO, y `DeleteStore` con saldo de
  lote: aceptados como riesgos documentados por design/25.
- **Huecos de aserción señalados por 25**: duplicado exacto `L-1` vs `l-1` y
  FIFO HTTP con flag on sin `lot_id`. 30 debe verificarlos en endurecimiento
  (el duplicado exacto/case ya está en `LotCrudTest`; el FIFO sin `lot_id`
  está cubierto en `LotTest` a nivel Action, valorar caso HTTP).

## Dictamen Gate C

**OK con condición operativa pre-archive**: el change cumple spec, design,
tenancy, V-21 y matriz; no hay CRITICAL/HIGH ni deuda bloqueante propia.
**30-testing** puede proceder con verificación/endurecimiento mínimo y
`/opsx-archive`, pero **no debe archivar** hasta:

1. Ejecutar y registrar el recorrido manual del flujo principal en navegador
   (DoD §9.4), y
2. Documentar en el acta de 30 las salvedades baseline y las observaciones
   25 (sin ampliar alcance ni cambiar reglas de negocio en el archive).

Sin commit ni archive por parte de Gate C.
