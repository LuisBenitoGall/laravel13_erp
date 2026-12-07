Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-07-numbering-patterns-products
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (concurrencia / stub NULL / EntityCompleteness).
No reabran diseño.
Contrato: `openspec/changes/c2026-12-07-numbering-patterns-products/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Rigor

- Cada fix con evidencia Pest (red→green donde aplique).
- Suite filtrada verde + Pint dirty + PHPStan en tocados.
- Sin alcance extra (otros doc_types, UI nueva, E2E 40).
- **Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Change OK en lo esencial: `numbering_patterns`, alter `document_numbers`,
`NumberingService` + `AllocateDocumentNumber`, CRUD Catalog
`ProductPattern*`, Product `ref`/`manual_ref` Edit-only, menú V-21,
docs, suite Numbering + ProductPattern + ModuleAccess + ProductRef
50/50.

Quedan observaciones LOW del 25:

1. Test de «concurrencia» = dos `next()` secuenciales en la misma TX;
   la spec pide dos procesos / sin colisión con `FOR UPDATE`.
2. Unique `(company_id, doc_type, pattern_id, period)` con NULLs:
   residual MySQL en el **stub legacy** (primera emisión sin fila
   contador y sin lock de patrón). Camino producto con patrón Active
   ya serializa vía `lockPattern`.
3. Opción A (HTTP Catalog / model Admin): tasks pedían excluir/mapear
   en `EntityCompletenessTest`; se implementó A **sin** tocar el test.

## Qué hacer (LOW)

### 1. Endurecer evidencia de contención (patrón producto) — obligatorio

Archivo: `tests/Feature/Admin/NumberingServiceTest.php`
(+ `NumberingService` solo si hace falta un ancla de lock explícita).

Objetivo: demostrar que dos emisiones del **mismo patrón** no pueden
obtener la misma secuencia cuando hay contención real en la **primera**
emisión (sin fila en `document_numbers`) y en emisiones siguientes.

Aceptable (elige la más fuerte portable en Windows/Laragon):

- **Preferido:** test que fuerce dos transacciones concurrentes (p. ej.
  dos conexiones PDO / procesos) sobre el mismo `pattern_id` y assert
  secuencias `{1,2}` sin duplicar `formatted`; **o**
- Si fork/paralelismo no es fiable aquí: documentar en el test por qué
  y endurecer el camino serializado:
  - assert de que tras dos `next()` el contador es 2 y los formatted
    son distintos;
  - caso **primera emisión** (patrón nuevo, cero filas contador) +
    segunda emisión inmediata;
  - caso stub legacy (`pattern_id` null) solo como regresión de no
    colisión **si** aplicáis el fix del punto 2.

No basta el comentario «simula contención» con dos llamadas en serie
sin anclar el invariante del lock del patrón (o del stub endurecido).

No cambies la semántica D3 (period null = sin reinicio; productos
siempre con patrón).

### 2. Stub legacy: primera emisión sin carrera / unique NULL — obligatorio

Problema: con `pattern === null`, `lockPattern` no bloquea ninguna
fila; dos TX pueden ver `document_numbers` vacío e insertar. En MySQL,
unique con `pattern_id`/`period` NULL no serializa esas filas.

En `app/Domains/Admin/Services/NumberingService.php`:

Antes de `incrementCounter(..., null)` en el camino stub, **serializar**
la primera emisión de forma segura, p. ej.:

- `lockForUpdate` de una fila ancla del tenant (`companies` /
  `CurrentCompany`), **o**
- advisory lock acotado a `(company_id, doc_type)` stub,

y luego el `FOR UPDATE` / insert del contador como ahora.

Requisitos:

- Dos emisiones stub del mismo `(company, doc_type)` → secuencias
  distintas consecutivas; sin depender de que MySQL trate NULL=NULL
  en el unique.
- No romper FK `pattern_id` ni el unique con patrón real.
- No inventar `period = ''` ni generated column **salvo** que el
  design lo permita y lo justifiquéis en comentario de tasks (preferid
  lock de ancla; es menos invasivo).
- Productos con patrón Active: comportamiento actual intacto
  (`lockPattern` + contador).

Test: ampliar `NumberingServiceTest` stub (el de `invoice`/`order`)
para cubrir al menos dos `next()` del mismo doc_type stub y, si podéis,
el escenario «contador aún inexistente».

### 3. EntityCompleteness — opción A cerrada — obligatorio

Tasks (nota A/B): model Admin `NumberingPattern`, HTTP en Catalog
`ProductPattern*`. Opción A = mantener así **y** excluir/mapear el
model en el test de completitud.

- Localizad `EntityCompletenessTest` (o el mapa de excepciones que use
  el repo).
- Excluir / mapear `NumberingPattern` → artefactos Catalog
  `ProductPattern*` (o la convención ya usada para otros models Admin
  con HTTP en otro dominio).
- El test no debe exigir
  `Admin/.../NumberingPatternController` (etc.) inexistentes a propósito.
- No mováis el CRUD a Admin (eso sería B; fuera de alcance).

## Verificación

```text
php artisan test --compact tests/Feature/Admin/NumberingServiceTest.php tests/Feature/Admin/ProductPatternTest.php tests/Feature/Admin/ProductRefTest.php tests/Feature/Admin/ProductPatternsModuleAccessTest.php
```

Si tocáis EntityCompleteness, añadid ese fichero al filtro.

Pint dirty PHP. PHPStan en tocados.

## Fuera de alcance

- Otros `doc_type` (invoice/order UI), series, preferencia usuario.
- Reabrir design / límites de segmentos / opción B colisión `ref`.
- Mover HTTP patrones a Admin.
- Archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Evidencia Pest de no-colisión bajo contención (patrón; stub si
      aplica el lock).
- [ ] Stub: primera emisión serializada; unique NULL no es la única
      defensa.
- [ ] `EntityCompletenessTest` alineado a opción A (sin falsos rojos
      por HTTP Admin ausente).
- [ ] Suite filtrada verde; Pint + PHPStan OK.
- [ ] Sin tocar artefactos OpenSpec ni archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría) →
30-testing.
