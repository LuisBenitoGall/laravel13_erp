Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-23-inventory-stock-kardex
Origen: informe 25-architecture-review (**RETURN TO IMPLEMENTATION**).
Corrección **HIGH** (Feature D5 / task 4.4 rojo: snapshot de unidad
  default) + **MEDIUM** (`RecordStock` toma `first()` si hay varios
  `is_default`) + **MEDIUM** (V-21 tipos: falta Feature de `settings`
  off). Cerrar también el **LOW** de `tasks.md` sin marcar (2.1–6.2).
Los LOW alineados a D2 / patrón Units (`key={tableKey}`, sin
  `FormHelpScope`, unique de acrónimo solo en FormRequest,
  `stocks.updated_by` de Auditable) **no** entran en este apply:
  D2 manda CRUD como Unidades; no divergir del hermano.
No reabrir CRUD de tipos, semilla, invariantes D6, R-TEN-05,
  rechazo `x`, ni NonGoals (sin UI kardex, sin StockTotal).
Contrato: `openspec/changes/c2026-12-23-inventory-stock-kardex/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
  (D1 naming; D2 Functionality `stock-movements` + URIs
  `/admin/settings/stock-movements*`; D3 semilla y no borrar
  sembrados/usados; D4 schema `stocks`; D5 unidad base o default;
  D6 `RecordStock`; D7 Inventory lee Catalog).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.

## Contexto

Oleada 6 ya persiste: catálogo global `StockMovement` en
Configuración; semilla `EM`/`SM`/`TA`/`DI`; kardex `Stock` inmutable;
Action `RecordStock` para `s`/`r`/`y`; sin rutas ni UI de kardex.

Pest de contraste del 25:

- `StockMovementTest` 18 passed
- `StockMovementSignTest` 2 passed
- `StockTest` **14 passed, 1 failed**
- `ProductStockFlagsTest` 14; `StoreMapContractTest` 4;
  `AdminUriPrefixTest` 3
- PHPStan 0

Fallo concreto (`StockTest.php` línea 82,
«apunta entrada, guarda saldo y snapshot de unidad default»):

- Espera `$line->unit_id === $this->unit->id`
- Recibe `1`
- `RefreshDatabase` ejecuta
  `2026_11_30_084007_add_is_default_to_units_table.php`, que
  inserta Unit `slug=unidad` con `is_default=true`
- El `beforeEach` hace `Unit::factory()->default()->create()` y
  deja **dos** defaults
- `RecordStock::resolveUnit` hace
  `where('is_default', true)->where('status', Active)->first()`
  y toma el de menor id (la de la migración)

`SetDefaultUnit` sí deja un único default; el factory `default()`
no desmarca a los demás.

`settings` es Module **AdminOnly**. `DisableModuleForCompany`
solo admite Optional y lanza si se llama sobre AdminOnly. El
“módulo off” de V-21 en este catálogo es
`modules.status = Inactive` (capa 1), no apagar Mis módulos.

Hallazgos a cerrar (todos obligatorios en este apply):

1. **HIGH** — Feature 4.4 / 6.1 rojo: snapshot de unidad default.
2. **MEDIUM** — D5: con más de una Unit `is_default` Active,
   `RecordStock` no puede elegir `first()` en silencio.
3. **MEDIUM** — V-21: Feature de `settings` Inactive → 403 en
   rutas de tipos (Index al menos; recomendado table/store).
4. **LOW** — `tasks.md` 2.1–6.2 siguen `[ ]` pese a implementación.

Fuera de este apply: rojo preexistente de `EntityCompletenessTest`
ajeno a `Stock` / `StockMovement`. `Stock` ya tiene excepción de
kardex sin HTTP.

## Qué hacer

### 1. Setup de test + Feature D5 en verde (HIGH — obligatorio)

En `tests/Feature/Inventory/StockTest.php`:

- Tras crear la Unit de fixture, dejar **exactamente una** Unit
  Active con `is_default=true`. Vía permitida:
  `app(SetDefaultUnit::class)->handle($unit)` sobre la factory,
  o reutilizar la Unit `slug=unidad` de la migración y no crear
  un segundo default.
- `$this->unit` SHALL ser esa única default.
- El test de snapshot SHALL seguir afirmando
  `$line->unit_id === $this->unit->id`.
- El test de unidad base del producto (`is_base`) no cambia:
  con unidades adoptadas no se usa el default global.

No borres la Unit de la migración. No uses `migrate:fresh`.

Añadir Feature: producto sin unidades y **ninguna** Unit default
Active → `RecordStock` rechaza (`kardex_unidad_default_ausente`)
y no hay línea. Si ya existe cobertura equivalente, no duplicar.

### 2. Resolución unívoca del default (MEDIUM — obligatorio)

En `app/Domains/Inventory/Actions/RecordStock.php` `resolveUnit`:

- Seguir D5: si el producto tiene unidades adoptadas → base
  (`is_base`); si no → Unit global `is_default`.
- Contar Units Active con `is_default=true` (sin
  `BelongsToCompany`: catálogo global).
- 0 → rechazo actual `kardex_unidad_default_ausente`.
- 1 → esa Unit; snapshot `unit_id`.
- \>1 → rechazo; **no** `first()`. i18n nueva es/en/ca
  (p. ej. `kardex_unidad_default_ambigua`). Mensaje claro:
  no hay una única unidad global por defecto.
- No cambiar `SetDefaultUnit` ni el CRUD de Units.

Feature en `StockTest`: forzar dos defaults Active (migración +
factory **sin** `SetDefaultUnit`) → `RecordStock` lanza
`ValidationException` y `Stock::query()->count()` sigue 0.
Después, `SetDefaultUnit` y el alta vuelve a funcionar.

No reescribir design.md. D5 ya dice «Unit global `is_default`»
en singular.

### 3. V-21 `settings` Inactive (MEDIUM — obligatorio)

En `tests/Feature/Admin/StockMovementTest.php`:

- **No** llamar `DisableModuleForCompany` sobre `settings`
  (AdminOnly; la Action lanza).
- Poner el Module `settings` en `ModuleStatus::Inactive`.
- SA autenticado: `GET` Index de tipos → 403.
- Cubrir también `GET` table y `POST` store → 403 (recomendado).
- Restaurar no hace falta: `RefreshDatabase`.
- Conservar los tests ya verdes: 403 sin `stock-movements.*`,
  no-SA con `stock-movements.view` no entra a AdminOnly, SA
  abre Index.

Plantilla: `docs/standards/templates-backend.md` §13, adaptada
a AdminOnly (capa catálogo Inactive, no `company_modules`).

### 4. Tasks

En `openspec/changes/c2026-12-23-inventory-stock-kardex/tasks.md`:

- Marcar `[x]` las tasks 2.1–6.2 cuya evidencia ya existe
  (schema, CRUD, semilla, RecordStock, R-TEN-05, sin UI).
- Añadir bloque 7 (no desmarcar 1.1):

- [ ] 7.1 Feature D5: una sola Unit default; snapshot =
      `$this->unit->id`; `StockTest` verde
- [ ] 7.2 `RecordStock`: 0 default → ausente; >1 → rechazo;
      i18n es/en/ca
- [ ] 7.3 V-21: `settings` Inactive → 403 en rutas de tipos
- [ ] 7.4 Pint dirty + PHPStan + `StockMovementTest` +
      `StockTest` verdes

## Verificación

Pest **un fichero por comando**:

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StockTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Admin/StockMovementTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Unit/Admin/StockMovementSignTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Catalog/ProductStockFlagsTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreMapContractTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
```

Pint dirty + PHPStan en PHP tocado.

Grep / asserts:

- `StockTest` `beforeEach` deja una sola Unit `is_default`.
- `RecordStock::resolveUnit` no usa `first()` como desempate
  entre varios defaults.
- `StockMovementTest` pone `settings` Inactive y espera 403.
- i18n es/en/ca de la clave nueva, si se añade.
- `route:list --path=admin/stocks` sigue sin kardex.
- `route:list --path=admin/settings/stock-movements` intacto.

## Fuera de alcance

- UI de saldo / alta manual (oleadas 7/8); traspaso `x`;
  StockTotal; lotes; series; canvas.
- Reabrir CRUD, semilla, candados de borrado, acrónimo/signo.
- Remount `key={tableKey}`, `FormHelpScope`, unique BD de
  acrónimo, quitar `updated_by` de `stocks` (D2 = Units;
  Auditable).
- `DisableModuleForCompany` sobre `settings`.
- Reescribir proposal.md / design.md / specs.
- `migrate:fresh`.
- Archive / E2E 40.
- Arreglar `EntityCompletenessTest` preexistente.
- Tocar Units Index / `SetDefaultUnit` salvo usarlo en el
  setup del test de kardex.

## Gate de salida

- [ ] `StockTest` 100 % verde; snapshot = única Unit default.
- [ ] Dos defaults Active → `RecordStock` rechaza; cero líneas.
- [ ] `settings` Inactive → 403 en tipos.
- [ ] Tasks 2–6 marcadas; bloque 7 añadido y cerrado.
- [ ] Suites listadas verdes; Pint + PHPStan; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría).
El objetivo es APPROVED (o WITH OBSERVATIONS solo por los LOW
de patrón Units dejados fuera). 20 no archiva.
