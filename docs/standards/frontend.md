# Frontend — design system, componentes y patrones

> Documento normativo. Templates de código en
> [templates-frontend.md](templates-frontend.md). Librerías: [libraries.md](libraries.md) §2.

## 1. Estructura de `resources/js`

```
resources/js/
  app.tsx · ssr.tsx
  Layouts/
    AppLayout.tsx            # Sidebar data-driven + Topbar (selector empresa, buscador,
                             # notificaciones realtime, idioma, usuario)
    AuthLayout.tsx · PortalLayout.tsx
  Components/                # SOLO componentes reutilizables entre dominios (catálogo §4)
    Table/ · Form/ · Records/ · Feedback/ · ui/ (shadcn)
  Pages/<Dominio>/<Entidad>/{Index,Create,Edit,Show}.tsx
  Pages/<Dominio>/<Entidad>/components/   # componentes privados de la entidad
  hooks/                     # usePermissions, useCurrentCompany, useServerTable...
  lib/                       # format (importes/fechas es-ES), iban, line-calc, cn
  types/                     # <dominio>.d.ts espejo de Resources + shared.d.ts
  locales/                   # i18n front (es, en, ca) — claves compartidas con lang/
```

Reglas:
- **R-FE-01** TypeScript estricto (`strict: true`); prohibido `any` salvo justificación puntual comentada.
- **R-FE-02** Un componente se promociona de `Pages/**/components/` a `Components/` cuando lo usan ≥2 dominios; al promocionarlo se documenta en el catálogo (§4).
- **R-FE-03** Nada de axios/fetch manual contra endpoints propios: la navegación y mutación van por Inertia (`router`, `useForm`). Excepciones: el ajax interno de Tabulator (§3), toggle/acciones async de fila vía `lib/http` (`patchJson`), y descargas de ficheros.
- **R-FE-04** Importes y fechas SIEMPRE con `lib/format` (decimales 3 venta / 4 coste
  compra / 2 totales-contabilidad). Fechas UI: mapa `DATE_FORMATS` en `lib/format.ts`
  (`es`/`ca` → `dd/mm/yyyy`, `en` → `yyyy/mm/dd`; ampliar al añadir locale). Prohibido
  `toFixed`/`toLocaleString` sueltos. En ServerTable, fechas y valores numéricos
  **siempre** con cabecera centrada y valor a la derecha: declarar
  `headerFilterKind: 'date'|'number'` o `valueKind: 'date'|'number'` (ServerTable
  fuerza `headerHozAlign: 'center'` + `hozAlign: 'right'`). Header filter `date` =
  **un control** en cabecera que abre panel Desde/Hasta etiquetado (no dos
  datepickers apilados en la fila); `date_between` + ISO `yyyy-MM-dd` en
  `filter[]`; resumen UI según locale.
- **R-FE-05** Toda cadena visible con i18n (`t('nombre')` / `__('guardar')`); cero
  literales. Claves en **castellano snake_case** (`^[a-z0-9_]+$`), sin puntos ni inglés
  jerárquico: genéricos reutilizables (`nombre`, `email`, `crear`); específicas solo si
  el texto no es el genérico (`nombre_comercial`, `empresa_nueva`); familias por prefijo
  (`usuario_nuevo`, `modulo_crear`). Locales: `config/i18n.php` (`es` default, `en`,
  `ca`). Fuente única: `lang/{locale}.json` (mismas claves; **orden A–Z**). Preferencia
  en `users.locale` + `LanguageSwitcher`. Texto nuevo = clave en **todos** los locales.
  Rule Cursor `i18n.mdc`; CI en `tests/Architecture/I18nJsonTest.php`.
- **R-FE-06** Las acciones se ocultan según `usePermissions()`, pero la barrera real es la Policy del backend (la UI nunca es la única defensa).
- **R-FE-08** Campos de texto (`text`, `email`, `password`, `search`, `tel`, `url`) usan
  `Components/ui/input` (`Input`), nunca un `<input>` HTML suelto. El kit aplica
  `maxLength={255}` por defecto (`DEFAULT_INPUT_MAX_LENGTH`); si el campo es más corto,
  se pasa `maxLength` explícito **y** el FormRequest declara el mismo `max:*`. Controles
  no texto (`checkbox`, `radio`, `hidden`, `file`, `submit`, `button`) no usan este
  Input. **Textarea / Wysiwyg quedan fuera** de R-FE-08 (límites propios cuando existan).
- **R-FE-09** Acciones **dentro del form** (Guardar, Cancelar, …): siempre alineadas a la
  **derecha** vía `Form/FormActions` (`justify-end`). Orden habitual: Cancelar (secondary)
  → Guardar (primary). Prohibido mezclar formularios con acciones a la izquierda y otros
  a la derecha. `DialogFooter` ya alinea a la derecha; en páginas Create/Edit usar
  `FormActions`. ≠ `ViewActionBar` (chrome Volver/CTAs de página).
- **R-FE-10** Toda acción asíncrona con persistencia (toggle, featured, delete,
  bulk status, etc.) SHALL actualizar la UI in situ (`row.update`, helpers de
  `RowActionContext`, parche local) y SHALL NOT recargar la vista ni remontar
  `<ServerTable>` (`key={tableKey}` / `router.reload`) salvo que el change o
  Luis indiquen expresamente que debe recargar.

## 2. Design system

- Base **shadcn/ui** (Radix + Tailwind 4): los componentes se copian a `Components/ui/` y se
  ajustan a los tokens del proyecto. No se instalan kits alternativos.
- **Plantilla de referencia (decisión 2026-07-14)**: [shadcn-admin](https://github.com/satnaing/shadcn-admin)
  (satnaing, MIT) — mismo motor que el nuestro (shadcn/ui + Radix + Tailwind), Vite/React/TS
  sin Next.js, iconos Lucide, claro/oscuro por tokens, sidebar data-driven y paleta de
  comandos ⌘K. Se usa como **referencia de adaptación**: se copian sus patrones visuales a
  `Components/`/`Layouts/AppLayout.tsx`, nunca se clona como scaffold completo — se descartan
  su router (TanStack Router) y su integración de auth (Clerk), sustituidos por Inertia y el
  auth propio del proyecto.
- Tokens (colores, radios, spacing, tipografía) en CSS variables (`app.css` con `@theme` de
  Tailwind 4). Tema de marca único y fijo del proyecto — sin theming completo por tenant
  (ver branding más abajo).
- **Color por módulo conservado** (decisión 2026-07-14, continuidad deliberada con
  Inspinia/v1): el `color`/`icon` de cada `Module` (R-AUT-07) tiñe su entrada en el sidebar
  — única variación de color "por dominio" dentro de un tema por lo demás único.
- **Branding por tenant limitado al logo** (decisión 2026-07-14): cada empresa puede traer
  su logo, mostrado en el chrome de la app (topbar/sidebar) y en las plantillas de
  documentos/PDF. Sin colores ni tipografía por tenant — simplifica los tokens (no hace
  falta que sean sobreescribibles en runtime más allá del logo).
- Densidad **compacta** por defecto: esto es un ERP de trabajo intensivo con tablas; se
  prima información por pantalla sobre aire (tamaño base 14px, filas de tabla ~32px).
- Modo claro es el principal; el oscuro se soporta desde el día 1 vía tokens (no colores
  hardcodeados en componentes).
- Iconos: exclusivamente `lucide-react` (coincide con la plantilla de referencia).

## 3. `<ServerTable>` — contrato estándar de listados (Tabulator)

**Decisión (2026-07-14): Tabulator** es el motor de los ~123 listados server-side
(sustituye a TanStack Table de la visión inicial). Tabulator no es React-nativo: se envuelve
UNA vez en `Components/Table/ServerTable.tsx` y **ningún módulo instancia Tabulator
directamente** (R-FE-07).

### 3.1 Contrato backend (el "API de tablas")

Cada listado expone un endpoint JSON convencional, hermano de su ruta index:

```
GET /sales/budgets/table?page=2&size=25&sort=[{"field":"date","dir":"desc"}]
                        &filter=[{"field":"status","type":"=","value":"confirmed"}]
→ 200 {
    "data":      [ ...filas del Resource de índice... ],
    "last_page": 14,
    "total":     332
  }
```

- Params y respuesta siguen el protocolo remoto de Tabulator (`page/size/sort/filter`,
  respuesta `data + last_page`); `total` se añade para el contador. `filter`/`sort`
  pueden llegar como JSON string (ServerTable) o array; `TableRequest` los normaliza.
- El endpoint lo sirve el método `table()` del controller usando **`TableRequest`**
  (valida/whitelista campos de sort y filtro) + **`TableBuilder`** (service de `Support`
  que aplica filtros declarados, sort, paginación sobre un builder ya tenant-scoped).
- Filtros y columnas ordenables son **whitelist explícita** en el TableRequest de la
  entidad: nunca se aplica al query un campo no declarado (inyección de columnas).
- Export = mismo endpoint con `?export=xlsx|csv|pdf`, mismos filtros/sort, **sin
  paginación UI**. Cap sync: `TableRequest::EXPORT_MAX_ROWS` (5000); si se supera → 422.
  Excel/CSV vía `maatwebsite/excel`; PDF vía `barryvdh/laravel-dompdf`. Cola si un change
  futuro supera el umbral de catálogo grande.
- Ruta con nombre `<módulo>.<entidad>.table`, protegida por la misma Policy que `index`.

### 3.2 Contrato frontend (referencia: Admin Modules Index)

```tsx
<ServerTable<ModuleRow>
  endpoint="/admin/modules/table"
  columns={columns}            // ColumnDef: title i18n, headerFilterKind string|select|date|number
  persistKey="admin.modules"   // localStorage erp.table.<persistKey>.<userId>
  exportable                   // toolbar Excel + PDF
  rowActions={(row) => [       // columna Acciones derecha; Delete último + ConfirmDialog
    { id: 'edit', icon: Pencil, labelKey: 'editar', onClick: () => router.visit(...) },
  ]}
/>
```

Obligatorio en todo Index/CRUD salvo excepción escrita en el design del change
(excepciones vigentes: Directorio de empresas; **Galería** `/admin/gallery` =
grid mediático 6 cols, sin ServerTable — `c2026-11-20-admin-gallery`):

1. **Header filters** tipados por columna (`headerFilterKind`); serializan al canal
   `filter[]` (mismo que advanced search). Controles de filtro con borde suave
   y **misma altura** (`--st-hf-height` en `tabulator-erp.css`: input, select y
   trigger date); solo columnas con filtro. `date` → un trigger → panel
   Desde/Hasta; payload `type: date_between`, `value: { from, to }` ISO día.
2. **Columna Acciones** vía `rowActions`: título centrado (i18n `acciones` → «Acciones»
   / mayúscula inicial en todos los labels de columna), iconos + tooltip i18n; botones
   con fondo primario de marca (`brand` / `#10A37F`); Delete último si existe (rojo pastel `#fee2e2` /
   `#b91c1c`). Si el Index declara toggle activo/inactivo: **primero a la izquierda**
   (`kind: 'toggle'`), misma altura que el botón icono (`--st-action-size`), persistencia
   async sin recarga (JSON + `row.update` / `RowActionContext`, R-FE-10). **El set
   de botones lo decide Luis** en cada Index futuro. **Prohibido** mostrar columna
   `slug` en listados ServerTable (sí en formularios). Referencia Modules: `name`,
   `color`, `icon`, `level`, `created_at`, `status` + Acciones (toggle + Edit).
3. **Toolbar**: `[massActions?] [Mostrar/ocultar columnas] [page size] [export?]
   [toolbarExtra]`. Persistencia solo localStorage (no BD).
4. **Mass actions (opt-in)**: prop `massActions?: MassAction[]` — lista dinámica
   declarada por el Index. Con lista no vacía: checkbox como **primera columna**
   (no ocultable) + desplegable a la **izquierda** de «Mostrar/ocultar columnas»,
   `disabled` si no hay filas marcadas. Checkbox de cabecera = **toda la consulta
   filtrada** (`GET …/table?ids_only=1`, mismo cap que export `EXPORT_MAX_ROWS`);
   la acción masiva envía **todos** esos ids (no solo la página visible). La
   selección se conserva al paginar; se limpia al cambiar filtros o tras la
   acción. `confirm` reutiliza `ConfirmDialog` (mismo patrón que delete de fila).
   Sin prop o `[]` → sin columna ni dropdown.
   **Norma de agente:** al pedir mass actions en un Index, incluirlas y
   **preguntar qué acciones** lleva el set (no inventar).
5. **Pie**: a la izquierda `Total: {n}` i18n (`total_registros`, campo `total` del
   JSON remoto, respeta filtros); paginador a la derecha (misma franja). Sin opt-in.
6. **i18n Tabulator** (paginador/textos) al locale de sesión; reactiva al cambio de idioma
   sin F5 (`ca` usa override de strings del proyecto).
7. **AdvancedSearchModal** opt-in: disparador canónico = botón **Filtros avanzados**
   en la toolbar de `ServerTable` (`onOpenAdvancedSearch`), a la **izquierda** de
   «Mostrar/ocultar columnas». Sin prop = sin botón (p. ej. Módulos). ActionBar sigue
   compatible si alguien lo usa; no es el canon. Ancho del modal: utilidad
   de proyecto `modal-lg` (`app.css`: `min(92vw, 72rem)`) con
   `DialogContent className="max-w-none modal-lg"` (anula el `max-w-lg`
   por defecto). Canon para futuros modales de filtros. Campos por
   `fields` o `children` (render prop `{ filters, setFilters }`). Footer:
   **Limpiar** (vacía draft + `onClear` → `advancedFilters` `undefined`), Cancelar,
   **Aplicar**. Con `tableKey` (misma clave que `persistKey`): presets personales
   (máx. 5) vía `/account/table-filter-presets`. `onApply(filters)` entrega
   `[{ field, type, value }]` (`[]` inactivo; multi vía `type: 'in'` + array).
   Tras Aplicar, con `advancedFilterChips` + `onAdvancedFiltersChange`: badge
   numérico en el botón y franja «Filtrado por:» (chips dismissibles, solo
   avanzados; × quita el field sin abrir el modal). Primer consumidor: Products
   Index (`catalog.products`, mode `merge`, MultiSelect taxonomía + tipo/estado).

- `ServerTable` es el único wrapper Tabulator (R-FE-07). Estilos: solo `tabulator-erp.css`.
- Formatters tipados en `Components/Table/formatters.tsx` — no HTML strings ad-hoc.
- Edición inline de Tabulator: PROHIBIDA en listados.
8. **Filas anidadas (opt-in `nestedRows`)**: Nested Tables de Tabulator
   (`rowFormatter` + Tabulator hija con columnas propias). Sin la prop, el
   listado permanece plano. La hija no es un segundo ServerTable paginado:
   datos locales, sin `ajaxURL`, toolbar, header filters, persistencia,
   export ni mass actions; sin Data Tree. Solo `ServerTable` instancia la
   tabla padre y la hija (R-FE-07). Campos obligatorios: `load`, `columns`,
   `emptyLabelKey`, `expandLabelKey`. Opcionales: `rowActions`, `accordion`
   (default `true`), `reloadNonce`. El chevron de Acciones es el único
   disparador; fondo del holder en `tabulator-erp.css`. Primer consumidor:
   Index de Lotes.

## 4. Catálogo de componentes genéricos

Todo lo de esta tabla existe UNA vez en `Components/`. Antes de crear un componente en un
módulo, comprobar aquí. Al añadir uno nuevo: fila en esta tabla + template si es patrón.

| Componente | Propósito / contrato resumido |
|---|---|
| `Table/ServerTable` | Listados server-side (§3): header filters, `rowActions`, `massActions` opt-in, `nestedRows` opt-in (Nested Tables, hija no paginada, R-FE-07), toolbar (`onOpenAdvancedSearch` + chips/badge `advancedFilterChips`), export, i18n Tabulator; referencia = Admin Modules |
| `Table/AdvancedSearchModal` | Modal filtros avanzados (`max-w-none modal-lg`; `fields`/`children` + Limpiar/Aplicar + presets si `tableKey`). Multi/`in` en consumidor; chips «Filtrado por» + badge en `ServerTable` |
| `Table/formatters` | Formatters tipados: `money(dec)`, `date`, `number(dec)`, `boolean` (+ ampliar por dominio); con `valueKind`/`headerFilterKind` date|number → header center + value right |
| `Form/Field` + kit MVP | **Implementado** (`…` + `c2026-11-20-helptip-company-nif` + `c2026-11-20-helptip-auto-code`): `Field`/`FormField` + kit (Input, Textarea, Wysiwyg, Select, MultiSelect, Switch, RadioGroup, LangTabs, …). **Labels de opciones** en Select/MultiSelect/RadioGroup: siempre capitalizar en UI (`lib/capitalizeLabel`; el valor guardado no se muta). **HelpTip en campos:** envolver el form con `FormHelpScope value="{scope}"`; el Field deriva `code = {scope}.{fieldKey}` (`fieldKey` prop → `name` → último segmento de `htmlFor` tras `-`). Override: `helpCode` explícito. Hint textual `help` bajo el label es independiente. Icono solo si existe Help Active. **Grupo booleanos/radios:** `flex … gap-x-8` (mín. `gap-x-6`). |
| `Form/MediaPicker` | Diálogo reutilizable de selección de `MediaAsset` (`open`/`onOpenChange`/`onSelect`; shape `{id,name,alt,url}`); búsqueda + infinite scroll vía `GET admin/gallery/picker`. Consumidor actual: `Form/Wysiwyg` con `enableGalleryInsert` (Article). Sin acoplarse a TipTap/Content. |
| `Account/AccountCatalogGrid` | Grid de cards seleccionables de Accounts Active (`accounts`, `value`/`onChange`, `disabled?`). Consumidor actual: `Admin/Account/Renew`; previsto No Admin alta empresa. Sin cobro ni acoplamiento a TipTap. |
| `Form/FormHelpScope` | Context `value` = slug del form (ej. `companies`). Una vez por formulario; Fields hijos auto-derivan anclas. |
| `HelpTip` | Icono info ámbar + Popover; lee `help_tips[code]` (Help Active globales). Null si code ausente/Inactive. **Campos:** derive vía `FormHelpScope`+Field (`{scope}.{fieldKey}`), `helpCode`, o `<HelpTip code="…" />` suelto. **Cabecera de vista:** `PageBreadcrumb` deriva `{functionality}.{index\|create\|edit}` (p. ej. `tariffs.index`) desde `optionHref` + `suboptionKey` (`dashboard`→`index`; clave con `editar`→`edit`; con `nuevo`/`nueva`/`crear`→`create`); override opcional `breadcrumb.helpCode`. Sin Content Active → sin icono. Ritual tip de página: Content Help Active con ese code (+ `contents:export-help`); sin JSX en Index/Create/Edit. Ritual tip de campo: code `{scope}.{field}` |
| `Form/FormActions` | Guardar/cancelar **dentro del form** (R-FE-09: siempre `justify-end`; Cancelar→Guardar). ≠ `ViewActionBar` |
| `Records/RecordEditLayout` | Esqueleto Edit: slot `summary` (p. ej. `RecordSummary`) + tablist registrable `{ id, labelKey, visible?, panel }` + panel activo; controlado u uncontrolled. Primera referencia: `Users/Edit` |
| `Records/RecordSummary` | Ficha edit/show (card blanca): `titleKey` + badge `identifier` + `fields[]` (`labelKey`/`value`/`tone`); helper `auditRecordSummaryFields` en `lib/recordSummary`. **Título Edit:** param canónico `titleParams.name`; en i18n marcar con `<name>{{name}}</name>` — el componente subraya solo esa parte vía `Trans` (`underline underline-offset-2`). Sin `name` (o vacío) → título plano. Opt-in por page (no AppLayout). Sin totales ni lápiz inline |
| `Users/UserProfileReadout` | Resumen RO reutilizable (avatar featured o placeholder, emails/tels/empresas; sin NIF/fecha/activo/público); columna izq. del tab Perfil y cuerpo de `UserQuickViewPanel` |
| `Users/UserQuickViewPanel` | Sheet derecho con `UserProfileReadout`; cierre solo X (no overlay/Escape); `editHref` opcional; Indexes company-users / all-users |
| `Numbering/NumberingPatternForm` | Create/Edit de `NumberingPattern` (constructor de segmentos + preview `patternPreview`; en Edit solo meta, segmentos RO). Props `mode`, `submitUrl`, `indexUrl`, `helpScope`, `idPrefix`, `initial?`, `limits?`. Consumidores: Catalog product-patterns, Admin customer-patterns / provider-patterns |
| `Numbering/NumberingPatternTable` | Index ServerTable de patrones (nombre, alta, preview, por defecto, estado; acciones editar/borrar). Props `baseUrl`, `persistKey`. Mismos consumidores |
| `Catalog/ProductQuickViewPanel` | Sheet derecho (cierre solo X); nombre, featured o placeholder, familia, categorías, tags; `editHref` si `catalogue.update`; Index Products |
| `ui/sheet` | Primativa shadcn (Radix Dialog): panel lateral `side` top/bottom/left/right; overlay `pointer-events-none` por defecto en Content |
| `Records/ActionBar` | Ciclo de vida de **documento** (confirmar, facturar…) — ≠ chrome de vista |
| `ViewActionBar` | Chrome bloque 3: CTAs + delete; Volver solo si `showBack` (Index → `false` salvo excepción) |
| `Records/Tabs` | Tabs con lazy load (deferred props / partial reload) |
| `Lines/LineItemsEditor` | **El componente clave** (vision §4.3): grid editable de líneas de documento — buscador de artículo, 4 descuentos en cascada, stock por almacén, precios/tarifas, totales/margen/IVA en vivo, drag&drop. Único lugar con edición en grid. Cálculo SIEMPRE con `lib/line-calc` (espejo unit-testeado del cálculo backend) |
| `Feedback/ConfirmDialog` | Confirmaciones destructivas (`Components/Feedback/ConfirmDialog`) |
| `Feedback/EmptyState` · `ErrorBoundary` | Vacíos con CTA · captura de errores de página |
| `Navigation/ScrollToTop` | Botón flotante inferior-derecha; aparece tras scroll (`threshold`); `scrollTo` suave; reutilizable en vistas largas |
| `ui/input` (`Input`) | Primativa shadcn de texto con `maxLength` default 255 (R-FE-08); override + FormRequest `max` espejo |
| `ui/*` | Resto de primitivas shadcn (Button, Dialog, DropdownMenu, Badge, Tooltip…) |
| `SearchCommand` | Buscador global (⌘K) multi-entidad — adaptar el patrón ya resuelto en la plantilla de referencia (§2) |
| `NotificationsPanel` | Campana + panel (`Components/Topbar`); stub empty UI hasta Reverb |
| `CompanySwitcher` / `WorksiteSwitcher` | Selector empresa (`Topbar/CompanySwitcher`); obra pendiente |
| `AppTopbar` | Chrome bloque 1: collapse izq.; locale→avatar der. |
| Aside rail | Colapso md+ = mini-aside iconos + flyout Popover; persistencia `erp.aside.collapsed`; móvil off-canvas |
| `PageBreadcrumb` | Bloque 2 bajo topbar: `option` (Link i18n) + `suboption` (texto) + HelpTip de página a la derecha del subtítulo (gap); Index → `dashboard`. Derive: `lib/resolvePageHelpCode` (`helpCode?` override). Páginas sin breadcrumb no obtienen tip automático |

## 5. Patrones de página

Toda pantalla del ERP es uno de estos 4 patrones (si no encaja, se discute en la propuesta
OpenSpec antes de inventar un quinto):

1. **Index** = `AppLayout` + `ViewActionBar` (Crear; advanced search opt-in) + `ServerTable`
   de referencia (§3.2). Primera referencia implementada: Admin Modules.
2. **Create/Edit** = `RecordEditLayout` + form RHF+zod espejo del FormRequest + tabs.
   En Edit, el título de `RecordSummary` usa `titleParams={{ name }}` y claves i18n con
   `<name>{{name}}</name>` (parte variable subrayada; prefijo sin subrayar).
3. **Documento** = Create/Edit + `LineItemsEditor` + `ActionBar` de ciclo de vida + panel
   de totales. (Presupuesto, pedido, albarán, factura, recepción comparten este esqueleto.)
4. **Dashboard/consulta** = grid de cards/KPIs + tablas embebidas (Fase 6).

Convenciones de flujo:
- Tras `store`: redirect a Edit del registro creado (no al índice) con toast.
- Formularios con `useForm` de Inertia para el transporte + RHF/zod para UX de validación;
  los errores de servidor se mapean a los campos.
- Estados de documento: badge con color por enum (mapa único en `lib/status-colors.ts`).
- Confirmaciones: toda acción irreversible pasa por `ConfirmDialog`.

## 6. Transversales de UX

- **Booleanos en formulario** (`Form/Switch`, `Form/Checkbox` con label): si van varios
  juntos, preferir misma línea con
  `flex flex-row flex-wrap items-center gap-x-8 gap-y-3` (mín. `gap-x-6`). Prohibido
  amontonarlos sin `gap` horizontal (quedan pegados control↔label del vecino).
- **Flash/toasts**: props flash de Inertia → `sonner` (patrón único en AppLayout).
- **Errores de validación**: siempre bajo el campo + resumen si el form es largo.
- **Notificaciones realtime**: canal privado por usuario + empresa activa (Echo/Reverb).
- **Carga**: indicador de progreso de Inertia + skeletons en tabs diferidas.
- **Accesibilidad**: navegable por teclado (Radix lo da casi gratis); foco visible; el grid
  de líneas opera 100% con teclado (tab/enter/flechas) — requisito de productividad ERP.
- **Responsive**: el admin es desktop-first; las tablas colapsan columnas secundarias
  (responsive layout de Tabulator) y el portal cliente sí es mobile-friendly.
