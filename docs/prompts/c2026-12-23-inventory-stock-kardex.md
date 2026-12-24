<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-23-inventory-stock-kardex
Rule: 10-architecture
Summary: Oleada 6 del mapa/stock: catálogo global de tipos de
    movimiento en Configuración (CRUD + semilla de 4 básicos) y
    contrato persistible del kardex (línea inmutable, saldo de
    almacén guardado). Sin pantallas de kardex. Traspaso `x`
    espera a la oleada 8.
Goals:
- Catálogo de tipos de movimiento en Configuración: global,
  sin `company_id`, universal para todas las empresas (Luis).
  CRUD en esta oleada. Functionality propia, como Unidades
  (Luis).
- Signos de tipo: `s` suma; `r` resta; `x` traspaso entre
  almacenes (por dentro resta + suma); `y` devolución interna
  y suma (Luis).
- Semilla de básicos (Luis: vale por ahora): `EM` entrada
  manual `s`; `SM` salida manual `r`; `TA` traspaso almacén
  `x`; `DI` devolución interna `y`. El resto se dará de alta
  a mano.
- Kardex persistible: línea inmutable. `store_id` siempre.
  Hueco vacío si el almacén no tiene mapa; informado si lo
  tiene. Producto sin `stock_management` no mueve.
- Cada línea guarda el saldo resultante de **producto +
  almacén**. El desglose por hueco no hace falta para el
  stock del producto; se verá en el detalle del almacén
  (Luis). Saldo negativo permitido (Luis).
- Hueco Inactive no se puede usar (Luis).
- Cantidad: unidad del producto; si no tiene, la Unit global
  por defecto (Luis).
- En este corte el contrato puede apuntar `s` / `r` / `y`.
  Sin listado ni alta manual de kardex (Luis: pantallas en
  7 y 8).
- Kardex, cuando se vea, bajo Almacenes (Luis).
- URIs bajo `/admin` (R-URL-01). Líneas de kardex: R-TEN-05.
NonGoals:
- Listado y consulta de saldo / movimientos (oleada 7).
- Alta manual entrar / salir (oleada 8).
- Traspaso `x` (Luis: espera a la oleada 8).
- Saldo por hueco en UI (oleada 7; detalle de almacén).
- `StockTotal`, reservas, lotes, nº de serie (oleadas 8–9).
- Functionality propia del kardex (Luis: por ahora Almacenes).
- Reabrir mapa, Generar, Ampliar, borrar zonas/huecos, apagar
  mapa.
- Canvas / plano (oleada 13).
- Migración de datos v1.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-23. Plan:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
- Hoy: mapa usable (zonas, huecos, Generar, Ampliar). No hay
  `Stock`. Product ya tiene `stock_management`. Unidades:
  catálogo global + default `unidad`. Almacén: Edit, no Show.
- v1: tipos en `stock_movements` con `company_id`; Luis pide
  v2 sin `company_id`. Líneas v1 en `stocks` con `result` por
  producto+almacén. Signo `y` en v1 = devolución interna; el
  alta manual v1 no trataba `y`.
- Luis: Configuración, universal; CRUD ya; semilla de 4;
  saldo guardado por almacén; negativo sí; Inactive no;
  pantallas kardex 7/8; `x` en 8; kardex bajo Almacenes.
- No debatido: Active/Inactive de tipos, borrado, candado si
  el tipo ya tiene líneas, slug de Functionality, decimales
  de cantidad. 10 no inventa: A/B o pregunta.
- Saldo por hueco: 10 no guarda un segundo `result` de hueco
  salvo A/B; el debate dejó el grano en almacén.
- Inventory lee Product (`stock_management`, unidad) en este
  corte; module-map ya prevé Inventory → Catalog = D.
- Kernel: CurrentCompany, R-TEN-05 en líneas, R-URL-01,
  R-BD-03 (kardex sin soft delete). Catálogo global: patrón
  Unidades.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Catálogo global de tipos de movimiento
El sistema SHALL persistir los tipos de movimiento de stock
como catálogo global, sin `company_id`, común a todas las
empresas. El CRUD SHALL vivir en Configuración, con
Functionality propia, al estilo Unidades. Cada tipo SHALL
tener un signo `s`, `r`, `x` o `y`. `s` SHALL sumar. `r`
SHALL restar. `x` SHALL ser traspaso entre almacenes. `y`
SHALL ser devolución interna y sumar. Las URIs SHALL
cumplir R-URL-01.

#### Scenario: Tipos visibles entre companies
- **WHEN** dos companies distintas consultan el catálogo
- **THEN** ven los mismos tipos, sin filtro de tenant

#### Scenario: CRUD en Configuración
- **WHEN** un actor autorizado abre Configuración de tipos
- **THEN** puede listar y mantener tipos con Functionality
  propia

### Requirement: Semilla de tipos básicos
El sistema SHALL sembrar al menos `EM` (entrada manual,
`s`), `SM` (salida manual, `r`), `TA` (traspaso almacén,
`x`) y `DI` (devolución interna, `y`). SHALL permitir
crear el resto a mano.

#### Scenario: Semilla presente
- **WHEN** un actor autorizado lista los tipos tras la
  semilla
- **THEN** ve `EM`, `SM`, `TA` y `DI` con esos signos

### Requirement: Línea de kardex inmutable con almacén
El sistema SHALL persistir el kardex como histórico
inmutable. Cada línea SHALL tener `store_id`. SHALL NOT
usar soft delete en la línea. Producto sin
`stock_management` SHALL NOT generar línea. Las líneas
SHALL pertenecer a la company de sesión (R-TEN-05).

#### Scenario: Sin stock_management
- **WHEN** se intenta apuntar stock de un producto con
  `stock_management` falso
- **THEN** la operación se rechaza y no hay línea nueva

#### Scenario: Aislamiento tenant
- **WHEN** se apunta o lee una línea de kardex
- **THEN** solo aplica la company de sesión (R-TEN-05)

### Requirement: Hueco según mapa e Inactive
Si el almacén no tiene mapa, la línea SHALL dejar el
hueco vacío. Si tiene mapa, la línea SHALL informar el
hueco de ese almacén. Un hueco Inactive SHALL NOT usarse.

#### Scenario: Almacén sin mapa
- **WHEN** se apunta stock en un almacén sin mapa
- **THEN** la línea queda con almacén y sin hueco

#### Scenario: Hueco Inactive
- **WHEN** se intenta usar un hueco Inactive
- **THEN** la operación se rechaza

### Requirement: Saldo de almacén guardado
Cada línea SHALL guardar el saldo resultante de ese
producto en ese almacén. El sistema SHALL permitir saldo
negativo. El stock del producto SHALL poder conocerse
por almacén, sin exigir cantidad por hueco.

#### Scenario: Saldo tras salida
- **WHEN** el almacén tiene saldo 10 y se apunta una
  resta de 12
- **THEN** la línea guarda saldo −2

#### Scenario: Grano almacén
- **WHEN** hay varias líneas del mismo producto y
  almacén, con o sin hueco
- **THEN** el saldo guardado es el de producto + almacén

### Requirement: Unidad de la cantidad
La cantidad de la línea SHALL interpretarse en la unidad
del producto. Si el producto no tiene unidad, SHALL
aplicarse la Unit global por defecto.

#### Scenario: Producto sin unidad
- **WHEN** se apunta stock de un producto sin unidad
- **THEN** la cantidad usa la Unit global por defecto

### Requirement: Signos s r y en este corte
En este corte el contrato SHALL poder persistir líneas
de tipos `s`, `r` e `y`. SHALL NOT persistir traspaso
`x` (queda para la oleada 8). SHALL NOT exponer listado
ni alta manual de kardex (oleadas 7 y 8).

#### Scenario: Devolución interna suma
- **WHEN** se apunta una línea de tipo `y`
- **THEN** el saldo del almacén aumenta

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay listado ni alta manual de kardex

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del
mapa. La UI de zonas, huecos, generador y Ampliar siguen
en sus capabilities. El kardex SHALL vivir en
`inventory-stock-kardex`. SHALL NOT exponer canvas.
SHALL NOT añadir Functionality de menú del mapa.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks
- **THEN** no hay canvas

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar reservas, lotes,
vínculo almacén↔producto en UI, código, teléfono, fax,
observaciones ni flags v1. SHALL NOT migrar datos v1.
El CRUD de almacenes SHALL NOT ofrecer canvas. El
kardex persistible vive en `inventory-stock-kardex`.
Create de almacén SHALL NOT mostrar el mapa. Edit SHALL
ofrecer el tab Zonas.

#### Scenario: Sin canvas ni flags
- **WHEN** se revisan rutas y UI de almacenes de este
  corte
- **THEN** no hay canvas, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas
  ni huecos

### Requirement: Fuera de alcance de este corte
Este capability de flags de producto SHALL NOT gestionar
reservas, CRUD de lotes, nº de serie, Index de flags,
Functionality Batch ni candados por movimientos. El
kardex SHALL vivir en `inventory-stock-kardex`.

#### Scenario: Flags sin CRUD de lotes
- **WHEN** se revisan rutas y UI de flags de producto
- **THEN** no hay CRUD de lotes ni columnas nuevas en
  el Index de productos
