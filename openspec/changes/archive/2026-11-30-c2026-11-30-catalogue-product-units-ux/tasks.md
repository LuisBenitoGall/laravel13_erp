# Tasks

> Solo UI del tab Unidades. Sin migraciones ni Actions. R-TEN-05: N/A
> (sin mutación nueva de entidad). E2E §4: N/A.

## 1. Frontend panel + modal

- [x] 1.1 Refactor `ProductUnitsPanel`: CTA cabecera maestro + Dialog
      modal (búsqueda + checkboxes Active/vinculadas); Aplicar = draft
      a `unit_ids`/factors/base/preferida. Verificar source (testid CTA
      / modal; sin `PUT` en Aplicar).
- [x] 1.2 Panel solo adoptadas: quitar listado completo `max-h-80` del
      catálogo; lista N adoptadas con coef; orden CTA → base →
      preferida → adoptadas. Verificar source/UI.
- [x] 1.3 Empty state (0 adoptadas): deshabilitar base/preferida;
      banner con `resolvedSaleUnit` (fallback default). Auto 0→1 y
      vaciar → limpia. Verificar source + comportamiento draft.
- [x] 1.4 i18n es/en/ca (CTA, modal, empty state). Verificar
      `I18nJsonTest` / sin literales.

## 2. Docs + cierre

- [x] 2.1 Actualizar `docs/modules/Catalog.md` (CTA/modal, empty
      state, fallback). Verificar texto.
- [x] 2.2 Feature/source asserts de presencia (CTA, modal, sin
      catálogo inline scroll). Suite filtrada verde + Pint dirty +
      PHPStan si toca PHP (probable N/A).

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
