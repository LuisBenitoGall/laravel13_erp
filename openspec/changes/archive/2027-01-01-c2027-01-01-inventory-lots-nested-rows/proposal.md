# Proposal

## Why

El Index de Lotes pinta las sublíneas en un
bloque HTML debajo del ServerTable. Con pocos
productos ya obliga a scroll y se aleja del
listado v1, donde el detalle entra entre la
fila madre y la siguiente. Hay que meter el
despliegue dentro de la misma tabla.

## What Changes

- `ServerTable` gana una opción opt-in de
  filas anidadas, reutilizable. Usa Nested
  Tables de Tabulator 6 (`rowFormatter` +
  Tabulator hija con columnas propias).
  Data Tree queda fuera. Solo `ServerTable`
  instancia Tabulator (R-FE-07).
- La tabla hija no es un segundo ServerTable
  paginado: sin toolbar, sin filtros de
  cabecera, sin persistencia.
- El Index de Lotes declara esa opción.
  Un solo producto abierto a la vez. El
  despliegue sale solo del chevron de
  Acciones. Un producto con flag y cero
  lotes se despliega vacío.
- Fondo de las sublíneas: `#E6F6F2`.
- Recarga al expandir: el endpoint actual
  por producto. El JSON padre no incluye
  todos los lotes.
- Sin la opción, los listados planos de
  ServerTable no cambian.
- Este change no aplica el anidamiento a
  otros Index (pedidos, albaranes, etc.).

## Capabilities

### New Capabilities

- (ninguna)

### Modified Capabilities

- `inventory-lots`: las sublíneas del Index
  se ven dentro del mismo ServerTable, bajo
  la fila del producto; acordeón de un
  producto; fondo `#E6F6F2`. Columnas,
  acciones Ver/Eliminar, JSON y rutas no
  cambian.
- `server-table-reference`: opción opt-in
  de filas anidadas (Nested Tables); la
  hija la crea solo ServerTable; listados
  sin la opción siguen planos.

## Impact

- UI: `ServerTable`, Index de Lotes,
  `tabulator-erp.css`, `frontend.md` §3/§4.
- Sin migraciones, sin rutas nuevas, sin
  cambio del contrato JSON de sublíneas
  (R-URL-01 intacto).
- Ficha Inventory y glosario (`nestedRows`).
- `module-map.md`: sin dependencia ni
  evento nuevo.
- E2E §4: N/A.
- Fuera: CRUD de lotes, alta, código,
  histórico, delete, puesto, saldo, Data
  Tree, varios productos abiertos, clic
  en la fila padre, segundo ServerTable
  paginado, anidar otros Index ahora.
