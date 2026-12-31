<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-30-inventory-lots-crud
Rule: 10-architecture
Summary: Segundo corte de lotes: CRUD visible, alta
    manual de lotes vacíos y selector obligatorio en el
    puesto si `batch_management`. El lote `1` sigue
    distinto. Sin patrones, caducidad ni FEFO.
Goals:
- Functionality nueva de Lotes bajo Module `stocks`,
  ítem de menú a continuación de Inventario. URIs
  bajo `/admin` (R-URL-01).
- Listado por producto, con sublíneas desplegables
  de los lotes de cada producto. Solo productos con
  `batch_management`. Columnas de lote: código,
  fecha de creación, saldo del lote, ubicaciones
  (almacenes con saldo de ese lote) y acciones.
- Acciones de la sublínea: Ver = histórico de ese
  lote; Eliminar solo si el lote está vacío. Sin
  Edit. El código del lote no se modifica.
- CRUD: Index, Create, Ver (histórico) y Delete.
  El alta crea un lote vacío (saldo 0). La cantidad
  entra solo con un movimiento de stock `qty > 0`
  sobre el lote elegido: ahora el puesto manual;
  más adelante una orden de producción.
- Código manual: letras `A–Z` `a–z`, números
  `0–9`, guion `-` y guion bajo `_`; máximo 50.
  Código `1` reservado. Único por producto (regla
  ya persistida).
- Sin `batch_management` no se generan lotes
  distintos del `1`. El `1` nace con la primera
  cantidad y puede mostrarse en CRUD y selector
  cuando el flag está encendido.
- Puesto: si `batch_management`, en entrada y
  devolución el lote es obligatorio (elegir uno
  existente o crear uno nuevo). En salida y
  traspaso se puede elegir lote; si no se elige,
  FIFO. En salida y traspaso no se ofrece crear
  lote. Flag apagado: el puesto sigue sin pedir
  lote.
NonGoals:
- Patrones de numeración de lote y
  `NumberingPattern` / `NumberingService` para
  lotes (change posterior).
- Renombrar el código del lote, incluido el `1`.
- `expiry_management`, fecha de caducidad, FEFO,
  aviso y bloqueo de caducados.
- CTA Configuración en el Index de Inventario.
- Órdenes de trabajo / producción (solo queda el
  contrato: la cantidad entra por movimiento).
- Nº de serie. Columna de lote en el histórico
  de producto. Rediseño del Index de Inventario.
- Atajo desde la sublínea de lote al puesto.
- Reabrir layout del puesto, almacenes o mapa.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore` 2026-12-30. Corte
  anterior archivado: `c2026-12-29-inventory-lots`
  (maestro `Lot`, kardex con `lot_id`, lote `1`,
  asignación oculta).
- El modelo `Lot` ya existe. Este corte lo hace
  visible. Naming v2: `Lot`, no `Batch`.
- Incongruencia cerrada: la spec viva dice que el
  lote nace con la primera cantidad y que un
  producto sin movimientos no tiene lotes. Eso
  impide lotes vacíos. Nueva regla: lotes
  nombrados pueden nacer vacíos; el saldo sigue
  saliendo solo del kardex.
- Lote `1`: trato distinto. Sin
  `batch_management` solo existe el `1`, oculto
  en el puesto. Con el flag, el `1` puede
  mostrarse.
- Listado con sublíneas desplegables: el
  `<ServerTable>` canónico es plano. 10 diseña
  el listado; si hace falta excepción a
  `frontend.md` §3, declararla en el design.
- Unicidad: el debate del 29 dejó «único al
  menos por producto»; la tabla ya es unique
  `(company_id, product_id, code)`. Este hilo
  no reabrió unicidad por company.
- Slug de Functionality, ruta exacta y set
  Spatie canónico: 10, alineado a kernel
  (Functionality = permiso y subítem de menú).
- FIFO de este corte = no elegir lote en
  salida/traspaso. FEFO queda para caducidad.
- R-URL-01: toda URI autenticada bajo `/admin`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con
  este fichero. Explore no lanza el 10.
- Prohibido `migrate:fresh` / wipe de
  `laravel13_erp`.

## ADDED Requirements

### Requirement: Functionality de Lotes bajo Stocks
El sistema SHALL registrar una Functionality
nueva de Lotes bajo Module Optional `stocks`,
con ítem de menú a continuación de Inventario.
Las URIs autenticadas SHALL vivir bajo `/admin`
(R-URL-01). El slug, la ruta exacta y los
permisos canónicos los fija 10.

#### Scenario: Menú Lotes tras Inventario
- **WHEN** un actor con Module `stocks`
  disponible y permiso de listado de Lotes
  obtiene el menú
- **THEN** ve Stocks → Lotes después de
  Inventario

#### Scenario: URI bajo admin
- **WHEN** un actor autorizado abre el
  listado de Lotes
- **THEN** la URI vive bajo `/admin`

### Requirement: Listado de lotes por producto
El Index de Lotes SHALL listar productos con
`batch_management` y SHALL permitir desplegar
sublíneas con los lotes de cada producto. Un
producto sin `batch_management` SHALL NOT
aparecer. Cada sublínea de lote SHALL mostrar
código, fecha de creación, saldo del lote,
ubicaciones y acciones. Las ubicaciones SHALL
ser los almacenes con saldo de ese lote. El
lote `1` MAY mostrarse. Las lecturas SHALL
aplicar R-TEN-05.

#### Scenario: Sublíneas del producto
- **WHEN** un actor autorizado despliega un
  producto con `batch_management` y dos lotes
- **THEN** ve las dos sublíneas con código,
  fecha de creación, saldo y almacenes con
  saldo

#### Scenario: Sin flag no lista
- **WHEN** un producto tiene
  `batch_management` falso
- **THEN** no aparece en el Index de Lotes

#### Scenario: Lote 1 visible con flag
- **WHEN** un producto con `batch_management`
  tiene el lote `1`
- **THEN** esa sublínea puede mostrarse

### Requirement: Alta de lote vacío con código manual
El Create de Lotes SHALL crear un lote vacío
(saldo 0) de un producto con `batch_management`
de la company de sesión. El código SHALL
admitir solo `A–Z`, `a–z`, `0–9`, `-` y `_`,
con máximo 50 caracteres. El código `1` SHALL
rechazarse. El código SHALL ser único por
producto. Un producto sin `batch_management`
SHALL NOT crear un lote distinto del `1`.

#### Scenario: Alta vacía
- **WHEN** un actor autorizado crea un lote
  con código válido de un producto con
  `batch_management`
- **THEN** el lote existe con saldo 0 y sin
  línea de kardex

#### Scenario: Código reservado o inválido
- **WHEN** se informa código `1`, un carácter
  no permitido o más de 50 caracteres
- **THEN** el alta se rechaza

#### Scenario: Sin flag no hay lote nombrado
- **WHEN** se intenta crear un lote nombrado
  de un producto con `batch_management` falso
- **THEN** la operación se rechaza

### Requirement: Ver lote abre su histórico
La acción Ver de la sublínea SHALL abrir el
histórico de movimientos de ese lote. SHALL
NOT abrir el puesto.

#### Scenario: Ver histórico del lote
- **WHEN** un actor autorizado usa Ver en la
  sublínea de un lote
- **THEN** ve el histórico de movimientos de
  ese lote

### Requirement: Borrar solo lotes vacíos
Delete SHALL permitirse solo si el lote está
vacío (saldo 0). Un lote con saldo distinto
de 0 SHALL NOT eliminarse. El código del lote
SHALL NOT modificarse. Este corte SHALL NOT
ofrecer Edit.

#### Scenario: Borrar lote vacío
- **WHEN** un actor autorizado elimina un
  lote con saldo 0
- **THEN** el lote deja de listarse

#### Scenario: Rechazo si hay saldo
- **WHEN** se intenta eliminar un lote con
  saldo distinto de 0
- **THEN** la operación se rechaza

#### Scenario: Código inmutable
- **WHEN** un actor recorre el CRUD de Lotes
- **THEN** no hay pantalla para cambiar el
  código

### Requirement: Cantidad solo por movimiento
La cantidad de un lote SHALL entrar solo
mediante un movimiento de stock con `qty > 0`
sobre el lote elegido. El alta del maestro
SHALL NOT inventar saldo. En este corte el
origen es el puesto manual. Una orden de
producción MAY ser origen en un change
posterior; este corte SHALL NOT implementarla.

#### Scenario: Entrada sobre lote vacío
- **WHEN** un lote vacío recibe una entrada
  `qty > 0`
- **THEN** el kardex suma esa cantidad a ese
  lote

#### Scenario: Alta de maestro sin cantidad
- **WHEN** se crea el lote desde el CRUD
- **THEN** el saldo permanece 0 hasta un
  movimiento

### Requirement: Selector obligatorio en entradas
Si el producto tiene `batch_management`, el
puesto SHALL exigir lote en entradas y
devoluciones: elegir un lote existente de ese
producto o crear uno nuevo. La devolución
SHALL tratarse como entrada. Si el producto
ya tiene lotes, la devolución SHALL llevar
lote. Crear lote nuevo SHALL ofrecerse solo
en entradas y devoluciones.

#### Scenario: Entrada sin lote
- **WHEN** un producto con `batch_management`
  apunta una entrada sin elegir ni crear lote
- **THEN** el movimiento se rechaza

#### Scenario: Entrada creando lote
- **WHEN** en una entrada se crea un lote
  nuevo con código válido y `qty > 0`
- **THEN** nace el lote y la cantidad suma
  a ese lote

#### Scenario: Devolución con lotes previos
- **WHEN** un producto con `batch_management`
  y lotes existentes apunta una devolución
- **THEN** el formulario exige lote y no
  guarda sin él

### Requirement: Salida y traspaso con lote opcional
Si el producto tiene `batch_management`,
salida y traspaso SHALL permitir elegir un
lote existente. SHALL NOT ofrecer crear lote.
Si no se elige lote, la salida y el traspaso
SHALL repartirse por FIFO como en el corte
anterior. FEFO SHALL NOT aplicarse en este
corte.

#### Scenario: Salida eligiendo lote
- **WHEN** se apunta una salida eligiendo un
  lote con saldo suficiente
- **THEN** el kardex resta solo de ese lote

#### Scenario: Salida sin lote sigue FIFO
- **WHEN** se apunta una salida sin elegir
  lote
- **THEN** el kardex reparte por FIFO

#### Scenario: Traspaso sin crear lote
- **WHEN** se apunta un traspaso
- **THEN** no se ofrece crear lote; si no se
  elige, aplica FIFO en origen

#### Scenario: Salida no crea lote
- **WHEN** se apunta una salida
- **THEN** el formulario no ofrece crear lote

---

## MODIFIED Requirements

### Requirement: Maestro de lote y nacimiento con cantidad
Los lotes nombrados MAY nacer vacíos desde el
CRUD o desde una entrada/devolución. El lote
SHALL NOT guardar un saldo propio distinto
del kardex. El lote `1` de un producto sin
`batch_management` SHALL seguir naciendo con
la primera cantidad. Lote y líneas SHALL ser
de la company de sesión (R-TEN-05). Un
producto sin movimientos MAY tener lotes
nombrados vacíos si `batch_management` está
encendido.

#### Scenario: Catálogo con flag y lote vacío
- **WHEN** un producto con `batch_management`
  no tiene movimientos y se crea un lote
- **THEN** existe el lote con saldo 0

#### Scenario: Primera cantidad del lote 1
- **WHEN** se apunta la primera cantidad de
  un producto con `batch_management` falso
- **THEN** nace el lote `1` y la línea queda
  ligada a ese lote

### Requirement: Lote de arranque oculto con código 1
Si `batch_management` es falso, el sistema
SHALL seguir usando el lote `1` oculto en el
puesto. El código `1` SHALL seguir reservado.
Con `batch_management` encendido, el lote `1`
MAY mostrarse en el CRUD y en el selector.

#### Scenario: Flag apagado oculta el 1
- **WHEN** se apunta un movimiento de un
  producto con `batch_management` falso
- **THEN** el puesto no muestra el código `1`

#### Scenario: Flag encendido puede mostrar el 1
- **WHEN** un producto con `batch_management`
  tiene lote `1`
- **THEN** el CRUD y el selector pueden
  mostrarlo

### Requirement: Asignación oculta en el puesto
Si `batch_management` es falso, el puesto
SHALL NOT pedir lote y SHALL seguir la
asignación oculta del corte anterior. Si
`batch_management` es verdadero, entradas y
devoluciones SHALL exigir lote; salidas y
traspasos SHALL aceptar lote elegido o FIFO.

#### Scenario: Flag apagado sin selector
- **WHEN** se apunta una entrada de un
  producto con `batch_management` falso
- **THEN** el formulario no pide lote y la
  cantidad suma al lote `1`

#### Scenario: Flag encendido pide lote en entrada
- **WHEN** se abre el formulario de entrada
  de un producto con `batch_management`
- **THEN** el puesto pide elegir o crear lote

### Requirement: FIFO en salida y traspaso sin lote elegido
Si el movimiento no informa lote, salida y
traspaso SHALL seguir FIFO (almacén, y celda
si hay mapa). Un lote elegido SHALL acotar
la salida o el traspaso a ese lote. FEFO
SHALL NOT aplicarse. Crear lote SHALL NOT
formar parte de salida ni traspaso.

#### Scenario: Traspaso con lote elegido
- **WHEN** se traspasa eligiendo un lote
- **THEN** origen resta de ese lote y destino
  suma el mismo lote

### Requirement: Sin UI de lotes en este corte
Este corte SÍ expone Functionality, menú,
CRUD de Lotes y selector en el puesto.
Patrones de lote SHALL seguir fuera. URIs
SHALL seguir bajo `/admin` (R-URL-01).

#### Scenario: Hay pantallas de lote
- **WHEN** un actor autorizado recorre Stocks
- **THEN** hay Index y alta de Lotes

#### Scenario: Sin patrones de lote
- **WHEN** se revisan rutas de este corte
- **THEN** no hay CRUD de patrones de lote

### Requirement: Almacenes del artículo
El formulario del puesto SHALL pedir lote
cuando el producto tiene `batch_management`,
según las reglas de entrada/devolución y
salida/traspaso de este corte. Si el flag
está apagado, SHALL NOT pedir lote.

#### Scenario: Formulario con flag de lotes
- **WHEN** un actor elige almacén de un
  producto con `batch_management`
- **THEN** el formulario incluye el selector
  de lote

### Requirement: Alta manual desde Inventario
El formulario del puesto SHALL pedir lote
cuando `batch_management` está encendido.
SHALL seguir pidiendo tipo, cantidad y celda
si hay mapa. URIs bajo
`/admin/stocks/inventory` (R-URL-01).

#### Scenario: Entrada con gestión de lotes
- **WHEN** un actor con `inventory.create`
  apunta una entrada de un producto con
  `batch_management`
- **THEN** debe informar o crear el lote

### Requirement: Columnas del histórico
El histórico de producto sigue sin rediseño
de columnas en este corte. El Ver de un lote
abre el histórico de ese lote. Este brief no
añade columna de lote al histórico de
producto.

#### Scenario: Ver lote no rediseña el histórico de producto
- **WHEN** un actor abre el histórico de
  producto desde Inventario
- **THEN** sigue sin columna de lote
