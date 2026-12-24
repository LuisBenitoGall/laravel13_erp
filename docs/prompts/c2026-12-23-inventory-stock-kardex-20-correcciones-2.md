Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-23-inventory-stock-kardex
Origen: re-auditoría 25-architecture-review (**APPROVED WITH
  OBSERVATIONS**) tras el primer apply de correcciones D5 / V-21.
Este apply deja el change **pulcro**: cierra **todos** los LOW
  de ese 25. No hay CRITICAL / HIGH / MEDIUM.
No reabrir CRUD de tipos, semilla, invariantes D6, RecordStock
  D5 (0 / 1 / >1 default), R-TEN-05, rechazo `x`, V-21 ni
  NonGoals (sin UI kardex, sin StockTotal).
Contrato: `openspec/changes/c2026-12-23-inventory-stock-kardex/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
  (D1 naming; D2 Functionality `stock-movements` + URIs
  `/admin/settings/stock-movements*` + acrónimo unique entre no
  borrados; D3 semilla y no borrar sembrados/usados; D4 schema
  `stocks`; D5 unidad base o default; D6 `RecordStock`; D7
  Inventory lee Catalog).
D2 «CRUD como Unidades» fija ServerTable, modal, toggle y delete.
  **No** autoriza clonar el remount `key={tableKey}` ni omitir
  `FormHelpScope`: R-FE-10 y `frontend.md` mandan en este Index.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.

## Contexto

Oleada 6 ya persiste y el 25 de re-auditoría dio por cerrados
HIGH D5, MEDIUM default ambiguo, MEDIUM V-21 y tasks 2–7.

Pest de contraste del re-25:

- `StockTest` 17 passed
- `StockMovementTest` 19 passed
- `StockMovementSignTest` 2 passed
- `ProductStockFlagsTest` 14; `StoreMapContractTest` 4;
  `AdminUriPrefixTest` 3
- PHPStan 0; Pint dirty OK
- `route:list --path=admin/settings/stock-movements` = 6 rutas
- `route:list --path=admin/stocks` sin kardex

Hallazgos a cerrar (todos obligatorios en este apply):

1. **LOW** — R-FE-10: `StockMovements/Index.tsx` remonta
   `<ServerTable>` con `key={tableKey}` tras alta, edición y
   borrado. El toggle ya actualiza la fila. Delete usa
   `router.delete` + redirect; `destroy` solo
   `RedirectResponse`.
2. **LOW** — Modales Create/Edit sin `FormHelpScope`
   (`frontend.md`: envolver el form; Field deriva
   `{scope}.{fieldKey}`).
3. **LOW** — D2: acrónimo unique entre no borrados. Hoy solo
   `StoreStockMovementRequest` (`Rule::unique` +
   `whereNull('deleted_at')`). Migración `stock_movements`
   tiene índice de `acronym`, sin unique. Carrera de dos altas.

Fuera de este apply: rojo preexistente de `EntityCompletenessTest`
ajeno a `Stock` / `StockMovement`. No tocar `Units/Index.tsx` ni
el CRUD de Units. `stocks.updated_by` de Auditable no entra
(R-BD-03).

## Qué hacer

### 1. R-FE-10 in situ (LOW — obligatorio)

Patrón de este repo (Stores Index + `reloadNonce` de
ServerTable). **Prohibido** `key={tableKey}`, `setTableKey`,
`router.reload` y remontar `<ServerTable>`.

En `resources/js/Pages/Admin/StockMovements/Index.tsx`:

- Quitar `tableKey` / `refreshTable` por remount.
- Alta y edición (modales Inertia): en `onSuccess`, incrementar
  `reloadNonce` (`setData` in situ; comentario R-FE-10 en
  `ServerTable.tsx`). Conservar `useForm` + POST/PUT actuales.
- Delete: `deleteJson` de `@/lib/http` a
  `/admin/settings/stock-movements/${id}`; tras OK
  `ctx.removeRow()`. Error: toast. Firma de `onClick` con
  `ctx` como Stores.
- Toggle: dejar el `patchJson` + retorno `{ status }` que ya
  cumple R-FE-10.
- `rowActions` sigue con `useCallback` estable (el propio
  Index ya documenta que recrearlo remonta Tabulator).

En `StockMovementController::destroy`:

- Tras `DeleteStockMovement`, si `$request->wantsJson()` →
  `response()->noContent()` (204), como `StoreController`.
- Request HTML de Feature sigue pudiendo redirigir al Index
  con flash; los tests actuales de delete (sembrado / usado /
  soft delete) no se rompen.

Feature en `StockMovementTest`:

- Fuente del Index: no contiene `tableKey` ni `key={tableKey}`;
  sí `deleteJson`, `removeRow`, `reloadNonce`.
- `deleteJson` de un tipo no sembrado y no usado → 204 y
  soft delete.
- Conservar 403 sin permiso, V-21 Inactive, SA Index, semilla.

Skills al tocar TSX: `inertia-react-development`,
`form-layout-polish`, `modern-web-guidance` (subordinada a
`frontend.md` / ServerTable).

### 2. FormHelpScope en los dos modales (LOW — obligatorio)

En Create y Edit de `StockMovements/Index.tsx`:

- Importar `FormHelpScope` desde `@/Components/Form`.
- Envolver cada `<form>` con
  `<FormHelpScope value="stock-movements">`.
- Conservar `fieldKey` ya presentes (`acronym`, `sign`,
  `name`, `status`).
- Activar `form-layout-polish`: no rediseñar el grid; solo
  el scope y lo que esa skill exija al tocar el form.

No hace falta sembrar HelpTips. El icono solo sale si existe
Help Active.

Feature: la fuente del Index contiene
`FormHelpScope` y `value="stock-movements"` (o
`value={'stock-movements'}`).

### 3. Unique de acrónimo en BD (LOW — obligatorio)

D2: unique entre no borrados. Convención del repo (stores /
tariffs): unique compuesto con `deleted_at`.

- **Nueva** migración aditiva. No reescribir
  `2026_12_23_195244_create_stock_movements_table.php`
  (R-BD-07).
- Unique `(acronym, deleted_at)`, nombre estable p. ej.
  `stock_movements_acronym_deleted_unique`.
- Conservar el `Rule::unique(...)->whereNull('deleted_at')`
  del FormRequest.
- Conservar Feature: acrónimo de un tipo borrado se reutiliza;
  alta duplicada viva → error de sesión `acronym`.
- `CreateStockMovement` sigue siendo la Action de alta. Si
  el unique de BD salta en carrera, no dejes un 500: traduce
  a `ValidationException` en `acronym` (mismo mensaje de
  unique de Laravel / clave ya usada en el form).
- Tests: sqlite `:memory:` + `RefreshDatabase`. No
  `migrate:fresh` sobre `laravel13_erp`. En local sí puedes
  `php artisan migrate` (forward) para alinear MySQL.

No unique global de `acronym` sin `deleted_at`: impediría
reutilizar un acrónimo borrado (spec + Feature ya verdes).

### 4. Tasks

En `openspec/changes/c2026-12-23-inventory-stock-kardex/tasks.md`:

- No desmarcar 1.1–7.4.
- Añadir bloque 8:

- [ ] 8.1 R-FE-10: Index sin `tableKey`; delete `deleteJson` +
      `removeRow`; alta/edición `reloadNonce`; destroy JSON 204
- [ ] 8.2 `FormHelpScope value="stock-movements"` en modales
      Create/Edit
- [ ] 8.3 Unique BD `(acronym, deleted_at)`; FormRequest intacto;
      reutilizar acrónimo borrado
- [ ] 8.4 Pint dirty + PHPStan + `StockMovementTest` +
      `StockTest` verdes

## Verificación

Pest **un fichero por comando**:

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Admin/StockMovementTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Unit/Admin/StockMovementSignTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Catalog/ProductStockFlagsTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreMapContractTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
```

Pint dirty + PHPStan en PHP tocado.

Grep / asserts:

- `StockMovements/Index.tsx` sin `tableKey`; con `reloadNonce`,
  `deleteJson`, `removeRow`, `FormHelpScope`.
- `destroy` responde 204 si `wantsJson`.
- Unique `(acronym, deleted_at)` en schema de test.
- Reutilizar acrónimo borrado sigue verde.
- `RecordStock::resolveUnit` sigue sin `first()` de default.
- V-21 `settings` Inactive sigue 403.
- `route:list --path=admin/stocks` sigue sin kardex.
- `route:list --path=admin/settings/stock-movements` intacto
  (mismas 6 rutas).

## Fuera de alcance

- UI de saldo / alta manual (oleadas 7/8); traspaso `x`;
  StockTotal; lotes; series; canvas.
- Reabrir D5, V-21, semilla, candados de borrado,
  acrónimo/signo inmutables.
- Refactor de `Units/Index.tsx` u otros catálogos Admin con
  `tableKey`.
- Unique / FormHelpScope / R-FE-10 en Units.
- Quitar `updated_by` de `stocks`.
- Reescribir proposal.md / design.md / specs.
- Reescribir la migración `195244`.
- `migrate:fresh`.
- Archive / E2E 40.
- Arreglar `EntityCompletenessTest` preexistente.

## Gate de salida

- [ ] Index de tipos: persistencia async in situ (R-FE-10).
- [ ] Delete JSON 204 + `removeRow`; HTML de Feature intacto.
- [ ] Create/Edit envueltos en `FormHelpScope`.
- [ ] Unique BD de acrónimo entre no borrados; reutilizar
      borrado sigue permitido.
- [ ] Tasks 1–7 siguen `[x]`; bloque 8 añadido y cerrado.
- [ ] Suites listadas verdes; Pint + PHPStan; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría).
El objetivo es APPROVED sin observaciones de este change. 20 no
archiva.
