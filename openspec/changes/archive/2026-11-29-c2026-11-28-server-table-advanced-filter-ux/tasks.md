# Tasks

> Polish del kit (sin entidad BD nueva). E2E §4: N/A. R-TEN-05: aislamiento
> ya cubierto en Products; este change añade Feature de filtros `in`.

## 1. Canal filter multi-valor (BE + helpers)

- [x] 1.1 Ampliar `isActiveTableFilter` (y helpers upsert del Index si
      aplica) para tratar `[]` como inactivo; verificar unit/feature o
      test de helper.
- [x] 1.2 Actualizar `ProductController::table` `filterUsing` de
      `category_id`/`tag_id` (y family/type/status vía `in`/`whereIn`)
      para listas = OR dentro del campo. Verificar Feature table con
      varios ids.

## 2. Modal ancho + MultiSelect Products

- [x] 2.1 Ancho canónico: utilidad `modal-lg` (`app.css`) +
      `DialogContent` con `max-w-none modal-lg` (D1). Verificar clase
      en source / que no quede `max-w-lg` efectivo.
- [x] 2.2 Products Index: sustituir Selects de tipo/estado/familia/
      categorías/etiquetas por `MultiSelect` + `type: 'in'` + arrays;
      hidratar presets/`eq` escalares a array de 1 si hace falta.
      Verificar UI/source + que Aplicar envía `in`.
- [x] 2.3 i18n si faltan claves de chips/badge; verificar sin literales
      hardcodeados en UI tocada.

## 3. Chips + badge en ServerTable

- [x] 3.1 Props kit (`advancedFilterChips` +
      `onAdvancedFiltersChange` o equivalente D2): badge en botón y
      franja «Filtrado por:» entre toolbar y tabla; × quita field.
      Verificar: sin avanzados = sin franja/badge; Modules sin props.
- [x] 3.2 Cablear Products Index con meta de labels/formatValue desde
      options. Verificar chips legibles tras Aplicar y dismiss.

## 4. Docs + verificación

- [x] 4.1 Actualizar `docs/standards/frontend.md` §3.7 + catálogo
      (ancho, multi/`in`, chips, badge). Verificar texto alineado a
      specs.
- [x] 4.2 Suite filtrada del change verde + Pint dirty + PHPStan en
      verde.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
