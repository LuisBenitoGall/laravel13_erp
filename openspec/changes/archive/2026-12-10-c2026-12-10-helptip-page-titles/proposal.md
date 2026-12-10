# Proposal

## Why

Los Contents Help ya anclan tips a campos vía `{helpScope}.{fieldKey}`
sin tocar cada Field. Falta el mismo patrón en cabeceras de vista
(breadcrumb «Tarifas · Dashboard»): hoy solo hay tips de página
explícitos (p. ej. `contents-admin`) o ninguno. Queremos describir
vistas Index/Create/Edit creando Content Help, sin JSX en cada página.

## What Changes

- Convención de ancla de página: `{functionality}.{index|create|edit}`
  (ej. `tariffs.index`), slug estable en inglés, no i18n (`tarifas`).
- `PageBreadcrumb` deriva el `code` y renderiza `<HelpTip />` a la
  derecha del subtítulo (con margen), reutilizando `help_tips`.
- Sin Content Help Active → sin icono (igual que Field).
- Documentar convención en `frontend.md` + glosario (ancla Help).
- No inventar copy de `tariffs.index` en el change; el tip aparece
  cuando exista el Content (UI Contents / fixture cuando Luis lo
  defina). Tests crean Help en Pest si hace falta.
- Legado `contents-admin` en Contents Index: se deja; no es objetivo
  migrarlo en este change.

## Capabilities

### New Capabilities

_(ninguna — amplía el sistema HelpTip existente)_

### Modified Capabilities

- `helptip-fields`: requisitos de HelpTip a nivel de cabecera de
  vista (breadcrumb), convención `{functionality}.{vista}` y
  resolución automática en `PageBreadcrumb`.

## Impact

- Front: `PageBreadcrumb` (+ tipografía/layout del tip junto al
  subtítulo); consumo vía `AppLayout` sin cambios por página.
- Datos: ningún seeder obligatorio de copy; catálogo `help_tips` ya
  compartido.
- Docs: `docs/standards/frontend.md`, `docs/standards/glossary.md`.
- Ficha de módulo nueva: no aplica (infra UI Contents/HelpTip).
- E2E rol 40: no aplica (no flujo de `e2e.md` §4).
