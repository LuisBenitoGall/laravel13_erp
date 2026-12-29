<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-26-inventory-stock-movements
Rule: 10-architecture
Summary: Replantear el alta de movimientos de stock:
    el Index de existencias se mantiene y el alta pasa
    a otra pantalla al estilo de v1 `/admin/stocks`,
    más directa para apuntar decenas de movimientos.
Goals:
- Mantener el Index de Inventario como consulta de
  existencias (Luis).
- La pantalla de movimientos es otra, al estilo de
  v1 (Luis). Referencia: `/admin/stocks`.
- CTA de alta arriba en el Index: abre el puesto
    vacío; hay que buscar el artículo (Luis: ok al
    recorte).
- Desde una fila del Index se abre la pantalla de
  movimientos solo con el artículo preseleccionado
  (Luis). El almacén no se preselecciona (Luis:
  sólo artículo).
- Elegir el artículo en el buscador lo carga, sin
  botón Mostrar (Luis: ok).
- Con el artículo cargado se ven sus almacenes; se
  elige almacén y entonces el formulario (estilo
    v1; Luis: sólo artículo, el almacén después).
- Tras Guardar se recuerda todo: artículo, almacén,
  tipo y, si hay mapa, celda (Luis: recuerda todo;
  recuérdala). El formulario sigue abierto, listo
  para otra cantidad (Luis: sí).
- En esa pantalla se mantienen los últimos 5
  movimientos, como en v1 (Luis).
- Permiso de alta: `inventory.create` (ya vigente).
- URIs bajo `/admin` (R-URL-01). Company de sesión
  (R-TEN-05).
NonGoals:
- Sustituir el Index por el puesto tipo v1 (Luis:
  mantén el Index).
- Preseleccionar el almacén al abrir desde la fila
  (Luis: sólo artículo).
- Observaciones, documento, empleado.
- Traspaso entre celdas del mismo almacén (oleada
  11).
- Listado de histórico de toda la empresa.
- Pantalla de `StockTotal`.
- Lotes, nº de serie, reservas.
- Canvas.
- Migración de datos v1.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-25/26.
- Hoy: alta en página Create; cada Guardar vuelve
  al Index y el formulario queda vacío. Index
  producto+almacén; Acciones: histórico y detalle
  de celdas. Histórico archivado. Tipos Active;
  celda si hay mapa; sin observaciones.
- Luis: no le convence el alta actual; debe ser
  más directa para decenas de movimientos; similar
  a v1 `/admin/stocks`, mejorándola.
- v1: buscar producto, Mostrar, stock por todos
  los almacenes, elegir almacén, tipo+cantidad,
  Guardar, vuelve al mismo producto. Últimos 5
  movimientos en la misma pantalla. Tras Guardar
  v1 no deja el almacén elegido; Luis pidió
  recordar todo.
- No debatido: URI exacta de la pantalla de
  movimientos; si el buscador usa nombre y código
  como v1; si los últimos 5 son de la company
  (v1) o del artículo cargado; flujo visual del
  traspaso en el puesto (el signo `x` sigue
  vigente); si `/create` desaparece. 10 no
  inventa: A/B o pregunta.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con
  este fichero.

## ADDED Requirements

### Requirement: Pantalla de movimientos al estilo v1
El sistema SHALL ofrecer el alta de movimientos en
una pantalla distinta del Index, al estilo de v1
`/admin/stocks`. El Index de existencias SHALL
mantenerse. Elegir el artículo en el buscador SHALL
cargarlo, sin botón Mostrar. Con el artículo
cargado SHALL mostrarse sus almacenes; el
formulario SHALL aparecer al elegir almacén. SHALL
exigir `inventory.create`. Las URIs SHALL vivir
bajo `/admin` (R-URL-01).

#### Scenario: CTA abre el puesto vacío
- **WHEN** un actor con `inventory.create` usa el
  CTA de alta del Index
- **THEN** abre la pantalla de movimientos sin
  artículo preseleccionado

#### Scenario: Carga al elegir artículo
- **WHEN** un actor autorizado elige un artículo
  en el buscador
- **THEN** ve sus almacenes, sin pulsar Mostrar

#### Scenario: Formulario al elegir almacén
- **WHEN** un actor autorizado elige un almacén
  del artículo cargado
- **THEN** aparece el formulario de movimiento
  de ese almacén

### Requirement: Fila del Index abre el puesto con el artículo
Desde una fila del Index de Inventario, un actor
con `inventory.create` SHALL poder abrir la
pantalla de movimientos con el artículo de esa
fila preseleccionado. SHALL NOT preseleccionar el
almacén de la fila.

#### Scenario: Solo artículo
- **WHEN** un actor con `inventory.create` abre
  el puesto desde la fila Tornillo X / Nave B
- **THEN** el artículo es Tornillo X y el
  almacén aún no está elegido

### Requirement: Recordar contexto tras Guardar
Tras Guardar un movimiento, el sistema SHALL
permanecer en la pantalla de movimientos y SHALL
recordar artículo, almacén, tipo y, si el almacén
tiene mapa, celda. El formulario SHALL seguir
abierto, listo para otra cantidad.

#### Scenario: Siguiente cantidad
- **WHEN** un actor autorizado guarda un
  movimiento
- **THEN** siguen el mismo artículo, almacén,
  tipo y celda, y puede apuntar otra cantidad
  sin volver al Index

### Requirement: Últimos 5 movimientos
La pantalla de movimientos SHALL mostrar los
últimos 5 movimientos, como en v1.

#### Scenario: Últimos 5 visibles
- **WHEN** un actor autorizado abre la pantalla
  de movimientos
- **THEN** ve los últimos 5 movimientos

## MODIFIED Requirements

### Requirement: Alta manual desde Inventario
El CTA de alta sigue arriba en el Index y exige
`inventory.create`. El alta deja de ser la página
Create: abre la pantalla de movimientos al estilo
v1. El producto sigue pudiendo elegirse aunque aún
no figure en el Index. Celda si hay mapa. Sin
observaciones. URIs bajo `/admin/stocks/inventory`.

#### Scenario: CTA visible con create
- **WHEN** un actor con `inventory.create` abre el
  Index de Inventario
- **THEN** ve el CTA de alta arriba

#### Scenario: Sin permiso create
- **WHEN** un actor sin `inventory.create` y sin
  Super Admin intenta apuntar un movimiento
- **THEN** recibe 403

#### Scenario: Producto aún no inventariado
- **WHEN** un actor autorizado apunta el primer
  movimiento de un producto con `stock_management`
- **THEN** el producto pasa a constar en Inventario

### Requirement: Index de existencias producto y almacén
El Index sigue listando existencias producto +
almacén. Suma el acceso a la pantalla de
movimientos desde la fila, solo con el artículo
preseleccionado.

#### Scenario: Fila abre movimientos
- **WHEN** un actor con `inventory.create` usa el
  acceso de la fila
- **THEN** abre la pantalla de movimientos con
  ese artículo

### Requirement: Sin histórico ni alta en este corte
El histórico sigue en Acciones. El alta ya no es
la página Create: vive en la pantalla de
movimientos.

#### Scenario: Sin histórico ni alta
- **WHEN** un actor recorre Inventario
- **THEN** hay histórico desde Acciones y el alta
  abre la pantalla de movimientos
