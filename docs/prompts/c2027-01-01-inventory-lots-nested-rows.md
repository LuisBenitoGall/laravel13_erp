<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2027-01-01-inventory-lots-nested-rows
Rule: 10-architecture
Summary: Las sublíneas de lote del Index de Lotes
    dejan de pintarse fuera de la tabla. Se despliegan
    dentro del mismo ServerTable, como en v1, con
    fondo #E6F6F2. ServerTable gana una opción
    reutilizable de filas anidadas.
Goals:
- El despliegue de sublíneas de un producto queda
  dentro de la misma tabla del Index de Lotes, no
  en un bloque debajo (Luis; foto actual vs v1).
- Un solo producto abierto a la vez; al abrir
  otro se cierran el resto (Luis).
- El despliegue se dispara solo desde el chevron
  de la columna Acciones (Luis). Pulsar la fila
  padre no despliega.
- Un producto con flag y cero lotes se puede
  desplegar vacío (Luis).
- Fondo de las sublíneas: #E6F6F2 (Luis), para
  distinguirlas de la fila madre.
- Comprobar que Tabulator permite anidamiento y,
  en caso afirmativo, preparar ServerTable para
  reutilizar esa opción en otros listados con
  líneas anidadas (Luis).
- Criterio de Luis: usar lo que ya funciona en
  Tabulator; no inventar un mecanismo paralelo.
  El punto 2 (HTML vs Tabulator hija) lo delegó
  a explore. Quedó: ejemplo oficial Nested
  Tables de Tabulator 6 (`rowFormatter` +
  Tabulator hija). Data Tree queda fuera:
  exige las mismas columnas en padre e hijo.
- La Tabulator hija la crea solo ServerTable
  (R-FE-07). Lotes no instancia Tabulator.
  La hija no es un segundo ServerTable
  paginado: sin toolbar, sin filtros de
  cabecera, sin persistencia.
- Recarga de sublíneas al expandir: el
  endpoint actual por producto. No meter
  todos los lotes en el JSON padre.
NonGoals:
- No reabrir CRUD de lotes, alta, código,
  histórico, delete, puesto ni reglas de
  saldo. Acciones de sublínea siguen siendo
  Ver (histórico) y Eliminar si está vacío.
- No Data Tree de Tabulator.
- No desplegar varios productos a la vez.
- No desplegar al pulsar la fila padre.
- No cambiar el contrato JSON ni las rutas
  del endpoint de sublíneas (puede quedarse
  como está).
- No aplicar ahora el anidamiento a otros
  Index (pedidos, albaranes, etc.): solo
  dejar la opción en ServerTable y usarla
  en Lotes.
- No segundo ServerTable paginado para las
  sublíneas.
Skills:
- openspec-propose
- inertia-react-development
- v1-reference
Notes:
- Origen: `/opsx-explore` 2027-01-01. Change
  de lotes ya archivado:
  `c2026-12-30-inventory-lots-crud`. Hoy el
  Index monta ServerTable padre y, al
  desplegar, una tabla HTML en un
  `<section>` debajo del paginador. Con
  pocos registros ya obliga a scroll.
- El design archivado dejó las sublíneas
  fuera de Tabulator y anotó el riesgo.
  Este change corrige el layout, no las
  columnas ni el contenido de la sublínea
  (código, fecha, saldo, ubicaciones,
  acciones).
- Referencia visual v1: listado de pedidos,
  `row.child()` de DataTables; el detalle
  entra entre la fila madre y la siguiente,
  dentro de la misma tabla. No clonar v1.
- Tabulator 6.5 (`tabulator-tables`): Nested
  Tables es el ejemplo oficial con
  `rowFormatter` y `row.getElement()`. No
  hay módulo nativo de child-rows; abrir y
  cerrar lo gobierna la app (`row.reformat()`
  y estado de la fila), como documenta el
  autor. ServerTable hoy no expone esa
  opción.
- Comportamiento debatido al cerrar el
  layout: reabrir el mismo chevron colapsa;
  al cambiar página, filtro u orden se
  colapsa; tras borrar un lote se recargan
  las sublíneas del producto que sigue
  abierto; clics dentro del bloque verde no
  cierran el padre; listados planos de
  ServerTable no cambian.
- Estilos de tabla: solo `tabulator-erp.css`
  (frontend.md). Color pedido: #E6F6F2.
- R-FE-07: ningún módulo instancia
  Tabulator fuera de ServerTable.
- R-URL-01: no hay URIs nuevas debatidas.
- Idioma: español. Ficha:
  `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture
  con este fichero. Explore no lanza el 10.
- Prohibido `migrate:fresh` / wipe de
  `laravel13_erp`.

## ADDED Requirements

### Requirement: ServerTable con filas anidadas opt-in
El wrapper `ServerTable` SHALL ofrecer una
opción opt-in de filas anidadas reutilizable
en listados futuros. El anidamiento SHALL
usar el patrón Nested Tables de Tabulator
(`rowFormatter` y Tabulator hija con
columnas propias). SHALL NOT usar Data
Tree. Solo `ServerTable` SHALL instanciar
Tabulator (R-FE-07). La tabla hija SHALL
NOT ser un ServerTable paginado. Sin la
opción, los listados planos SHALL
permanecer como hoy. Estilos en
`tabulator-erp.css`.

#### Scenario: Listado sin opción de anidado
- **WHEN** un Index usa ServerTable sin la
  opción de filas anidadas
- **THEN** el listado se comporta como un
  ServerTable plano actual

#### Scenario: Detalle dentro de la fila
- **WHEN** un listado declara la opción y el
  actor despliega una fila
- **THEN** el detalle aparece dentro de esa
  misma tabla, bajo la fila madre, no en un
  bloque fuera del ServerTable

### Requirement: Acordeón de un producto en Lotes
El Index de Lotes SHALL permitir un solo
producto desplegado a la vez. Al desplegar
otro, el anterior SHALL cerrarse. El
despliegue SHALL dispararse solo con el
chevron de Acciones.

#### Scenario: Abrir un segundo producto
- **WHEN** hay un producto desplegado y el
  actor pulsa el chevron de otro
- **THEN** se cierra el primero y se abre el
  segundo, con sus sublíneas dentro de la
  tabla

#### Scenario: Clic en la fila padre
- **WHEN** el actor pulsa la fila del
  producto fuera del chevron de Acciones
- **THEN** no se despliegan ni se ocultan
  las sublíneas

#### Scenario: Reabrir el mismo chevron
- **WHEN** un producto está desplegado y el
  actor pulsa otra vez su chevron
- **THEN** las sublíneas se ocultan

### Requirement: Fondo de sublíneas de lote
Las sublíneas desplegadas SHALL usar
fondo `#E6F6F2`. La fila madre SHALL
seguir distinguible de las hijas.

#### Scenario: Color del bloque hijo
- **WHEN** un actor despliega un producto
  con lotes
- **THEN** el bloque de sublíneas se ve con
  fondo `#E6F6F2`

---

## MODIFIED Requirements

### Requirement: Listado por producto con sublíneas
Sigue el listado por producto y las
columnas de sublínea. Cambia el sitio: las
sublíneas SHALL verse dentro del mismo
ServerTable, bajo la fila del producto.
Un producto sin lotes SHALL poder
desplegarse vacío. Sigue R-TEN-05 y las
flags `can` del controller.

#### Scenario: Sublíneas del producto
- **WHEN** un actor autorizado despliega un
  producto con `batch_management` y dos lotes
- **THEN** ve, dentro de la misma tabla y
  bajo esa fila, código, fecha de creación,
  saldo y almacenes con saldo de cada lote

#### Scenario: Producto con flag y sin lotes
- **WHEN** un producto tiene `batch_management`
  y aún no tiene lotes
- **THEN** aparece en el Index y puede
  desplegarse vacío, con el aviso dentro de
  la fila

#### Scenario: Sin flag no lista
- **WHEN** un producto tiene `batch_management`
  falso
- **THEN** no aparece en el Index de Lotes
