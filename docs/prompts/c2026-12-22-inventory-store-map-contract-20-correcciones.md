Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-22-inventory-store-map-contract
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (código de hueco D4 puede superar `varchar(64)`).
  Cerrar **solo** ese MEDIUM. Los LOW del 25 (comprobación muerta en
  CreateStoreBin; PUT `has_map` sin Feature; i18n `almacen_otra_company`
  en `sessionZone`; cobertura campa / código de zona inválido) **no**
  entran en este apply.
Decisión de Luis (post-25): **manda D4 + spec**. Ampliar
  `store_bins.code` para que quepa el máximo D4 (**84**). No recortar
  D4 ni poner tope 64 en la Action.
Contrato: `openspec/changes/c2026-12-22-inventory-store-map-contract/`
Si este prompt y D3 (`code` string(64)) chocan, **manda esta
  decisión** para el schema de `store_bins.code`. El resto de
  artefactos sigue mandando (D1 naming; D2 `has_map`; D3 unique sin
  `deleted_at` y FKs restrict; D4 plantilla; D5 Actions sin HTTP;
  D6 Store HTTP intacto; D7 solo `stores`).
No reescribas proposal.md, design.md ni specs (D3 string(64) lo
  alinea 10 / Luis **antes** de la re-auditoría 25).
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.

## Contexto

El contrato del mapa ya persiste: `stores.has_map`, `store_zones`,
`store_bins`, Actions `EnableStoreMap` / `CreateStoreZone` /
`CreateStoreBin`, unique `(store_id, code)` sin reciclar, R-TEN-05
vía Actions, Store HTTP sin `has_map`, sin rutas de mapa.

Pest de contraste del 25: `StoreMapContractTest` 4 passed;
`StoreZoneTest` 6; `StoreBinTest` 7; `StoreTest` 18;
`StoresModuleAccessTest` 20; `AdminUriPrefixTest` 3.

Hallazgo a cerrar:

1. **MEDIUM (obligatorio)** — D4: código de hueco =
   `{zone.code}` + por cada segment `-` + `[A-Z0-9]{1,16}`.
   Máximo: zona 16 + 4 tramos 16 + 4 separadores = **84**.
   D3 / migración `2026_12_23_074434_create_store_bins_table.php`
   y MySQL local: `store_bins.code` = `varchar(64)`.
   `StoreMapTemplate::assertBinCode` y `CreateStoreBin` aceptan
   un código D4-válido de 65–84; MySQL puede fallar al persistir.
   Pest usa sqlite `:memory:` y no aplica el límite VARCHAR.

Cálculo D4 (no inventar otro tope):

- Campa `["slot"]`: máx. 16+1+16 = 33.
- Picking fino: máx. 16+1+16+1+16+1+16+1+16 = **84**.
- Un código D4-válido **nunca** supera 84: cada tramo ya está
  capado a 16 por `SEGMENT_PATTERN`. Tras ampliar a 84 no hace
  falta un `max:64` ni un `max:84` extra si D4 sigue cerrado.

## Qué hacer

### 1. Schema `store_bins.code` → 84 (MEDIUM — obligatorio)

R-BD-07: **no** reescribir
`2026_12_23_074434_create_store_bins_table.php` (ya aplicada en
local: MySQL `varchar(64)`). Nueva migración **forward**, p. ej.
`widen_store_bins_code_to_84`, que pase `code` a `string(84)` /
`varchar(84)`. Conservar unique `(store_id, code)`, índices y FKs.

`down()`: volver a `string(64)` solo si no hay filas con
`LENGTH(code) > 64`; si las hay, fallar de forma explícita (no
truncar).

En local: `php artisan migrate` (forward). Tests: RefreshDatabase
recoge la migración nueva.

`store_zones.code` sigue `string(32)` (D3 zona; D4 zona ≤16). No
tocar.

### 2. Action / plantilla (MEDIUM — obligatorio)

`CreateStoreBin` y `StoreMapTemplate` **siguen** validando D4
(patrón por tramo, orden, zona como primer tramo). **Prohibido**
rechazar por longitud 64. **Prohibido** truncar.

No añadir tope 64 “por si acaso”. El único tope de persistencia
pasa a ser 84, cubierto por D4 + columna.

Factory `StoreBinFactory` ya genera códigos cortos de ejemplo;
no hace falta cambiarla salvo que deje de persistir.

### 3. Feature de longitud máxima D4 (MEDIUM — obligatorio)

En `tests/Feature/Inventory/StoreBinTest.php` (o
`StoreMapContractTest` si encaja mejor el schema):

- Schema: `store_bins.code` admite al menos 84 (assert de
  longitud de columna **o** persistencia real; la persistencia
  real es la prueba de negocio).
- Zona código de 16 caracteres `[A-Z0-9]`, plantilla picking
  `["aisle","rack","level","slot"]`, hueco con los cuatro
  tramos de 16 → `CreateStoreBin` **persiste**; `strlen(code)
  === 84`.
- El código de 84 sigue unique en el almacén (reintento mismo
  código → rechazo), sin reabrir el resto de unique ya verdes.

No uses sqlite como prueba de que VARCHAR(64) basta.

Opcional de schema MySQL/local: `php artisan db:table store_bins`
debe mostrar `varchar(84)` tras migrate. No es sustituto del
Feature.

## Verificación

Correr cada fichero Pest **solo** (un artisan test con muchos
paths a la vez se ha colgado en este entorno):

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan migrate
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreBinTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreMapContractTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreZoneTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
```

Pint dirty (`vendor/bin/pint --dirty --format agent`) + PHPStan en
PHP tocado.

## Fuera de alcance

- LOW del 25 y Technical Debt / Risks LOW de ese informe.
- Tope 64 en Action o recorte de D4 (Luis eligió ampliar columna).
- Reescribir D3 en design.md / specs (10 / Luis, antes del 25).
- UI de mapa, rutas, Functionality, generador, canvas, kardex.
- Unique / tenant / `has_map` / Store HTTP (ya verdes).
- `migrate:fresh` u otros resets de BD local.
- Reescribir la migración `074434` ya aplicada.
- Archive / E2E 40.
- Rojo preexistente de `EntityCompletenessTest` ajeno a StoreZone /
  StoreBin.

## Gate de salida

- [ ] Migración forward: `store_bins.code` = 84; `074434` intacta.
- [ ] Local migrado; unique/índices/FKs iguales.
- [ ] `CreateStoreBin` persiste un código D4 de 84 caracteres.
- [ ] Sin tope 64 ni truncado.
- [ ] Suites listadas verdes; OpenSpec sin reescritura; sin archive.
- [ ] LOW del 25 intactos (fuera de este apply).

Tras esto: alinear D3 `string(84)` en design (10 / Luis) y nueva
sesión **25-architecture-review** (re-auditoría) → 30-testing.
