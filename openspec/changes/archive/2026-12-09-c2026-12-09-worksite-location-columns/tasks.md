# Tasks — c2026-12-09-worksite-location-columns

## 1. Backend table filters

- [x] 1.1 Actualizar `WorksiteLocationTableRequest` y
      `CommercialLinkWorksiteLocationTableRequest`: filterable
      `address`, `cp`, `town_name`, `province_name`, `country_name`
      (retirar dependencia UI de `address_label`) — verificar listas
      filterable
- [x] 1.2 En controllers sesión + comercial: filtros like/whereHas para
      los cinco campos; dejar de depender del `filterUsing` compuesto
      `address_label` — verificar con test filtro población (y al
      menos uno de address/cp)
- [x] 1.3 Resource: retirar `address_label` si no hay otros
      consumidores, o documentar que no se usa en columnas —
      verificar table JSON expone campos sueltos

## 2. Frontend panel

- [x] 2.1 `WorksiteLocationsPanel`: columnas Dirección, CP, Población,
      Provincia, País (fields sueltos) con `headerFilterKind: 'string'`;
      mantener fecha_alta y principal — verificar columnas en sesión y
      drill-down CP (mismo componente)
- [x] 2.2 i18n: label columna CP abreviado; claves población/provincia/
      país — verificar UI en es

## 3. Tests y cierre

- [x] 3.1 Actualizar Feature tests que asertan `address_label` /
      filtro compuesto; cubrir filtro por campo suelto en sesión (y
      comercial si hay test table nested)
- [x] 3.2 Admin.md solo si documenta columnas del listado; E2E N/A;
      Pint dirty + tests del change en verde; sin migrate:fresh

## Workflow follow-up

- Tras apply: 25-architecture-review → 30-testing / archive.
- Run `/opsx:apply` para implementar.
