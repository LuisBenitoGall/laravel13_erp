# Tasks — c2026-12-08-module-functionalities-reorder

## 1. Backend — reorder + Realign

- [x] 1.1 Action `ReorderModuleFunctionalities` (transaccional): recibe Module +
      `ordered_ids`; valida conjunto exacto de Functionalities no soft-deleted del
      módulo; asigna `sort = (i+1)*10`; `MenuCatalogCache::forget()`
- [x] 1.2 FormRequest + Policy/`authorize` (`functionalities.update`); 422/403
      según D3/D4
- [x] 1.3 Ruta bajo `/admin` (p. ej. `PUT admin/settings/modules/{module}/functionalities/reorder`,
      name `admin.modules.functionalities.reorder`); R-URL-01
- [x] 1.4 Ajustar `RealignMenuCatalog` `apply*FunctionalitySort`: solo UPDATE donde
      `sort` IS NULL (D2); cubrir settings/companies/hr/products

## 2. Frontend — modal DnD

- [x] 2.1 CTA en ActionBar de `Modules/Edit` (i18n) gated por
      `functionalities.update`; abre Dialog
- [x] 2.2 Modal: lista completa del módulo (label/name), `@dnd-kit` sortable,
      persistencia vía `patchJson`/`useHttp` sin `router.visit` full; refrescar
      ServerTable (key/refetch) tras OK
      - Nota 20 (para 10): `libraries.md` solo canoniza `@dnd-kit/core` (no
        `@dnd-kit/sortable`, que design/proposal dan por incluido). Instalado solo
        `@dnd-kit/core` ^6.3.1 (estaba en canon, no en `package.json`) y lista
        ordenable con primitivas core (`useDraggable`+`useDroppable`, coordinate
        getter de teclado propio). Opción B: añadir `@dnd-kit/sortable` al canon y
        simplificar. Tampoco existe aún `LineItemsEditor` (no había patrón dnd que
        calcar).
      - Persistencia con `putJson` (mismo `lib/http`, ruta PUT de 1.3); tras OK:
        ServerTable `key` + `router.reload({ only: ['functionalities','menu'] })`
        parcial (el menú es shared prop; ver Risks del design).
      - Verificado: tsc/eslint/prettier del componente + `vite build` + Feature de
        props/endpoint. Pendiente prueba manual en navegador (sin sesión en el
        navegador del agente).
- [x] 2.3 Claves i18n ES (mínimo) + locales activos del proyecto según
      convención existente

## 3. Docs + registro

- [x] 3.1 Actualizar `docs/modules/Admin.md`: CTA + modal reorder Functionalities;
      nota Realign no pisa sort no-NULL
- [x] 3.2 V-01..V-20: N/A entidad nueva (declarado design); sin cambios
      module-map / glossary salvo que 20 encuentre término nuevo (no previsto)

## 4. Tests

- [x] 4.1 Feature: reorder OK permuta sort; 422 set incompleto/ajeno; 403 sin
      `functionalities.update`
- [x] 4.2 Feature: tras reorder, `MenuBuilder`/`MenuCatalogCache` refleja orden
      (forget + rebuild)
- [x] 4.3 Feature/unit: Realign no cambia `sort` no-NULL; sí rellena NULL
- [x] 4.4 E2E Pest browser: N/A (design D6)

## 5. Cierre apply

- [x] 5.1 Pint dirty + tests del change en verde
- [x] 5.2 No `migrate:fresh` / wipe BD local
