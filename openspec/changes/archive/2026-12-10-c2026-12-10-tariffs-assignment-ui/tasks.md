# Tasks — c2026-12-10-tariffs-assignment-ui

## 1. Tab Tarifas Edit cliente

- [x] 1.1 `CustomerTariffsPanel`: Star / Trash2 + ConfirmDialog;
      quitar botones texto Quitar / Marcar por defecto — verificar
      UI + grep sin `t('quitar')` en acciones de fila del panel

## 2. Circuito cliente — CC

- [x] 2.1 Quitar tarifas del drill-down Direcciones en
      `CommercialLinkWorksitesTab` (`showTariffs` / panel) —
      verificar Direcciones sin panel tarifas
- [x] 2.2 `rowAction` Tarifas en `CommercialLinkWorksitesPanel` +
      modal (Select+asignar; tabla HTML; Por defecto / Marcar por
      defecto; Trash2+ConfirmDialog); i18n — verificar modal y
      mutaciones vía API existente
- [x] 2.3 (Opcional) Alinear iconos tab Tarifas Edit Worksite si
      diverge — omitido: `WorksiteTariffsPanel` ya usa Star/Trash2

## 3. Cierre

- [x] 3.1 Lint/tsc del front tocado; smoke manual o assert de
      presencia de ConfirmDialog/Star en fuentes; Pint solo si toca
      PHP (no esperado)

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Pest commercial-link / dual-provider: prompt 20 worksite-tariffs
  aparte si aún pendiente.
