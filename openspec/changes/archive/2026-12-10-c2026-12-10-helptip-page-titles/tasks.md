# Tasks

## 1. Resolve + PageBreadcrumb

- [x] 1.1 Extraer helper puro `resolvePageHelpCode` (o nombre del
      repo) según design D1–D3: `helpCode` override; scope = último
      segmento de `optionHref`; `dashboard`→`index`; `editar`→`edit`;
      `nuevo`/`nueva`/`crear`→`create`; else `null`. Verificar con
      casos `tariffs`+`dashboard`/`tarifa_nueva`/`editar` y override.
- [x] 1.2 Extender `PageBreadcrumbData` con `helpCode?`; montar
      `<HelpTip />` a la derecha del subtítulo con margen/gap (D5).
      Verificar: sin tip en props → sin icono; con `help_tips` del
      code derivado → icono (inspección componente / test al estilo
      ContentTest HelpTip).
- [x] 1.3 Confirmar que Index/Create/Edit Tarifas (y CRUD típico)
      no requieren JSX nuevo: basta breadcrumb existente. Verificar
      grep: no hay `<HelpTip` añadido en esas páginas por este
      change.

## 2. Docs

- [x] 2.1 Actualizar `docs/standards/frontend.md` (HelpTip de
      página + derive breadcrumb + override `helpCode`). Verificar
      sección legible y ejemplos `tariffs.index`.
- [x] 2.2 Actualizar `docs/standards/glossary.md` (Ancla Help:
      además `{helpScope}.{fieldKey}`,
      `{functionality}.{index|create|edit}`). Verificar fila
      actualizada.

## 3. Tests + calidad

- [x] 3.1 Feature/unit: derive codes (Index/Create/Edit Tarifas keys
      reales; override; sin match → null; sin Help Active → sin
      icono / mapa ausente). Verificar Pest en verde.
- [x] 3.2 R-TEN-05: N/A (sin entidad tenant nueva; documentado en
      design). Verificar que no se añade claim de aislamiento falso.
- [x] 3.3 Pint + PHPStan (si toca PHP) / lint TS del helper+breadcrumb;
      suite acotada del change en verde.

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Copy `tariffs.index`: Content Help cuando Luis lo defina (fuera
  del seed obligatorio de este change).
- Migrar `contents-admin` → `contents.index`: work futuro.
