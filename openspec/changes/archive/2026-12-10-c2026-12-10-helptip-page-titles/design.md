# Design

## Context

See `proposal.md` — Why. Hoy: HelpTip en Field vía `FormHelpScope` +
`{scope}.{fieldKey}`; `PageBreadcrumb` solo pinta título + subtítulo;
Contents Index usa `<HelpTip code="contents-admin" />` a mano.
Brief: tip a la derecha de «Tarifas · Dashboard» con gancho
`{functionality}.{index|create|edit}` sin JSX por vista.

## Goals / Non-Goals

**Goals:** derive + render HelpTip en `PageBreadcrumb`; convención de
code; docs frontend/glosario; tests Pest/front del derive.

**Non-Goals:** seed/copy de `tariffs.index`; migrar `contents-admin`;
cambiar Field/FormHelpScope; tip en páginas sin breadcrumb; ficha de
módulo nueva; E2E §4.

**Excepciones a standards:** ninguna.

**E2E (rol 40):** no aplica.

**Ficha módulo / module-map:** no aplica (infra UI HelpTip).

**Vinculaciones V-01..V-20:** no (sin entidad/menú/permisos nuevos).

## Decisions

### D1 — Fórmula de code (página)

```
code = functionality + '.' + page
// tariffs.index | tariffs.create | tariffs.edit
```

- `functionality`: slug estable (último segmento de `optionHref`
  tras normalizar trailing slash), p. ej. `/admin/products/tariffs`
  → `tariffs`.
- `page`: `index` | `create` | `edit`.
- Alternativa descartada: `tarifas.index` (i18n inestable).

### D2 — Dónde resolver (cero JSX por vista)

Resolver y pintar en `PageBreadcrumb` (ya montado por `AppLayout`
cuando hay `breadcrumb`). Las páginas Index/Create/Edit de Tarifas
(y el resto) no añaden `<HelpTip />`.

Alternativa descartada como preferida: prop obligatoria `helpScope`
en cada vista (añade línea; brief pedía análogo a inputs sin tocar
cada página).

### D3 — Mapa `suboptionKey` → `page`

En el repo, Create **no** usa la clave literal `nuevo`: usa
`tarifa_nueva`, `producto_nuevo`, `rol_crear`, `crear_usuario`, etc.
Edit casi siempre `editar` (a veces `*_editar`). Index casi siempre
`dashboard`.

Reglas (orden):

1. Si breadcrumb trae `helpCode` → usarlo (override; D4).
2. Si no se puede obtener `functionality` desde `optionHref` → sin tip.
3. `suboptionKey`:
   - `dashboard` → `index`
   - contiene `editar` → `edit`
   - contiene `nuevo` / `nueva` **o** contiene `crear` → `create`
   - resto → sin page tip (no inventar code)

Helper puro testeable (p. ej. `resolvePageHelpCode(breadcrumb)`).

Alternativa descartada: mapa cerrado solo `nuevo`→`create` (rompe
Tariffs Create y casi todos los Create).

### D4 — Override opcional `helpCode`

Extender `PageBreadcrumbData` con `helpCode?: string` para excepciones
(`poblaciones`, `mi_cuenta`, etc.) sin forzar tip en claves no CRUD.
No es obligatorio en vistas estándar.

### D5 — Layout UI

Icono a la derecha del subtítulo (`suboptionKey`), mismo `HelpTip`
que Field; contenedor flex con `gap`/`ms` suficiente respecto al texto
gris (p. ej. junto al `<span>` del subtítulo o wrapper
`inline-flex items-center gap-2`). No desplazar el título principal
de forma rara en wrap móvil (`flex-wrap` ya existe).

### D6 — Datos / copy

No seed de `tariffs.index` en este change (brief: copy lo define Luis).
Ritual existente: Content Help Active + `contents:export-help` /
fixture cuando haya texto. Tests: crear Help Active en setup Pest o
assert “sin icono” / mock `help_tips` en front según patrón del repo.

### D7 — Legado `contents-admin`

Fuera de alcance: no migrar a `contents.index` aquí.

### D8 — Docs

- `frontend.md`: ancla de página + derive breadcrumb + override.
- `glossary.md`: ampliar fila Ancla Help con
  `{functionality}.{index|create|edit}` además de
  `{helpScope}.{fieldKey}`.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| `optionHref` no termina en slug de functionality | override `helpCode`; documentar |
| False positive `crear`/`nuevo` en suboption raro | regla acotada; override; sin tip si duda |
| Index con `suboptionKey` ≠ `dashboard` | sin tip auto; `helpCode` si hace falta |
| Colisión field vs page (`tariffs.name` vs `tariffs.index`) | segmentos reservados `index/create/edit` |

## Migration Plan

1. Helper resolve + `PageBreadcrumb` + tipo `helpCode?`.
2. Docs + tests del derive (Tariffs Index/Create/Edit keys reales).
3. Sin migrate BD. Rollback = revert front.

## Open Questions

Ninguna.
