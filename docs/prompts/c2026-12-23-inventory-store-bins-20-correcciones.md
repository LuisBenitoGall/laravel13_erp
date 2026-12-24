Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-23-inventory-store-bins
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Este apply cierra **todos** los LOW de ese 25. No hay CRITICAL / HIGH /
  MEDIUM. No reabrir alta por tramos, unique, Active/Inactive, R-TEN-05,
  V-21, D6 (sin editar código ni Show) ni NonGoals.
Contrato: `openspec/changes/c2026-12-23-inventory-store-bins/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
  (D1 página nested; D2 ServerTable; D3 rutas; D4 tramos; D5 status;
  D6 sin edición ni Show; URI `/admin/stocks/stores/{store}/zones/{zone}/bins*`).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.

## Contexto

Huecos a mano ya operativos: fila de zona → listado ServerTable;
alta por tramos; código compuesto en servidor; unique en el almacén;
PATCH Active/Inactive; sin DELETE ni PUT de código.

Pest de contraste del 25: `StoreBinHttpTest` 9; `StoreBinTest` 9;
`UpdateStoreBinStatusTest` 2; `StoreZoneHttpTest` 9;
`UpdateStoreZoneTest` 6; `StoreTest` 21; `StoreMapContractTest` 4;
`StoresModuleAccessTest` 20; `StoreZoneTest` 8; `AdminUriPrefixTest` 3.
PHPStan 0. Pint dirty OK. MySQL local: `store_bins.code` varchar(84);
`store_bins.status` **varchar(255)** default `active`.

Hallazgos a cerrar (todos obligatorios):

1. **LOW** — `StoreBinDialog` declara `error={errors[segment]}` y
   nunca lo rellena: el `catch` solo hace `setErrors({ form })`.
   El mensaje del servidor sí sale en `errors.form`, pero el Field
   del tramo no muestra el 422 de `segments.{segment}`.
2. **LOW** — R-BD-09: estados como `string(32)`. La migración
   `2026_12_23_100439_add_status_to_store_bins_table.php` usa
   `string('status')` (varchar 255). `stores.status` ya es
   `string(32)`. Design D5 dice `string` (compatible con 32);
   **no** reescribir design.md.

Fuera de este apply: rojo preexistente de `EntityCompletenessTest`
ajeno a StoreZone/StoreBin. El mismo LOW de errores de campo en
`StoreZoneDialog` pertenece al change de zonas (archivado); no
tocarlo aquí.

## Qué hacer

### 1. Mapear 422 a los Field de tramo (LOW — obligatorio)

En `resources/js/Pages/Inventory/Stores/components/StoreBinDialog.tsx`:

- Tras un POST 422, cada error `segments.{aisle|rack|level|slot}`
  SHALL ir a `errors[segment]` del Field correspondiente.
- Errores que no son de un tramo (`code` unique/incoherente,
  `segments` incompletos de Action, `has_map`, etc.) SHALL seguir
  en `errors.form`.
- Conservar el bloque `errors.form` si no hay error de campo, o
  si queda un error global además de los de tramo.
- No cambiar el alta por tramos, la zona fija, la preview ni el
  `disabled={processing || incomplete}`.

`postJson` hoy tira `Error` con solo el primer mensaje
(`resources/js/lib/http.ts`). **No** romper la firma ni el
comportamiento de `postJson` / `putJson` / `patchJson` /
`deleteJson` para el resto de la app.

Vía permitida: helper nuevo (p. ej. en `lib/http.ts` o local al
diálogo) que, en 422, exponga `errors: Record<string, string[]>`
además del mensaje. El diálogo mapea `segments.X` → `X`.

No hace falta i18n nueva: reutilizar los mensajes Laravel ya
traducidos.

Feature: en `StoreBinHttpTest`, el recorrido que lee
`StoreBinDialog.tsx` SHALL comprobar que el diálogo mapea
`segments.` a errores de campo (además de `vista_previa` /
`segments` ya cubiertos). El 422 HTTP de tramos incompletos ya
existe; no reabrir unique ni código libre.

Skills: `form-layout-polish`, `inertia-react-development`. No
cambiar el grid ni `fieldKey={segment}`.

### 2. `store_bins.status` a string(32) (LOW — obligatorio)

R-BD-07: **no** reescribir `100439` (ya aplicada en local).
Nueva migración **forward**, mismo patrón que
`2026_12_23_075858_widen_store_bins_code_to_84.php`:

- `up`: `$table->string('status', 32)->default('active')->change();`
- `down`: revertir a string sin longitud 32 (o varchar 255),
  default `active`.
- Conservar default `active`. No tocar unique, `code`, tenant
  ni soft deletes.
- Laravel 13: `->change()` nativo (ya usado en `075858`). Sin
  `doctrine/dbal`.

`php artisan migrate` (forward). **Nunca** fresh.

`StoreBinTest`: además de `Schema::hasColumns`, afirmar que
`status` admite 32 y no más de 32 si el driver de test lo
permite (`Schema::getColumns('store_bins')` → type/length).
En sqlite de test, si `getColumns` no expone length, afirmar
al menos que la migración forward existe y que el alta sigue
Active; no inventar un assert falso.

Confirmar MySQL local: `php artisan db:table store_bins` →
`status` **varchar(32)** default `active`. `code` sigue
varchar(84).

No cambiar el enum, el cast ni `UpdateStoreBinStatus`.

### 3. Tasks

Añadir bloque 7 en `tasks.md` (no desmarcar 1–6):

- [ ] 7.1 Diálogo alta: 422 `segments.*` en el Field del tramo
- [ ] 7.2 Migración forward `store_bins.status` string(32);
      local varchar(32); `code` 84 intacto

## Verificación

Pest **un fichero por comando**:

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreBinHttpTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreBinTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/UpdateStoreBinStatusTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreZoneHttpTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreMapContractTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
```

Pint dirty + PHPStan en PHP tocado.

Grep:

- `StoreBinDialog.tsx` asigna errores de `segments.` a los Field.
- `postJson` sigue existiendo con la misma firma.
- Migración forward `status` 32; `100439` intacta.
- `php artisan db:table store_bins`: `status` varchar(32);
  `code` varchar(84).

## Fuera de alcance

- Editar código, Show, DELETE, generador, canvas, stock,
  Functionality nueva, Index global, tab Huecos.
- Reescribir `100439` / `074434` / `075858`.
- `migrate:fresh`.
- Archive / E2E 40.
- Arreglar `EntityCompletenessTest` preexistente.
- Corregir `StoreZoneDialog` (change de zonas).
- Reescribir proposal.md / design.md / specs.
- Cambiar unique, plantilla, cascada de rename o `has_map`.

## Gate de salida

- [ ] Diálogo: 422 de tramo visible en el Field; error global
      sigue en `errors.form`.
- [ ] `postJson` intacto para el resto de la app.
- [ ] Migración forward; `100439` sin reescribir.
- [ ] Local: `status` varchar(32); `code` varchar(84).
- [ ] Suites listadas verdes; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría).
El objetivo es APPROVED sin observaciones de este change. 20 no
archiva.
