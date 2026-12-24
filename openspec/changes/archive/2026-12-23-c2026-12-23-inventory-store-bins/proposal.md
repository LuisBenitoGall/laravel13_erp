# Proposal

## Why

Las zonas ya se mantienen en el Edit del almacén, pero no hay forma
de nombrar huecos. Sin alta manual verificable, el generador de la
oleada 4 solo multiplicaría errores y el stock futuro no tendría
un sitio único al que apuntar.

## What Changes

- Desde la fila de una zona, listar y mantener los huecos de esa
  zona. Functionality sigue `stores`. Sin Index global ni tab
  Huecos.
- Alta por tramos según la plantilla; el servidor compone el
  código completo y exige unicidad en el almacén (no se recicla).
- Status Active/Inactive. El alta nace Active. Desactivar no
  libera el código. Sin borrar huecos.
- Este corte no edita el código del hueco ni ofrece página Show
  (el brief no lo cerró; ver design D6).
- Columna `status` en `store_bins`. Rutas bajo
  `/admin/stocks/stores/{store}/zones/{zone}/bins*`.
- Ficha Inventory, glosario y capabilities-map. Sin Functionality
  nueva.

## Capabilities

### New Capabilities

- `inventory-store-bins`: UI y HTTP de huecos a mano dentro de
  una zona; alta por tramos; Active/Inactive; sin baja.

### Modified Capabilities

- `inventory-store-zones`: la fila de zona abre los huecos de esa
  zona; deja de decir «sin CRUD de huecos».
- `inventory-stores`: el NonGoal de CRUD de huecos deja de
  aplicar a la UI nested; Create sigue sin mapa ni huecos.
- `inventory-store-map-contract`: el contrato persistible gana
  status del hueco; deja de prohibir CRUD de huecos (siguen
  prohibidos generador, canvas y stock).

## Impact

- Inventory: migración `status`, enum, Policy `StoreBin`, Actions
  `CreateStoreBin` (tramos + Active) y `UpdateStoreBinStatus`,
  controller nested, Edit zonas + página de huecos, i18n es/en/ca.
- Tests Feature: tramos, unique, Active/Inactive, R-TEN-05, V-21,
  403. E2E: N/A.
- Sin `migrate:fresh`. Huecos existentes, si los hay, quedan
  Active.
