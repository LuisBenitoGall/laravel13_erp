<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-24-inventory-stock-inventory
Rule: 10-architecture
Summary: Oleada 7 del mapa/stock: consulta de existencias
    en Stocks → Inventario (Functionality propia) y desglose
    por celda en Inventario y en el almacén. Rename UI
    hueco → celda (ES/CA; EN sigue Bin). Sin histórico ni
    alta. Candado: celda con stock no se desactiva.
Goals:
- Histórico de movimientos espera a la oleada siguiente
  (Luis). La 7 es solo consulta de existencias.
- Nuevo punto de menú en Stocks, a continuación de
  Almacenes. Rótulo Inventario (Luis). Functionality
  propia (Luis).
- Fila del Index de Inventario = producto + almacén
  (Luis: A). Columnas: producto, almacén, cantidad,
  unidad (Luis: ok).
- Producto con `stock_management` y sin movimientos no
  aparece (Luis). Saldo a cero tras haber movimientos
  desaparece (Luis). Saldo negativo (−2) sí aparece
  (Luis).
- Abrir una fila de Inventario muestra las celdas de ese
  producto en ese almacén (Luis). Almacén sin mapa: al
  abrir la fila, solo el saldo del almacén, sin tabla de
  celdas (Luis).
- Desglose por celda también en el almacén (Luis: ambos):
  columna cantidad en el listado de celdas de la zona
  (suma de todos los productos de esa celda; Luis: sí) y
  tab Existencias en el Edit del almacén (fila producto +
  celda, solo saldo ≠ 0; Luis: ok).
- Hueco Inactive: no debería haber cantidad (Luis). Un
  hueco/celda con stock no se puede desactivar (Luis).
- Terminología UI en esta oleada (Luis): castellano
  Celda; catalán se cambia; inglés se mantiene Bin.
  El tramo de plantilla `slot` (hoy «hueco») también
  pasa a celda (Luis). Internamente no hace falta
  cambiar nada (Luis): `StoreBin` / `store_bins`.
- Manager y guest consultan Inventario (Luis). Guest:
  solo Index (Luis).
- URIs bajo `/admin` (R-URL-01). Existencias de la
  company de sesión (R-TEN-05).
NonGoals:
- Histórico / listado de movimientos (Luis: espera a la
  siguiente).
- Alta manual entrar / salir / traspaso `x` (oleada 8).
- `StockTotal`, reservas, lotes, nº de serie.
- Canvas / plano (oleada 13).
- Reabrir Generar, Ampliar, borrar zonas/celdas, apagar
  mapa.
- Cambiar nombres internos (`StoreBin`, tablas, slugs
  de código).
- Migración de datos v1.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-23/24. Plan:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
- Oleada 6 archivada: kardex `Stock` persistible, saldo
  `result` por producto+almacén, sin UI. Mapa usable.
  Almacén: Edit, no Show; tabs General | Zonas. Celdas
  se listan por zona.
- Luis pidió menú `/Stocks/Inventario`. Kernel R-URL-01:
  la URI real irá bajo `/admin/stocks/…`. 10 no inventa
  el slug de Functionality (inglés, inmutable).
- Kernel: Functionality = subítem de menú + permisos.
  `.view` = Index/menú; `.viewAny` = detalle. Guest solo
  Index. Abrir fila de Inventario es detalle: 10 aplica
  kernel; no debatido el seed exacto de manager más allá
  de «consultan».
- Grafía catalana de Celda no la dictó Luis (en el
  debate se ofreció Cel·la). 10 no inventa: pregunta o
  A/B.
- Tab Existencias en almacén **sin** mapa: no debatido.
- Celdas vacías en el listado de zona: se dijo que
  siguen en el mapa con cantidad 0; Luis dio ok a esa
  lectura. Inventario y Existencias ocultan el cero.
- Oleada 6: no segundo `result` guardado por hueco; la 7
  suma líneas. No reabrir salvo que 10 lo necesite.
- v1: consulta por producto y saldo por almacén; sin
  ubicaciones internas.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Functionality Inventario en Stocks
El sistema SHALL exponer en el Module `stocks` una
Functionality propia de consulta de existencias, con
rótulo Inventario, en el menú a continuación de
Almacenes. Las URIs SHALL cumplir R-URL-01.

#### Scenario: Menú Inventario tras Almacenes
- **WHEN** un actor autorizado abre Stocks
- **THEN** ve Almacenes e Inventario, en ese orden

#### Scenario: Sin permiso de Inventario
- **WHEN** un actor sin permiso de Index de Inventario
  y sin Super Admin fuerza el Index
- **THEN** recibe 403

### Requirement: Index de existencias producto y almacén
El Index de Inventario SHALL listar existencias con
grano producto + almacén. SHALL mostrar producto,
almacén, cantidad y unidad. SHALL NOT listar filas con
saldo cero. SHALL listar saldo negativo. Un producto
sin movimientos SHALL NOT aparecer. Las lecturas SHALL
aplicar la company de sesión (R-TEN-05). Guest SHALL
poder abrir el Index y SHALL NOT abrir el detalle.

#### Scenario: Solo saldos distintos de cero
- **WHEN** un producto tiene saldo 10 en un almacén y
  saldo 0 en otro
- **THEN** el Index muestra la fila del saldo 10 y no
  la del saldo 0

#### Scenario: Negativo visible
- **WHEN** un producto tiene saldo −2 en un almacén
- **THEN** el Index muestra esa fila con −2

#### Scenario: Guest solo Index
- **WHEN** un guest con permiso de Index abre Inventario
- **THEN** ve el listado y no abre el detalle de la fila

### Requirement: Detalle de celdas desde Inventario
Al abrir una fila de Inventario de un almacén con mapa,
el sistema SHALL mostrar las celdas de ese producto en
ese almacén. Si el almacén no tiene mapa, SHALL mostrar
el saldo del almacén sin tabla de celdas.

#### Scenario: Fila con mapa
- **WHEN** un actor autorizado abre una fila de un
  almacén con mapa
- **THEN** ve las celdas de ese producto en ese almacén

#### Scenario: Fila sin mapa
- **WHEN** un actor autorizado abre una fila de un
  almacén sin mapa
- **THEN** ve el saldo del almacén y no una tabla de
  celdas

### Requirement: Existencias en el almacén
El Edit del almacén SHALL ofrecer un tab Existencias
con una fila por producto + celda y solo saldo ≠ 0.
El listado de celdas de una zona SHALL incluir una
columna de cantidad igual a la suma de todos los
productos de esa celda.

#### Scenario: Tab Existencias
- **WHEN** un actor autorizado abre el tab Existencias
  de un almacén
- **THEN** ve filas producto + celda con saldo ≠ 0

#### Scenario: Cantidad en listado de celdas
- **WHEN** una celda tiene varios productos
- **THEN** la columna cantidad muestra la suma de
  todos ellos

### Requirement: Celda con stock no se desactiva
El sistema SHALL impedir desactivar una celda que
tenga stock.

#### Scenario: Desactivar celda con stock
- **WHEN** se intenta desactivar una celda con
  cantidad distinta de cero
- **THEN** la operación se rechaza

### Requirement: Terminología UI celda
En las vistas, el sitio nombrado del mapa SHALL
llamarse Celda en castellano. El catalán SHALL
cambiarse. El inglés SHALL seguir Bin. El tramo de
plantilla `slot` SHALL usar el mismo rótulo de UI.
Los nombres internos SHALL permanecer.

#### Scenario: Listado de celdas en castellano
- **WHEN** un actor abre el listado de sitios de una
  zona en castellano
- **THEN** la UI dice Celda / Celdas y no Hueco

## MODIFIED Requirements

### Requirement: Sin UI de kardex en este corte
La consulta de saldo de existencias SHALL vivir en
la oleada 7 (`inventory-stock-inventory`). Este
capability de kardex SHALL NOT exponer alta manual.
El histórico de movimientos espera a una oleada
posterior.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en el corte de
  kardex persistible
- **THEN** no hay listado ni alta manual de kardex

### Requirement: Status Active e Inactive del hueco
Un actor autorizado SHALL poder activar o desactivar
una celda. Desactivar SHALL NOT liberar ni reciclar
el código. SHALL NOT desactivar una celda con stock.
Este corte SHALL NOT editar el código ni cambiarlo
de zona.

#### Scenario: Desactivar conserva código
- **WHEN** se desactiva una celda sin stock
- **THEN** queda Inactive y su código sigue ocupado
  en el almacén

#### Scenario: Reactivar
- **WHEN** se activa una celda Inactive
- **THEN** queda Active con el mismo código

### Requirement: Fuera de alcance de este corte
El CRUD de almacenes SHALL NOT ofrecer canvas. El
Edit SHALL ofrecer el tab Zonas y, en la oleada 7,
el tab Existencias. Create SHALL NOT mostrar el
mapa. El kardex persistible vive en
`inventory-stock-kardex`. La consulta de
existencias vive en `inventory-stock-inventory`.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes del
  corte CRUD
- **THEN** no hay canvas, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni
  zonas ni celdas

### Requirement: Module stocks y Functionality stores
El Module `stocks` SHALL seguir con Functionality
`stores`. La oleada 7 SHALL añadir la Functionality
de Inventario a continuación de Almacenes.

#### Scenario: Menú con capas y permiso
- **WHEN** el Module está Active, la company
  autorizada y encendida, y el actor tiene
  `stores.view`
- **THEN** el ítem de menú Almacenes es visible y
  apunta a `/admin/stocks/stores`

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible
del mapa. La consulta de existencias SHALL vivir en
`inventory-stock-inventory`. SHALL NOT exponer
canvas. SHALL NOT añadir Functionality de menú del
mapa.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks del
  contrato del mapa
- **THEN** no hay canvas
