# Gate A — c2027-01-01-inventory-lots-nested-rows

- **Dictamen:** OK (ronda 2)
- **Fecha:** 2027-01-01
- **Rama:** `c2027-01-01-inventory-lots-nested-rows`
- **Revisor:** Test Architecture (Gate A, solo lectura)

## Resultado de `openspec validate`

`openspec validate c2027-01-01-inventory-lots-nested-rows --strict` → **Change 'c2027-01-01-inventory-lots-nested-rows' is valid**.

## Alcance revisado

Brief `docs/prompts/c2027-01-01-inventory-lots-nested-rows.md`, `proposal.md`,
`design.md` (D1–D7), `specs/inventory-lots/spec.md`,
`specs/server-table-reference/spec.md`, `tasks.md`, ficha
`docs/modules/Inventory.md`, y código real que se va a tocar:
`resources/js/components/Table/ServerTable.tsx`,
`resources/js/pages/Inventory/Lots/Index.tsx`,
`resources/css/tabulator-erp.css`,
`app/Domains/Inventory/Http/Controllers/LotController.php`,
`routes/domains/inventory.php`,
`tests/Feature/Inventory/LotCrudTest.php`,
`tests/Architecture/I18nJsonTest.php`,
`tests/Architecture/ServerTableEndpointPrefixTest.php`,
`tests/Architecture/EntityCompletenessTest.php`.

Trazabilidad brief → artefactos: todos los Goals/NonGoals y las notas de
comportamiento del brief están recogidos (Nested Tables, un producto abierto,
solo chevron, vacío con aviso, `#E6F6F2`, endpoint actual sin meter lotes en el
JSON padre, cierre por página/filtro/orden, recarga tras delete, clics en el
bloque verde no cierran, listados planos sin cambios). No hay pérdidas de
contenido respecto al brief. Backend, rutas, permisos y contrato JSON quedan
fuera de alcance de forma coherente (V-21 y R-TEN-05 se mantienen; R-URL-01
sin URIs nuevas).

## Correcciones antes de apply

### 1. Faltan tasks de test que cubran los scenarios ADDED de `nestedRows` y del acordeón

- **Artefacto:** `tasks.md` (§3.3, §3.4, §3.5, §5.1, §5.2) y `design.md` D7.
- **Evidencia:**
  - Varios scenarios de `specs/server-table-reference/spec.md` y
    `specs/inventory-lots/spec.md` quedan solo como «Verificar fuente» dentro
    de tasks de implementación (3.3 y 3.4), sin una task de test que obligue a
    dejarlos asertados.
  - La única task de test de `ServerTable` es 5.2: «Test de fuente ServerTable:
    `nestedRows`, Nested Tables, R-FE-07». No exige comprobar:
    - que no se activa Data Tree (`dataTree`);
    - que la hija no lleva `ajaxURL`/paginación/toolbar/header filters/
      `persistKey`/export/mass actions;
    - accordion (abrir otro cierra el primero; reabrir el mismo cierra; clic
      en fila padre no abre/cierra; clic dentro del holder no cierra);
    - cierre al cambiar página/filtro/orden/tamaño;
    - `emptyLabelKey`/aviso de vacío;
    - `reloadNonce` anidado y permanencia abierta tras delete (sin `key`);
    - color `#E6F6F2` en `tabulator-erp.css`;
    - que la hija recibe `langs`/`locale` del padre (D3).
  - En este proyecto el E2E §4 es N/A, por lo que la vía de verificación es
    Pest de fuente/Feature; si no se pide explícitamente en tasks, 20 puede
    implementar sin tests y Gate B tendrá huecos de matriz.
- **Qué debe cambiar 10:** añadir en `tasks.md` §5 task(s) concretas (con
  fichero destino y aserciones esperadas, p. ej. ampliar `LotCrudTest` y/o un
  test Unit/Feature de fuente de `ServerTable`) que cubran cada scenario de
  los specs; y hacer que 3.3/3.4/3.5/4.1/4.2 remitan a esas aserciones en vez
  de un «Verificar fuente» genérico. Reflejar la lista en D7.

### 2. Contrato de `nestedRows` incompleto/inconsistente entre D2, D6 y task 3.1

- **Artefacto:** `design.md` D2 (§ «Campos», líneas 70–110) y D6 (líneas
  198–204); `tasks.md` 3.1.
- **Evidencia:**
  - D6 y task 3.1 incluyen `expandLabelKey` dentro de `nestedRows`, pero la
    lista de «Campos» de D2 no lo recoge.
  - D2 no fija si `expandLabelKey`/`emptyLabelKey` son obligatorias u
    opcionales ni su fallback (D6 dice «default futuro»), y no concreta el
    tipo de la config (`load(row: T): Promise<U[]>`; `columns: ColumnDef[]`;
    `rowActions?: (nested: U, parent: T) => Array<RowAction<U> | false>`).
  - D2 dice que con `nestedRows` se inyecta el chevron como primer botón de
    Acciones y que Lotes deja de declarar la acción `expand` en `rowActions`,
    pero el código real (`ServerTable.tsx` líneas 644–654) solo crea la
    columna Acciones `if (rowActions)`. No queda escrito que `nestedRows`
    deba crear por sí sola la columna Acciones aunque no haya `rowActions`.
  - Tampoco se dice cómo afecta el chevron inyectado a
    `actionsColumnSlots`/ancho de la columna (requisito vigente «Ancho de
    columna Acciones ajustado al contenido» de `server-table-reference`).
- **Qué debe cambiar 10:** completar D2 con la lista cerrada de campos
  (incluido `expandLabelKey`), tipos y obligatoriedad, la regla de creación de
  la columna Acciones con solo chevron y el efecto en `actionsColumnSlots`;
  alinear D6 y task 3.1 con ese contrato.

### 3. Ambigüedad en el borrado de sublínea: `confirm` de `RowAction` vs `ConfirmDialog` del Index

- **Artefacto:** `design.md` D2 (líneas 82–84) y D4 (líneas 153–156);
  `tasks.md` 4.1/4.2.
- **Evidencia:**
  - D2 dice que `rowActions?(nested, parent)` usa las «mismas `RowAction` que
    el padre (icono, tooltip, confirm, danger)».
  - D4 dice: «ConfirmDialog de delete sigue en el Index».
  - En el código real, si una acción declara `confirm`, `ServerTable` intercepta
    el clic y abre su propio `ConfirmDialog` interno (`ServerTable.tsx` líneas
    779–795); el `onClick` de la acción no se ejecuta hasta confirmar. Si Lotes
    mantiene su `ConfirmDialog` y además pone `confirm` en la acción hija, su
    estado `pendingDelete` no llega a usarse; si no lo pone, la rama de
    `confirm` de las acciones hijas queda sin uso en este change. No queda
    escrito cuál de los dos caminos debe implementar 20.
- **Qué debe cambiar 10:** decidir y escribir en D4/D2 el camino único para
  Lotes (recomendado: la acción Eliminar hija no lleva `confirm` y su `onClick`
  fija el `pendingDelete` del Index, conservando el `ConfirmDialog` actual, o
  bien se usa el `confirm` de `ServerTable` y se elimina el del Index) y
  ajustar tasks 4.1/4.2 y el test de contrato correspondiente.

### 4. Tasks de verificación sin checks de frontend (TSX/CSS)

- **Artefacto:** `tasks.md` 5.4.
- **Evidencia:** la task 5.4 solo pide Pint + PHPStan + `openspec validate`
  (sin `--strict`), pero el change es íntegramente frontend (TSX/TS estricto +
  CSS) y el repo/CI define `npm run typecheck`, `npm run lint`, `npm run build`
  (`package.json` scripts y `.github/workflows/ci.yml`). Un error de tipos en
  los genéricos de `nestedRows` o en los imports de Lotes no lo detectaría
  Pint/PHPStan.
- **Qué debe cambiar 10:** ampliar task 5.4 (o añadir 5.6) con
  `npm run typecheck`, `npm run lint` y `npm run build`, y usar
  `openspec validate c2027-01-01-inventory-lots-nested-rows --strict`.

## Observaciones no bloqueantes

- **R-TEN-05 / V-21 / R-URL-01:** correctos. No hay migración, ruta nueva ni
  cambio de contrato JSON; las rutas siguen bajo `/admin/stocks/lots*` con
  `module:stocks` y los Feature existentes de aislamiento, 404 tenant/flag,
  V-21 y `AdminUriPrefixTest` siguen vigentes. El `load` de la hija usa el
  endpoint actual `/admin/stocks/lots/products/{product}/lots` bajo `/admin`.
- **MySQL vs SQLite:** no aplica; no hay cambios de esquema ni SQL nuevo. No
  hace falta reset de BD (`migrate:fresh` sigue prohibido).
- **i18n:** las claves reutilizadas (`lotes_desplegar`, `lotes_sin_lotes`,
  `cargando`, `error_carga`, `codigo`, `fecha`, `saldo`, `lote_ubicaciones`,
  `acciones`, `ver_detalle`, `eliminar`) existen en `es/en/ca` y
  `I18nJsonTest` no debería romperse si no se añaden claves nuevas. Si 20
  añade alguna, debe ir en los tres JSON y en orden A–Z. Asegurar que la
  Tabulator hija recibe `langs`/`locale` del padre (D3) y que el tooltip del
  chevron sale de `lotes_desplegar` con `aria-label`/`title` accesibles.
- **Impacto en tests existentes:** `LotCrudTest` «UI de Lotes y puesto cumple
  el contrato» sigue siendo compatible con el Index nuevo si se conservan
  `ServerTable`, `/admin/stocks/lots/table`, `/admin/stocks/lots/products/`,
  `canViewAny`, `lot.can_delete`, `canCreate` y la ausencia de
  `usePermissions`/`RecordEditLayout`; la adaptación de task 5.1 debe añadir
  aserciones de `nestedRows` y de ausencia de `<section>`/`<table>` HTML de
  sublíneas, sin relajar las existentes. `ServerTableEndpointPrefixTest`,
  `EntityCompletenessTest` y `I18nJsonTest` no se ven afectados por el diseño
  propuesto.
- **`accordion: false`:** D2 ofrece `accordion?` con default `true` y permite
  `false`, pero el brief y este change solo necesitan un producto abierto y no
  se usa `false`. Si se mantiene la opción, dejarla declarada como extensión
  no consumida y no exigir test de `false` en este corte; si se quiere evitar
  superficie sin uso, quitarla del contrato.
- **D4/D5 `reloadNonce`:** D4 deja claro que tras delete con éxito el producto
  sigue abierto si permanece en la página y que el padre se refresca por
  `reloadNonce` (no por `key`), mientras D5 cierra por «cambio de consulta».
  Asegurar en implementación/tests que el `reloadNonce` del padre no dispara
  el cierre del acordeón por confundirse con cambio de página/filtro/orden.
- **`frontend.md`:** la actualización de §3 y catálogo §4 (task 1.3) está
  pendiente de apply y es coherente con el requisito «Norma frontend filas
  anidadas» del delta de `server-table-reference`; el catálogo debe mencionar
  `nestedRows` como opt-in.
- **Nota de proceso:** `docs/modules/Inventory.md`, `docs/standards/glossary.md`
  y `docs/standards/module-map.md` ya aparecen modificados en la rama
  (tasks 1.1/1.2 aún sin marcar). No es bloqueo, pero 20 debe marcarlas tras
  verificar su texto contra specs/design.

## Ronda 2

Revisión de las correcciones de la ronda 1 sobre los artefactos actuales
(`proposal.md`, `design.md`, specs y `tasks.md`) y el código real.

`openspec validate c2027-01-01-inventory-lots-nested-rows --strict` →
**Change 'c2027-01-01-inventory-lots-nested-rows' is valid**.

### Correcciones de la ronda 1: estado

1. **Tasks de test para scenarios ADDED y acordeón — RESUELTA.**
   `tasks.md` §5.2 crea `tests/Feature/Admin/ServerTableNestedRowsTest.php` con
   aserciones de contrato D2, Nested Tables/`rowFormatter`/`new Tabulator`, no
   `dataTree`, hija sin paginación/toolbar/filtros/`persistKey`/export/mass
   actions, `langs`/`locale`, Acciones con solo `nestedRows`, chevron accesible,
   acordeón y cierres D5, `reloadNonce` no cierra, `emptyLabelKey`, `#E6F6F2` y
   Modules sin `nestedRows`; 5.1 adapta `LotCrudTest`; 3.1–3.5 y 4.1–4.2 remiten
   a las aserciones D7. `design.md` D7 lista las aserciones mínimas y los
   ficheros destino. Cobertura de los scenarios del delta trazable a tasks.

2. **Contrato `nestedRows` en D2/D6/3.1 — RESUELTA.**
   D2 contiene tipo cerrado con `load`, `columns`, `rowActions?`,
   `emptyLabelKey`, `expandLabelKey`, `accordion?` (default `true`, `false` no
   consumido) y `reloadNonce?`, con obligatoriedad explícita, regla de creación
   de la columna Acciones cuando hay `nestedRows` aunque no haya `rowActions`,
   chevron como primer botón y efecto en `actionsColumnSlots`/ancho. D6 y task
   3.1 alineados.

3. **Camino único de borrado — RESUELTA.**
   D2 indica que el wrapper puede interceptar `confirm` como en el padre pero
   Lotes no lo usa en la hija; D4 fija el camino único: acción Eliminar hija
   sin `confirm`, `onClick` asigna `pendingDelete` y se conserva el
   `ConfirmDialog` del Index con `description` = código del lote. Tasks 4.1 y
   4.2 y D7 coherentes (test de Eliminar sin `confirm` y ConfirmDialog del
   Index).

4. **Checks de frontend en cierre — RESUELTA.**
   Task 5.4 incluye `npm run typecheck`, `npm run lint`, `npm run build`,
   Pint, PHPStan y `openspec validate c2027-01-01-inventory-lots-nested-rows
   --strict`; los scripts existen en `package.json`.

### Resto de comprobaciones

- Brief → artefactos: sin pérdidas ni invenciones; Goals/NonGoals del brief
  siguen cubiertos (Nested Tables, acordeón, solo chevron, vacío, `#E6F6F2`,
  endpoint actual, cierre por página/filtro/orden, recarga tras delete, clics
  en bloque verde no cierran, listados planos sin cambios).
- Tenancy/V-21/R-TEN-05/R-URL-01: sin migración, ruta, permiso, Policy ni
  cambio de contrato JSON; rutas existentes bajo `/admin/stocks/lots*` y
  `module:stocks`. Feature existentes de aislamiento y `AdminUriPrefixTest`
  vigentes.
- i18n: claves reutilizadas existen en `es/en/ca` (`lotes_desplegar`,
  `lotes_sin_lotes`, `cargando`, `error_carga`, etc.); `I18nJsonTest` y el
  test de claves de `LotCrudTest` cubren regresiones.
- Código real contrastado: `ServerTable.tsx` confirma que hoy la columna
  Acciones solo se crea con `rowActions`, que `confirm` abre el diálogo interno
  y que `actionsColumnSlots` usa `ACTIONS_SLOT_BUTTON`/`ACTIONS_DEFAULT_SLOTS`;
  `Lots/Index.tsx` confirma `<section>`/`<table>` HTML, `expandedId`,
  `refreshKey` y `ConfirmDialog` actual; `tabulator-erp.css` existe.
- MySQL vs SQLite: no aplica; sin esquema ni SQL nuevos.

### Observaciones no bloqueantes (ronda 2)

- **Ancho de Acciones en D2:** la fórmula
  `max(actionsColumnSlots, slotsPadre + (nestedRows ? 1 : 0))` usa
  `slotsPadre` sin definirlo y, con el default actual
  `actionsColumnSlots = ACTIONS_DEFAULT_SLOTS (4)`, Lotes no obtendría el
  «sin hueco de una columna vacía» salvo que pase `actionsColumnSlots={1}` o
  se compute `slotsPadre` de las acciones padre. 20 debe concretar en
  implementación (y en el test de fuente si procede) sin cambiar specs.
- **D7/5.2, aserciones adicionales recomendadas:** añadir comprobación
  explícita de que el clic en la fila padre no dispara apertura/cierre, y del
  estado de carga (`cargando`) y error de `load` (toast + fila cerrada), para
  cerrar del todo el contrato D2.
- **Tasks 1.1/1.2/1.3:** las modificaciones en `docs/modules/Inventory.md`,
  `docs/standards/glossary.md` y `docs/standards/module-map.md` ya están en la
  rama; `frontend.md` §3/§4 (1.3) queda pendiente de apply. 20 debe marcar
  las tasks tras verificar el texto.

### Dictamen de ronda 2

**OK.** Las cuatro correcciones de la ronda 1 están resueltas en artefactos y
el change es válido en `openspec validate --strict`. Sin bloqueos para
`/test-design`.
