# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2027-01-01-inventory-lots-nested-rows.md`.
Hoy `Pages/Inventory/Lots/Index.tsx` monta
`<ServerTable>` padre y, al desplegar, una
tabla HTML en un `<section>` debajo del
paginador. El design archivado
`c2026-12-30-inventory-lots-crud` dejó esa
excepción y anotó el riesgo.

Tabulator 6.5 (`tabulator-tables`) no tiene
módulo nativo de child-rows. El ejemplo
oficial Nested Tables usa `rowFormatter` +
`row.getElement()` + Tabulator hija; abrir y
cerrar lo gobierna la app (`row.reformat()`
y estado de la fila). Data Tree exige las
mismas columnas en padre e hijo: fuera.

Hoy `ServerTable.tsx` solo crea la columna
Acciones `if (rowActions)`. El
`ConfirmDialog` interno del wrapper se abre
si una `RowAction` declara `confirm`; el
Index de Lotes ya tiene su propio diálogo
con el código del lote.

E2E §4: **N/A**. Verificación UI: Pest de
fuente/Feature (D7).

R-URL-01: sin URIs nuevas. Endpoint de
sublíneas y JSON actuales se mantienen.

## Goals / Non-Goals

**Goals:**

- Sublíneas de Lotes dentro del ServerTable.
- Opción `nestedRows` reutilizable en
  ServerTable.
- Acordeón, chevron, vacío y fondo
  `#E6F6F2` según el brief.

**Non-Goals:**

- Reabrir CRUD, alta, código, histórico,
  delete, puesto o saldo.
- Data Tree; varios productos abiertos;
  clic en la fila padre.
- Aplicar ahora el anidamiento a otros
  Index.
- Segundo ServerTable paginado para hijas.
- Cambiar contrato JSON o rutas.
- Consumir `accordion: false` en este corte.

## Decisions

### D1 — Nested Tables, no Data Tree ni HTML fuera

- Mecanismo: patrón Nested Tables de
  Tabulator 6: `rowFormatter` añade un
  holder al `row.getElement()` y
  ServerTable instancia ahí una Tabulator
  hija con columnas propias.
- Abrir/cerrar: estado en ServerTable +
  `row.reformat()`. Al cerrar, destruir la
  instancia hija.
- Alternativa Data Tree: descartada
  (mismas columnas padre/hijo).
- Alternativa HTML/`<table>` dentro del
  formatter, sin Tabulator hija:
  descartada (Luis: usar lo que ya
  funciona en Tabulator; Nested Tables).
- Alternativa bloque HTML bajo el
  paginador: es el layout actual;
  descartada.

### D2 — Contrato opt-in `nestedRows`

`ServerTable` acepta `nestedRows` opcional.
Ausente = listado plano actual.

Tipo cerrado (`T` = fila padre, `U` = fila
hija):

```
nestedRows?: {
  load: (row: T) => Promise<U[]>;
  columns: ColumnDef[];
  rowActions?: (
    nested: U,
    parent: T,
  ) => Array<RowAction<U> | false>;
  emptyLabelKey: string;
  expandLabelKey: string;
  accordion?: boolean;
  reloadNonce?: number;
}
```

Obligatorios si se declara `nestedRows`:
`load`, `columns`, `emptyLabelKey`,
`expandLabelKey`. Opcionales: `rowActions`,
`accordion` (default `true`), `reloadNonce`.

- `load(row)`: el Index pide las hijas al
  expandir. ServerTable no conoce la URI
  de Lotes.
- `columns`: columnas de la hija (títulos
  i18n; fechas/números R-FE-04).
- `rowActions?(nested, parent)`: mismas
  `RowAction` que el padre (icono,
  tooltip, confirm, danger). El wrapper
  MAY interceptar `confirm` como en el
  padre. Lotes **no** usa `confirm` en
  la hija (D4).
- `emptyLabelKey`: aviso i18n si `load`
  devuelve `[]`. Sin fallback: es
  obligatorio.
- `expandLabelKey`: tooltip y
  `aria-label`/`title` del chevron. Sin
  fallback: es obligatorio. Lotes pasa
  `lotes_desplegar`.
- `accordion?`: default `true` (un padre
  abierto). `false` queda como extensión
  **no consumida** en este change; no
  exige test de `false`. Lotes usa el
  default.
- `reloadNonce?`: al cambiar, si hay un
  padre abierto, ServerTable vuelve a
  llamar `load` y refresca la hija.
  **No** cierra el acordeón.

Columna Acciones: se crea si hay
`rowActions` **o** `nestedRows`. Con solo
`nestedRows` (Lotes no declara
`rowActions` de padre) la columna existe
igual, con el chevron como único botón.
El chevron es el primer botón
(`ChevronRight` cerrado, `ChevronDown`
abierto). Lotes deja de declarar la
acción `expand`. Sin `nestedRows`,
Acciones no gana chevron.

Ancho: el chevron cuenta como un slot de
botón (`ACTIONS_SLOT_BUTTON`). El ancho
usa
`max(actionsColumnSlots, slotsPadre +
(nestedRows ? 1 : 0))`. Lotes no pasa
`rowActions` de padre: el ancho cubre al
menos el chevron, sin hueco de una
columna vacía.

`load` en curso: holder visible con
`t('cargando')`. Si `load` falla: toast
(mensaje del error o `error_carga`) y la
fila permanece cerrada.

Clics en chevron, botones de la hija y
el holder: `stopPropagation`. La fila
padre no tiene `rowClick` de despliegue.

Alternativa: Lotes instancia Tabulator
hija. Descartada (R-FE-07).
Alternativa: segundo `<ServerTable>`
paginado. Descartada (brief).
Alternativa: chevron declarado por el
Index. Descartada: el estado de
reformat vive en ServerTable; el
chevron reutilizable sale del wrapper.
Alternativa: `expandLabelKey` opcional
con fallback genérico. Descartada: el
tooltip quedaría implícito.

### D3 — Tabla hija

- Datos locales (`data` = resultado de
  `load`). Sin `ajaxURL`, sin paginación,
  sin toolbar, sin header filters, sin
  `persistKey`, sin export, sin mass
  actions. Sin `dataTree`.
- `layout: 'fitColumns'`.
- Estilo: clase propia del holder
  (p. ej. `tabulator-nested-holder`) en
  `tabulator-erp.css`. Fondo `#E6F6F2`.
  La fila madre conserva el fondo
  actual.
- i18n de la hija: mismos `langs` y
  `locale` que el padre (`buildTabulatorLang`
  + locale de sesión).
- La hija no es un Index: no exige
  contrato `*/table`.

### D4 — Index de Lotes

- Sigue `<ServerTable>` grano producto,
  `endpoint="/admin/stocks/lots/table"`,
  `persistKey="inventory.lots"`,
  columnas y filtros actuales.
- Declara `nestedRows`:
  - `load`: `GET
    /admin/stocks/lots/products/{id}/lots`
    (`getJson`); usa `data`.
  - `columns` hijas: `code`, `created_at`
    (`formatDate`), `balance`
    (`formatDecimal` 3), `locations`
    (nombre + saldo 3), Acciones.
  - `emptyLabelKey`: `lotes_sin_lotes`.
  - `expandLabelKey`: `lotes_desplegar`.
  - `rowActions` hijas: Ver si
    `can.viewAny` de props de página;
    Eliminar si `lot.can_delete`.
- **Camino único de borrado:** la acción
  Eliminar hija **no** declara `confirm`.
  Su `onClick` asigna `pendingDelete` del
  Index. El `ConfirmDialog` actual del
  Index se mantiene (`description` = código
  del lote). El diálogo interno de
  ServerTable no se usa en este delete.
  Alternativa (`confirm` en la hija y
  quitar el diálogo del Index):
  descartada; el confirm del wrapper solo
  admite `descriptionKey` i18n y hoy el
  Index muestra el código del lote.
- Quitar el `<section>` HTML bajo la
  tabla y el estado `expandedId` /
  `sublines` de la página.
- Tras delete con éxito: `reloadNonce`
  del padre (actualiza `lots_count`) y
  `nestedRows.reloadNonce` (recarga
  hijas). El producto sigue abierto si
  permanece en la página. No remontar
  con `key={refreshKey}`: eso cerraría
  el acordeón.
- Error de delete: sigue `errors.lot`.
- Sin `usePermissions`; flags `can` del
  controller.
- Conservar en el Index: `ServerTable`,
  `/admin/stocks/lots/table`,
  `/admin/stocks/lots/products/`,
  `canViewAny`, `lot.can_delete`,
  `canCreate`; sin `usePermissions` ni
  `RecordEditLayout`.

### D5 — Cierre del acordeón

Cerrar (destruir hija, chevron cerrado)
cuando:

- el actor reabre el mismo chevron;
- abre otro producto (`accordion`);
- cambia página, filtro de cabecera,
  orden, tamaño de página o filtros
  avanzados si los hubiera;
- el padre pide datos por cambio de
  consulta (página/filtro/orden/tamaño).

**No** cerrar por:

- clic dentro del holder verde;
- clic en la fila padre;
- `reloadNonce` del padre (prop ya
  existente de ServerTable);
- `nestedRows.reloadNonce`.

Si tras `reloadNonce` del padre el
producto abierto ya no está en la
página, cerrar.

### D6 — i18n, CSS, docs

- Reutilizar claves: `lotes_desplegar`,
  `lotes_sin_lotes`, `cargando`,
  `error_carga`, `codigo`, `fecha`,
  `saldo`, `lote_ubicaciones`,
  `acciones`, `ver_detalle`, `eliminar`.
- Chevron: `expandLabelKey` obligatorio
  (D2). Lotes: `lotes_desplegar`. El
  botón lleva `title` y `aria-label`
  con esa traducción.
- Color `#E6F6F2` solo en
  `tabulator-erp.css`.
- Actualizar `frontend.md` §3 y catálogo
  §4 (`nestedRows` opt-in).
- Ficha Inventory, glosario `nestedRows`.
  `module-map.md`: solo cita el change;
  sin dependencia nueva.

### D7 — Backend, tenancy y tests de fuente

- Sin migración, Policy, permiso, menú
  ni ruta nueva.
- Feature HTTP de Index, sublíneas,
  404 tenant y V-21 siguen vigentes;
  no relajarlos.
- E2E §4 N/A: cada scenario ADDED /
  MODIFIED de layout se cubre con Pest
  de fuente. Destinos:
  - `tests/Feature/Inventory/LotCrudTest.php`
    (adaptar «UI de Lotes y puesto…»);
  - `tests/Feature/Admin/ServerTableNestedRowsTest.php`
    (nuevo; fuente de `ServerTable.tsx`,
    Index Lotes, Modules Index y
    `tabulator-erp.css`).
- Aserciones mínimas ServerTable:
  - declara `nestedRows` y los campos
    de D2 (`load`, `columns`,
    `emptyLabelKey`, `expandLabelKey`,
    `accordion`, `reloadNonce`);
  - `rowFormatter` y `new Tabulator`;
  - no `dataTree`;
  - hija sin `ajaxURL`, paginación,
    toolbar, header filters,
    `persistKey`, export, mass actions;
  - hija con `langs` / `locale` del
    padre;
  - columna Acciones si `nestedRows`
    aunque no haya `rowActions`;
  - chevron con `expandLabelKey`,
    `title` y `aria-label`;
  - `stopPropagation` en holder/chevron;
  - cierre por página/filtro/orden/
    tamaño; `reloadNonce` no cierra;
  - `emptyLabelKey` / `lotes_sin_lotes`.
- Aserciones mínimas Index Lotes:
  - `nestedRows`, URI de sublíneas,
    `lotes_sin_lotes`, `lotes_desplegar`;
  - sin `<section>` ni `<table>` HTML
    de sublíneas, sin `expandedId`,
    sin `key={refreshKey}`;
  - `reloadNonce` padre y
    `nestedRows.reloadNonce`;
  - ConfirmDialog del Index; Eliminar
    hija sin `confirm`;
  - no importa `tabulator-tables`;
  - conserva aserciones actuales de
    `LotCrudTest` (D4).
- CSS: `#E6F6F2` en `tabulator-erp.css`.
- Modules Index (u otro plano): no
  declara `nestedRows`.
- Tras apply: `npm run typecheck`,
  `npm run lint`, `npm run build`,
  Pint, PHPStan,
  `openspec validate … --strict`.

## Excepciones a standards

Ninguna. La excepción archivada
(sublíneas fuera de Tabulator) se
retira: el Index sigue siendo
ServerTable y las hijas las crea el
mismo wrapper. La hija no paginada
queda documentada en `frontend.md`
como parte de `nestedRows`, no como
listado Index.

## Risks / Trade-offs

- [Fuga de instancias hijas] →
  destruir Tabulator hija al cerrar,
  al `reformat` y al destruir el padre.
- [Remount `key` cierra el acordeón] →
  D4: `reloadNonce`, no `key`.
- [`reloadNonce` confundido con cambio
  de consulta] → D5: no cierra.
- [Doble ConfirmDialog] → D4: un solo
  camino, diálogo del Index.
- [Altura de fila Tabulator] →
  `row.reformat()` tras montar la hija
  para recalcular el layout.
- [Clic en hija dispara padre] →
  `stopPropagation` en holder y
  acciones (D2).
- [Tests UI sin browser] → asserts de
  fuente D7 + Feature HTTP existentes;
  E2E §4 N/A.

## Migration Plan

- Sin esquema ni seed. Solo frontend,
  CSS y docs de contrato ServerTable.
- Rollback: revertir Index, ServerTable
  y CSS; el bloque HTML actual vuelve.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. El brief cerró Nested Tables
frente a Data Tree, acordeón, chevron,
vacío, color, recarga por endpoint y
alcance solo Lotes + opción
reutilizable. Gate A cierra el
contrato `nestedRows`, el camino de
ConfirmDialog y la cobertura de tests
de fuente.
