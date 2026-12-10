# Design

## Context

See `proposal.md` — Why. Pools CP/CC y rutas ya existen.
`CustomerTariffsPanel` usa botones de texto; el circuito cliente
embebe `WorksiteTariffsPanel` en el drill-down de Direcciones.
`WorksiteTariffsPanel` ya tiene Star/Trash2 en Edit Worksite.

## Goals / Non-Goals

**Goals:** iconos+confirm en tab Tarifas cliente; modal CC desde
lista; quitar embed en Direcciones; i18n.

**Non-Goals:** BD/pivotes/resolve/authz de negocio; override pedido;
márgenes; Pest dual-provider del prompt 20 worksite-tariffs.

**Excepciones:** ninguna. **E2E:** N/A.

## Decisions

### D1 — CustomerTariffsPanel

- Sustituir botones texto por `Button variant="ghost" size="icon-sm"`:
  `Star` (fill ámbar si default) / `Trash2` + `ConfirmDialog`.
- Referencia: `ProductImagesPanel` / `WorksiteTariffsPanel` actual.

### D2 — Circuito cliente CC

- Eliminar render de `WorksiteTariffsPanel` (y `showTariffs` en
  drill-down) de `CommercialLinkWorksitesTab` en vista Direcciones.
- En `CommercialLinkWorksitesPanel.rowActions`: nuevo action (icono
  p. ej. `Tags`/`Percent`/`BadgePercent` — 20 elige Lucide coherente)
  `labelKey: 'tarifas'` → abre modal con `worksite` seleccionado.
- Nuevo componente modal (p. ej. `WorksiteTariffsDialog`) que
  reutiliza la misma API JSON/`baseUrl` que el panel:
  - cabecera: Select + Asignar
  - cuerpo: `<table>` sencilla (no ServerTable)
  - default: badge «Por defecto»; resto: botón texto «Marcar por
    defecto» (Luis lo pidió explícito en el modal)
  - desvincular: `Trash2` + ConfirmDialog en todas las filas

### D3 — Edit Worksite sesión

- Mantener tab Tarifas. Si el panel ya usa iconos, no tocar; si hay
  divergencia menor, alinear en el mismo change.

### D4 — Backend

- Cero migraciones. Reusar store/update/destroy + GET index JSON
  existentes bajo `/admin/companies/worksites/{id}/tariffs`.

## Risks / Trade-offs

| Riesgo | Mitigación |
|--------|------------|
| Modal vs panel duplican lógica | Extraer hooks/helpers compartidos o reusar panel en modo compacto |
| Asimetría Star (cliente) vs botón texto default (modal CC) | Fidelidad al brief de Luis |

## Migration Plan

Solo front + i18n. Rollback = revert commits UI.

## Open Questions

Ninguna.
