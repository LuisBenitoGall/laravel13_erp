Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change origen: c2026-12-08-worksites-master (archivado).
Origen: explore UX (Luis) — pulido Index/Edit de Centros de coste.
No reabran diseño de pricing, tenancy ni esquema de direcciones.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

CRUD Worksite Company-owned operativo en
`/admin/companies/worksites` (Index ServerTable + Create/Edit).
Index hoy: nombre, centro de facturación (Sin filtro), estado (sin
filtro). Edit: `RecordSummary` solo con fechas de auditoría + form
plano (sin tabs). Resource no expone nombres de creador/actualizador.
Tabla ya tiene `created_by` / `updated_by` (Auditable).

## Qué hacer

### 1. Index — columna Fecha de alta (sin filtro date)

Archivo: `resources/js/Pages/Admin/Worksites/Index.tsx` (+ tipos si
hace falta).

- Añadir columna `fecha_alta` → field `created_at`, formateo con
  `fmt.date(i18n.language)` (patrón Delegations / ProductPatterns).
- **SHALL NOT** añadir `headerFilterKind: 'date'` ni filtro de rango
  sobre la fecha (decisión explore).
- `created_at` ya es sortable en `WorksiteTableRequest`; no hace falta
  meterlo en `filterable` solo por esta columna.

### 2. Index — dropdowns Centro de facturación y Estado

Mismo Index:

- `billing_center`: `headerFilterKind: 'select'` con valores
  `{ true: t('si'), false: t('no') }` (patrón Roles `universal`).
  Si el filtro string no casa con el boolean MySQL, añadir
  `filterUsing` en el `table()` del controller (casteo bool) — solo
  si la evidencia lo exige.
- `status`: `headerFilterKind: 'select'` con
  `{ active: t('activo'), inactive: t('inactivo') }`.
- Ambos campos ya están en `filterable` de `WorksiteTableRequest`.

### 3. Edit — autor y actualizador en la fila de summary

- Modelo/Resource: relaciones `creator` / `updater` (User) si faltan;
  exponer `created_by_name` / `updated_by_name` en `WorksiteResource`
  cuando la relación esté cargada (patrón Modules + ambos lados).
- `edit`: `load(['creator', 'updater'])`.
- `Edit.tsx`: pasar a `auditRecordSummaryFields` las fechas **y**
  `created_by` / `updated_by` (nombres). Claves i18n ya existen
  (`autor`, `actualizado_por`).
- Tipos TS `WorksiteRow` alineados.

### 4. Edit — tabs (General + Direcciones vacío)

- Sustituir el layout plano por `RecordEditLayout` + `RecordSummary` en
  el slot `summary` (patrón Products / Delegations).
- Tab **General** (`labelKey` `general` o `informacion` — coherente
  con maestros Admin): panel = `WorksiteForm` actual.
- Tab **Direcciones** (`labelKey` `direcciones` u existente i18n):
  **visible** y **vacío** (empty state / contenedor sin tabla de
  datos). Sin CRUD, sin endpoints, sin modelo Address.
- El change siguiente tratará direcciones del CC; aquí solo el
  andamiaje de tabs.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteTest.php
```

Ampliar o añadir asserts mínimos si tocáis Resource/edit (p. ej. props
Inertia con nombres de auditoría) o filtros table. Pint dirty +
PHPStan en PHP tocado. Smoke visual: Index columnas/filtros; Edit
summary con autor/actualizador; tab Direcciones visible vacío.

## Fuera de alcance

- Entidad / morph / CRUD de direcciones del centro de coste.
- Filtro date en Fecha de alta.
- Unicidad `billing_center`, pivote tarifa-CC, pricing F2, tutela.
- Reescribir proposal/design/specs OpenSpec del maestro (archivado).
- Archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Index: Fecha de alta formateada por idioma; sin filtro date.
- [ ] Index: select en Centro de facturación y Estado; filtros
      funcionan contra `/table`.
- [ ] Edit: summary muestra creado/autor/actualizado/actualizado_por
      cuando hay datos.
- [ ] Edit: `RecordEditLayout` con General + Direcciones visible vacío.
- [ ] `WorksiteTest` (+ asserts nuevos si aplica) verde; Pint/PHPStan
      en tocados.

Tras esto: sesión **25-architecture-review** (rápida) si Luis lo pide;
direcciones = change/explore aparte.
