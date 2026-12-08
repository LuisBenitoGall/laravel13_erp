Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-08-geography-mass-actions
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**)
+ reporte de Luis (smoke UI).
Corrección **MEDIUM** (bug mass status países) + LOW.
No reabran diseño (opción A delete, sin cascade, sin otros catálogos).
Contrato: `openspec/changes/c2026-12-08-geography-mass-actions/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Rigor (no negociable)

- Reproducid el fallo de Luis con evidencia (BD + respuesta HTTP + UI).
- Fix completo + Pest de regresión red→green.
- Suite filtrada Country/Province/Town (al menos `--filter=bulk` + el
  caso Index que toquéis) verde; Pint dirty + PHPStan en tocados.
- Sin alcance extra (otros módulos Admin, cascade, Functionality).

## Contexto

Mass actions geo OK en contrato/tests bulk (12/12). Luis en local:

> Probé la acción masiva de **desactivar todos** los países y **no
> funciona**: el toggle sigue mostrando a los países —o al menos a
> muchos de ellos— como **activos**.

Pistas técnicas (hipótesis a verificar, no a asumir):

1. **Selección solo página actual** — `ServerTable.runMassAction` usa
   `getRows('active')` + `selectedIdsRef` (filas cargadas en Tabulator).
   El checkbox de cabecera no selecciona todo el catálogo seeded
   (`GeographySeeder` ≫ pageSize). Tras desactivar la página, el
   `ActiveFirstOrder` pone inactive al final y la página 1 se rellena
   con **otros** Active → parece que «no hizo nada».
2. **`ids` max:100** en FormRequests bulk — si la selección supera 100,
   422; debe verse toast de error (¿se ve?).
3. **Persistencia real** — `BulkUpdateCountryStatus` →
   `ToggleCountryStatus` (TX anidada). Confirmar que los ids enviados
   quedan `inactive` en BD tras el POST.
4. **Refresh UI** — `onSuccess: refreshTable` (`tableKey`); Resource
   expone `status`; toggle `checked: row.status === 'active'`.

## Qué hacer (MEDIUM — obligatorio)

### 1. Diagnosticar y corregir el mass «desactivar» (países)

Ámbito mínimo: Countries. Aplicad el mismo arreglo a Provinces/Towns
si comparten la causa (mismo patrón Index + Bulk*).

Pasos:

1. Reproducir: seleccionar varias filas Active → mass Desactivar →
   anotar `ids` del POST, flash/toast, filas en BD, JSON del `table`
   tras refresh.
2. Si los **ids enviados** siguen `active` en BD → bug de Action /
   Request / enum / TX: arregladlo.
3. Si los ids enviados quedan `inactive` pero la UI «parece» fallar
   (página 1 llena de Active no seleccionados por ActiveFirstOrder /
   selección parcial):
   - Aseguraos de que tras éxito el ServerTable **refetch** y que las
     filas desactivadas muestran toggle off cuando vuelven a verse.
   - Mejorad feedback: toast/flash con **conteo** real aplicado (p. ej.
     reutilizar/ampliar `paises_desactivados` con `:count`, o mensaje
     claro). Opcional: si la validación `max:100` corta, el error debe
     llegar a toast (`onError`), no fallar en silencio.
   - **No** inventéis «select all matching filter en servidor» salvo
     que sea el mínimo para cumplir el smoke de Luis **y** no choque
     con el design; si la semántica correcta es «selección actual (página)»,
     documentadlo en comentario de tasks y haced el feedback
     inconfundible (conteo + toggles correctos en esas filas).

4. No cambies las reglas de delete todo-o-nada ni los gates de hijos.

### 2. Test de regresión (obligatorio)

En `tests/Feature/Admin/CountryTest.php` (y análogos Province/Town si
el fix es compartido):

- Crear N países Active (N ≥ 3, idealmente > pageSize mental, p. ej. 5–15).
- POST `admin.countries.bulk-status` con un **subconjunto** de ids y
  `status=inactive`.
- Assert: **esos** ids quedan Inactive; los no enviados siguen Active.
- GET `admin.countries.table` (o reload) y assert JSON: los
  desactivados exponen `status: inactive`.
- Caso error: si mantenéis `max:100`, un POST con 101 ids → 422 /
  errors (no soft-success parcial).

El test debe fallar si se revierte el fix de persistencia.

## Qué hacer (LOW — del 25; si cabe limpio)

### 3. Test Index `countries.view` + AdminOnly

El test «usuario con countries.view abre el Index» da 403 porque
`settings` es AdminOnly (tasks ya lo anotó). Opciones aceptables:

- Ajustar el test a la realidad AdminOnly (SA / bypass módulo), **o**
- `withoutMiddleware(EnsureModuleIsActive)` + assert Policy como en el
  test bulk de permisos,

sin cambiar el catálogo a no-AdminOnly.

### 4. (Opcional) Bulk-delete bloqueado por vatTypes

Un Feature mínimo: país con `vatTypes` en el set →
`eliminacion_masiva_bloqueada` / `pais_con_tipos_iva` y **ningún**
delete del lote. Solo si no alarga el hilo.

## Verificación

```text
php artisan test --compact --filter=bulk tests/Feature/Admin/CountryTest.php tests/Feature/Admin/ProvinceTest.php tests/Feature/Admin/TownTest.php
php artisan test --compact tests/Feature/Admin/CountryTest.php
```

Smoke manual (Luis): seleccionar varios países Active → Desactivar →
toast/flash con sentido; esos toggles off al volver a verlos; el resto
no seleccionado puede seguir Active (esperado si no estaban en la
selección).

Pint dirty PHP. PHPStan en tocados.

## Fuera de alcance

- Cascade delete; mass en bancos/sectores/etc.
- Cambiar columnas Index / seeders Geography.
- Select-all server-side de todo el catálogo **salvo** que sea
  imprescindible y lo justifiquéis en tasks (preferid fix
  persistencia + feedback de selección/página).
- Archive / E2E 40 / `migrate:fresh`.

## Gate de salida

- [x] Mass desactivar países: ids enviados quedan Inactive en BD y en
      table JSON; UI no miente sobre esas filas.
- [x] Feedback claro (conteo / error max 100); Provinces/Towns alineados
      si aplica.
- [x] Pest regresión bulk status (subconjunto + no tocados) verde.
- [x] (LOW) Index countries.view coherente con AdminOnly si lo tocáis.
- [x] Suite Country (+ Province/Town bulk) verde; Pint + PHPStan OK.
- [x] Sin tocar OpenSpec ni archive.

## Follow-up Luis (post-archive): select-all = consulta filtrada

- [x] `ServerTable` header select-all carga `ids_only` de toda la consulta
      (no solo pageSize 25); mass envía todos los ids; cap = EXPORT_MAX_ROWS.
- [x] `frontend.md` actualizado; tests ids_only + bulk 30 ids.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría con
énfasis en el bug de Luis) → 30-testing.
