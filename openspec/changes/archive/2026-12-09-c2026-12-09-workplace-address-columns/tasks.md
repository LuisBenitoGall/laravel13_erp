# Tasks — c2026-12-09-workplace-address-columns

## 1. Backend table filters

- [x] 1.1 Actualizar `WorkplaceTableRequest` y
      `CommercialLinkWorkplaceTableRequest`: filterable (y sortable
      razonable) `address`, `cp`, `town_name`, `province_name`,
      `country_name` — verificar listas filterable
- [x] 1.2 Controllers table sesión + comercial: filtros like/whereHas
      para los cinco campos (patrón locations/delegaciones) —
      verificar test filtro población (y al menos address o cp)
- [x] 1.3 Confirmar Resource/table JSON expone address y nombres geo
      (ya en WorkplaceResource) — verificar assert JSON campos

## 2. Frontend

- [x] 2.1 `Workplaces/Index.tsx`: columnas Dirección, CP, Población,
      Provincia, País con `headerFilterKind: 'string'`; mantener
      nombre, principal, estado; label CP abreviado — verificar Index
- [x] 2.2 `CommercialLinkWorkplacesPanel.tsx`: mismo desglose de
      columnas/filtros; extender tipo `WorkplaceRow` si hace falta —
      verificar tab CP
- [x] 2.3 i18n clave CP corta / población/provincia/país — verificar es

## 3. Tests y cierre

- [x] 3.1 Feature tests filtro por campo suelto (sesión; comercial si
      hay table nested)
- [x] 3.2 Admin.md solo si documenta columnas; E2E N/A; Pint dirty +
      tests del change en verde; sin migrate:fresh

## Workflow follow-up

- Tras apply: 25-architecture-review → 30-testing / archive.
- Run `/opsx:apply` para implementar.
