# Proposal

## Why

El menú lateral ya ordena Functionalities por `functionalities.sort`, pero el
operador no puede fijar ese orden desde la UI. Cuando `sort` está NULL (o el
catálogo local no se realineó), el desempate por `slug` produce un orden no
deseado (p. ej. Clientes antes de Centros de coste). Hace falta una forma
explícita de reordenar las Functionalities de cada Module y que ese orden
persista de verdad frente a realign/seed.

## What Changes

- CTA en el Edit de Module (zona superior de acciones, tab Functionalidades) que
  abre un **modal de reordenado** con cards (solo nombre/label) arrastrables.
- Endpoint autenticado bajo `/admin` que persiste el orden completo del Module
  en `functionalities.sort` sin full reload de la página Inertia.
- Invalidación de cache de menú tras persistir.
- **Realign/seed:** deja de pisar `sort` no-NULL (solo asigna valores cuando
  `sort` es NULL / provisión inicial).
- DnD **en la ServerTable** queda fuera de este slice (lista paginada ≠ orden
  total del módulo); el brief admitía modal si la tabla era compleja.
- Docs: ficha `Admin.md` (UX de reordenado).
- Tests de permiso, perímetro del module_id, orden persistido y menú.

## Capabilities

### New Capabilities

- _(ninguna)_

### Modified Capabilities

- `admin-module-catalog`: reordenado de Functionalities anidadas (UI modal +
  API) y regla de realign que no sobrescribe `sort` ya asignado.
- `menu-visibility`: tras reordenar, el submenú refleja el nuevo `sort`
  (lectura ya existente; se aclara el ciclo escritura→cache→menú).

## Impact

- Backend: Action + FormRequest + ruta `/admin/settings/modules/{module}/functionalities/reorder` (o equivalente R-URL-01); Policy `functionalities.update`; `RealignMenuCatalog` / mapas de sort; `MenuCatalogCache::forget`.
- Frontend: `Modules/Edit.tsx` CTA + modal `@dnd-kit`; `patchJson`/`useHttp` sin reload.
- Dependencias: `@dnd-kit/*` ya en `libraries.md` (LineItemsEditor).
- Sin migración nueva (`sort` ya existe). Sin Functionality/menú nuevos.
- E2E Pest browser: N/A (no toca flujos de `e2e.md` §4).
