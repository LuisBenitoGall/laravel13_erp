Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-22-inventory-store-map-contract
Origen: re-auditoría 25 (**APPROVED WITH OBSERVATIONS**) tras el
  primer apply de correcciones MEDIUM (`store_bins.code` → 84).
Este apply deja el change **pulcro**: cierra el MEDIUM restante y
  **todos** los LOW / deuda de cobertura de ese 25. No reabrir
  unique, tenant, opt-in, Store HTTP ni D4.
Contrato: `openspec/changes/c2026-12-22-inventory-store-map-contract/`
Decisión de Luis (sigue vigente): manda D4; `store_bins.code` = 84.
  Schema, Feature de 84 y migración `075858` **ya están**. No
  revertirlos. No poner tope 64.
Autorización expresa de Luis en este apply: 20 **sí** alinea
  `design.md` D3 `code` string(64) → string(84). Solo esa línea.
  No reescribas proposal.md ni specs (no mencionan 64).
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.

## Contexto

Persistencia del mapa verde. Primer MEDIUM cerrado: MySQL local
`varchar(84)`; Feature código D4 de 84; unique intacto.

Pest de contraste del re-25: `StoreBinTest` 8; `StoreMapContractTest`
4; `StoreZoneTest` 6; `StoreTest` 18; `StoresModuleAccessTest` 20;
`AdminUriPrefixTest` 3.

Hallazgos a cerrar (todos obligatorios):

1. **MEDIUM** — `design.md` D3 sigue `code` string(64); schema y
   D4 ya son 84.
2. **LOW** — `CreateStoreBin` comprueba `zona_ajena_almacen` tras
   cargar `$zone->store()`: el almacén sale de la propia zona; el
   `if` no puede dispararse.
3. **LOW** — PUT Store con `has_map` es `prohibited`; Feature solo
   cubre POST create.
4. **LOW** — `StoreMapAccess::sessionZone` usa i18n
   `almacen_otra_company` en error de zona.
5. **LOW (cobertura)** — no hay Feature de código de zona inválido
   ni de hueco de campa (`["slot"]`).

Fuera de este apply: rojo preexistente de `EntityCompletenessTest`
ajeno a StoreZone/StoreBin. `has_map` fillable (D2) no se toca.

## Qué hacer

### 1. Alinear D3 a 84 (MEDIUM — obligatorio)

En `openspec/changes/c2026-12-22-inventory-store-map-contract/design.md`
D3, `store_bins`:

- `code` string(84) = ruta completa

Nada más de design. Task nueva en `tasks.md` (p. ej. 9.x) para este
pulido; no desmarcar 1–8.

Grep del change: no debe quedar `string(64)` de `store_bins.code`
en design. Specs no se tocan.

### 2. Quitar comprobación muerta (LOW — obligatorio)

En `CreateStoreBin`: eliminar el `if` de `zona_ajena_almacen`
(líneas actuales 25–29). Conservar `sessionZone`,
`sessionStore($zone->store()->firstOrFail())`, `assertHasMap`, lock,
D4, unique, tenant.

Si `zona_ajena_almacen` deja de usarse en PHP, puede permanecer en
lang (no borrar claves i18n en este apply).

No inventar otra guarda de “zona de otro almacén”: la Action recibe
la zona y deriva el store.

### 3. Feature PUT `has_map` (LOW — obligatorio)

En `StoreTest`, junto al test de alta HTTP `has_map`:

- Store existente de la company (`has_map` false).
- `PUT` `stocks.stores.update` con payload válido de Edit **más**
  `has_map` => true.
- 422 / `assertSessionHasErrors(['has_map'])`.
- `$store->fresh()->has_map` sigue false; el resto de campos no
  cambia por ese PUT rechazado.

No encender mapa desde HTTP. `EnableStoreMap` sigue sin ruta.

### 4. i18n de zona ajena a la company (LOW — obligatorio)

Clave nueva `zona_otra_company` en `lang/es.json`, `lang/en.json`,
`lang/ca.json` (orden alfabético del fichero):

- es: «La zona no pertenece a la empresa de sesión.»
- en: «The zone does not belong to the session company.»
- ca: «La zona no pertany a l'empresa de sessió.»

`StoreMapAccess::sessionZone`: error `store_zone_id` →
`__('zona_otra_company')`. `sessionStore` sigue con
`almacen_otra_company`.

R-TEN-05 de hueco puede seguir esperando `ValidationException` sin
aserción de mensaje; si un test afirma el texto, actualizarlo.

### 5. Cobertura D4 que faltaba (LOW — obligatorio)

`StoreZoneTest`:

- `CreateStoreZone` con `code` inválido (`pck-1`, `TOO_LONG_CODE_17`,
  vacío tras trim, o minúsculas no: minúsculas se normalizan).
  Casos útiles: `'PCK-1'` (guion) y `'ABCDEFGHIJKLMNOPQ'` (17).
- Rechazo `ValidationException`; cero zonas nuevas.

`StoreBinTest`:

- Zona campa: `code` `CMP`, plantilla `["slot"]`.
- `CreateStoreBin` con `cmp-b1` (normalizado) persiste `CMP-B1`.
- Código de picking (`CMP-A-01`) sobre zona campa → rechazo.

No cambiar `StoreMapTemplate` salvo bug demostrado.

## Verificación

Pest **un fichero por comando**:

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreBinTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreZoneTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreMapContractTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoresModuleAccessTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
```

Pint dirty + PHPStan en PHP tocado. Confirmar MySQL local sigue
`varchar(84)` (`php artisan db:table store_bins`). Sin migrate
nuevo salvo que el 84 se hubiera perdido (entonces `migrate`
forward, nunca fresh).

Grep: `design.md` D3 dice string(84); `CreateStoreBin` sin
`zona_ajena_almacen`; `sessionZone` usa `zona_otra_company`.

## Fuera de alcance

- Revertir 84 o reescribir `074434` / `075858`.
- Tope 64 en Action.
- UI, rutas, Functionality, generador, canvas, kardex, oleada 2.
- `migrate:fresh`.
- Archive / E2E 40.
- Arreglar `EntityCompletenessTest` preexistente.
- Quitar `has_map` de fillable (D2).
- Reescribir proposal.md / specs.
- Borrar claves i18n huérfanas.

## Gate de salida

- [ ] D3 design: `store_bins.code` string(84).
- [ ] `CreateStoreBin` sin `if` muerto `zona_ajena_almacen`.
- [ ] Feature PUT Store + `has_map` → error; mapa sigue false.
- [ ] `zona_otra_company` en es/en/ca; `sessionZone` la usa.
- [ ] Feature zona código inválido; Feature hueco campa + rechazo
      de código picking sobre campa.
- [ ] Suites listadas verdes; 84 intacto; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría).
El objetivo es APPROVED sin observaciones de este change. 20 no
archiva.
