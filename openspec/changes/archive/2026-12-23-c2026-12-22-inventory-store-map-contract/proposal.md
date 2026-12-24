# Proposal

## Why

Los almacenes ya existen y el producto puede declarar si acepta stock,
pero aún no hay un sitio nombrado donde guardar cantidad. El norte es
stock en un hueco; este corte deja el contrato persistible del mapa
(opt-in, zona, hueco, unicidad) sin UI de negocio, para no mezclar
modelo, pantallas y kardex.

## What Changes

- Opt-in de mapa por almacén (`has_map`). El alta de `Store` sigue
  naciendo sin mapa, sin zonas y sin huecos.
- Entidades `StoreZone` y `StoreBin` (tablas `store_zones`,
  `store_bins`): tenant, códigos únicos por almacén, plantilla propia
  por zona. No se usa `Location` (ya existe `WorksiteLocation`).
- Actions de persistencia del contrato (sin HTTP). El código del hueco
  es la ruta completa; no lleva producto, lote ni ocupación.
- Unicidad del código de zona y del código completo del hueco dentro
  del almacén, también tras soft delete (no se recicla). El mismo
  código de hueco puede repetirse en otro almacén de la company.
- Sin CRUD Inertia, menú, Functionality nueva, generador, canvas ni
  stock. El Edit de almacenes no muestra el mapa.
- Ficha Inventory, glosario, module-map y capabilities-map.

## Capabilities

### New Capabilities

- `inventory-store-map-contract`: contrato persistible del mapa interno
  del almacén (opt-in, zona con plantilla, hueco nombrado, unicidad,
  tenant). Sin UI de mapa ni stock.

### Modified Capabilities

- `inventory-stores`: el maestro `Store` gana `has_map` (default
  false). El CRUD de almacenes sigue sin pantallas de mapa, stock ni
  flags v1. Deja de afirmar que el sistema en conjunto no gestiona
  ubicaciones internas.

## Impact

- Inventory: migración `stores.has_map`, tablas `store_zones` /
  `store_bins`, modelos, factories, Actions, tests Pest de invariantes
  y R-TEN-05. Sin rutas nuevas ni `bootstrap/app.php`.
- Create/Update de almacén no aceptan `has_map` como input de negocio;
  el alta fuerza false.
- Docs: `docs/modules/Inventory.md`, glossary, module-map,
  capabilities-map.
- E2E: N/A (sin flujo de `e2e.md` §4). Sin `migrate:fresh`.
