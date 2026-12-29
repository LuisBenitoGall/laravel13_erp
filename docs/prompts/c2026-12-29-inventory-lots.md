<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-29-inventory-lots
Rule: 10-architecture
Summary: Primer corte de lotes: maestro persistible y
    kardex con lote. Todo producto con stock lleva lote;
    si `batch_management` es falso, el lote de arranque
    es el código reservado `1`, oculto. El puesto asigna
    lote por detrás. Sin pantallas de lotes, patrones,
    caducidad ni renombrado.
Goals:
- Maestro de lote ligado a producto y company. El lote
  nace con la primera cantidad; un producto de catálogo
  sin movimientos no tiene lotes.
- Producto con `stock_management` y `batch_management`
  falso: un único lote de arranque con código `1`,
  oculto al usuario. El código `1` queda reservado y
  prohibido como código de lote usable a mano.
- Toda línea de kardex lleva lote. `result` es el saldo
  de ese producto + almacén + lote. El saldo de
  almacén (Index / `StockTotal`) es la suma de los
  `result` vigentes de los lotes de ese producto en
  ese almacén, incluidos ceros y negativos.
- El puesto actual sigue sin pedir lote: asigna por
  detrás. Entrada y devolución `y` al último lote
  creado del producto. Salida y traspaso por FIFO
  (varias líneas agrupadas). El traspaso hereda en
  destino los mismos códigos y cantidades.
- FIFO por antigüedad de ese lote en ese almacén; si
  hay mapa, acotado a la celda elegida. Si no alcanza
  el stock, el descubierto queda negativo en el
  último lote tocado.
- Apagar `batch_management` con varios lotes: las
  entradas, traspasos y salidas no piden lote; el
  sistema regulariza por FIFO. Al reencender, se
  muestra la foto de saldos y se informa de que en
  ese periodo el sistema actuó con su propio criterio.
- Las líneas actuales de kardex son pruebas: se pueden
  eliminar. No hay migración de negocio de esas
  líneas al lote `1`.
NonGoals:
- CRUD de patrones de lote y código manual de lote
  (change posterior; RECORDATORIO a Luis).
- Renombrar el lote de arranque `1` a un código
  propio (change posterior; RECORDATORIO a Luis).
- Flag `expiry_management`, FEFO, fecha de caducidad
  en el lote, aviso y bloqueo de lotes caducados.
- CTA Configuración en el Index de Inventario y
  modal de ajustes (bloqueo de caducados por
  company). Debatido; no este corte.
- Selector de lote en el puesto, opción «asignar
  automáticamente», CRUD visible de lotes.
- Nº de serie. Órdenes de trabajo / producción.
- Functionality Batch.
- Reabrir layout del puesto, almacenes o mapa.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore` 2026-12-29. Debate de lotes
  antes de estrategia. Luis: primero maestro + kardex.
- v1: tabla `batches` (producto, OT, nombre,
  caducidad, `initial_qty`); kardex v1 con `batch_id`
  a menudo NULL; `result` v1 es producto+almacén.
  v2 no copia `initial_qty` como saldo vivo.
- Glosario v2: `Lot`. v1 y Luis: `batch_id`. 10 fija
  naming; el grano debatido es producto+almacén+lote.
- `result` deja de ser «última línea producto+almacén
  = saldo del almacén». Index, histórico, puesto y
  `StockTotal` leen hoy esa frase: el contrato debe
  actualizar lecturas. Histórico: Luis no pidió
  rediseño de columnas en este corte; 10 no inventa
  UI de lote en el histórico.
- Código `1`: único por producto (dos productos
  pueden tener cada uno su lote `1`). Tras un
  renombrado futuro, `1` sigue reservado: no se
  puede crear otro lote `1` en ese producto.
- RECORDATORIO (Luis): change posterior de patrones
  de numeración de lote, similar a artículos
  (`NumberingPattern` / `NumberingService`), más
  alta manual; único al menos por producto.
- RECORDATORIO (Luis): change posterior para
  sustituir el código `1` del lote de arranque por
  uno custom al encender `batch_management`. Solo
  el lote de arranque; no cualquier lote.
- RECORDATORIO: `expiry_management` no va ahora;
  cuando se generen lotes FEFO, la fecha de
  caducidad será obligatoria. Cadena debatida:
  stock → lotes → caducidad. Caducado: candado
  genérico por company + aviso al elegir lote si
  el candado está apagado. UI debatida: CTA
  Configuración a la derecha de «Nuevo movimiento»,
  `inventory.update`, modal; primer valor
  «bloquear lotes caducados», default apagado.
- RECORDATORIO: con lotes encendidos, elección
  manual o asignar automáticamente (corte de
  puesto, no este).
- Borrar líneas de prueba: lo hará el apply, no
  explore. BD local `laravel13_erp`: no
  `migrate:fresh` ni wipe.
- R-URL-01: cualquier URI autenticada de este
  corte bajo `/admin`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este
  fichero.

## ADDED Requirements

### Requirement: Maestro de lote y nacimiento con cantidad
El sistema SHALL persistir un maestro de lote por
producto y company. Un producto de catálogo sin
movimientos SHALL NOT tener lotes. El lote SHALL
nacer con la primera cantidad que se apunta. El
lote SHALL NOT guardar un saldo propio distinto
del kardex. Producto, lote y líneas SHALL ser de
la company de sesión (R-TEN-05).

#### Scenario: Catálogo sin cantidad
- **WHEN** un producto con `stock_management` no
  tiene ningún movimiento
- **THEN** no existe lote de ese producto

#### Scenario: Primera entrada crea el lote
- **WHEN** se apunta la primera cantidad de un
  producto con `stock_management`
- **THEN** nace el lote y la línea de kardex
  queda ligada a ese lote

### Requirement: Lote de arranque oculto con código 1
Si el producto tiene `stock_management` y
`batch_management` falso, el sistema SHALL usar
un único lote de arranque con código `1`. Ese
lote SHALL permanecer oculto al usuario. El
código `1` SHALL estar reservado: SHALL NOT
poder usarse como código de lote elegido o
creado a mano. Dos productos distintos MAY
tener cada uno su lote `1`.

#### Scenario: Primera cantidad sin gestión visible
- **WHEN** se apunta la primera cantidad de un
  producto con `batch_management` falso
- **THEN** nace el lote `1` y el usuario no ve
  el código de lote

#### Scenario: Código 1 reservado
- **WHEN** se intenta crear o informar un lote
  con código `1` fuera del arranque del sistema
- **THEN** la operación se rechaza

### Requirement: Kardex con lote y result por lote
Cada línea de kardex SHALL informar el lote.
`result` SHALL ser el saldo resultante de ese
producto, en ese almacén, de ese lote. El saldo
de un lote en la company SHALL ser la suma de
sus saldos por almacén. El sistema SHALL
permitir saldo negativo de lote. qty y saldo
SHALL usar decimal de cantidad.

#### Scenario: Saldo de lote tras salida
- **WHEN** el lote `1` tiene saldo 10 en un
  almacén y se apunta una resta de 12 de ese
  lote
- **THEN** la línea guarda `result` −2 de ese
  lote en ese almacén

#### Scenario: Mismo lote en dos almacenes
- **WHEN** el lote `1` tiene saldo 9 en el
  almacén A y 3 en el almacén B
- **THEN** el saldo del lote en la company es 12

### Requirement: Asignación oculta en el puesto
En este corte el puesto de movimientos SHALL
NOT pedir lote. El sistema SHALL asignar lote
por detrás. Una entrada o una devolución `y`
SHALL ir al último lote creado de ese producto.
Si el producto aún no tiene lote, la entrada
SHALL crear el lote de arranque.

#### Scenario: Entrada sin gestión visible
- **WHEN** un actor apunta una entrada de un
  producto con `batch_management` falso que ya
  tiene lote `1`
- **THEN** la cantidad suma al lote `1` y el
  formulario no pide lote

#### Scenario: Entrada al último lote creado
- **WHEN** un producto tiene varios lotes,
  `batch_management` está apagado y se apunta
  una entrada
- **THEN** la cantidad suma al último lote
  creado de ese producto

### Requirement: FIFO en salida y traspaso sin lote elegido
Si el movimiento no informa lote, una salida
SHALL repartirse por FIFO: primero el lote cuya
mercancía lleva más tiempo en ese almacén. Si
el almacén tiene mapa, el FIFO SHALL acotarse
a la celda elegida. Un gesto de usuario SHALL
poder generar varias líneas de kardex, una por
lote tocado, agrupadas como la misma operación.
Si el stock no alcanza, el descubierto SHALL
quedar negativo en el último lote tocado. Un
traspaso SHALL aplicar FIFO en origen y SHALL
sumar en destino los mismos lotes y cantidades.

#### Scenario: Salida que parte dos lotes
- **WHEN** el almacén tiene lote antiguo 6 y
  lote siguiente 8, y se apunta una salida de
  10 sin elegir lote
- **THEN** el kardex resta 6 del lote antiguo y
  4 del siguiente

#### Scenario: Traspaso hereda códigos
- **WHEN** se traspasa 10 con FIFO que toma 6
  de un lote y 4 de otro
- **THEN** el destino recibe 6 y 4 de esos
  mismos lotes

#### Scenario: Descubierto negativo
- **WHEN** los lotes del ámbito suman 10 y se
  apunta una salida de 15
- **THEN** los lotes se vacían y el último
  lote tocado queda en −5

### Requirement: Apagar y reencender batch_management
El sistema SHALL permitir apagar
`batch_management` aunque el producto tenga
varios lotes. Con el flag apagado, entradas,
traspasos y salidas SHALL NOT pedir lote y
SHALL regularizarse según este corte (último
creado / FIFO). Al reencender, el sistema
SHALL poder mostrar los saldos de lote
vigentes. La UI de ese aviso e instantánea
SHALL NOT formar parte de este corte; el
kardex SHALL conservar los saldos por lote
para esa foto.

#### Scenario: Apagar con varios lotes
- **WHEN** un producto con varios lotes guarda
  `batch_management` falso
- **THEN** el flag queda apagado y los lotes
  siguen existiendo con su saldo

#### Scenario: Movimiento con flag apagado
- **WHEN** con `batch_management` apagado se
  apunta una salida
- **THEN** el puesto no pide lote y el kardex
  registra el FIFO por lote

### Requirement: Líneas de kardex de prueba
Las líneas de kardex existentes en el entorno
de trabajo SHALL poder eliminarse: Luis las
declara pruebas. Este corte SHALL NOT exigir
reasignar esas líneas al lote `1`.

#### Scenario: Arranque sin líneas viejas
- **WHEN** se aplica este corte sobre el
  kardex de prueba
- **THEN** pueden borrarse las líneas actuales
  y los lotes nacen con las cantidades nuevas

---

## MODIFIED Requirements

### Requirement: Saldo de almacén guardado
El `result` de la línea deja de ser el saldo
del almacén. Pasa a ser el saldo del lote en
ese almacén. El saldo del almacén es la suma
de los `result` vigentes de los lotes de ese
producto en ese almacén. Siguen vigentes
signos, negativo permitido, qty > 0 y decimal
de cantidad.

#### Scenario: Saldo tras salida
- **WHEN** el almacén tiene saldo 10 y se
  apunta una resta de 12
- **THEN** el saldo del almacén queda en −2
  (suma de lotes) y la línea guarda el
  `result` del lote tocado

#### Scenario: Devolución interna suma
- **WHEN** se apunta una línea de tipo `y`
- **THEN** aumenta el saldo del lote asignado
  y el saldo del almacén

### Requirement: Index de existencias producto y almacén
El Index sigue con grano producto + almacén.
El saldo de almacén SHALL ser la suma de los
`result` vigentes de los lotes de ese producto
en ese almacén, no el `result` de la última
línea de producto+almacén. Siguen listándose
cero y negativo.

#### Scenario: Varios lotes en un almacén
- **WHEN** un producto tiene lote A con
  `result` 7 y lote B con `result` 4 en el
  mismo almacén
- **THEN** el Index muestra cantidad 11 en
  esa fila producto+almacén

### Requirement: Columnas del histórico
El histórico sigue mostrando fecha, almacén,
tipo, cantidad, saldo y celda. El `result` de
la línea pasa a ser saldo de lote en ese
almacén. Este corte SHALL NOT añadir columna
de lote ni rediseñar el histórico.

#### Scenario: Saldo de la línea
- **WHEN** una línea deja ese lote en ese
  almacén en −2
- **THEN** la columna saldo muestra −2

### Requirement: StockTotal al apuntar
`StockTotal` sigue con grano producto +
almacén. Tras cada movimiento, el total SHALL
ser la suma de los saldos vigentes de los
lotes de ese producto en ese almacén.

#### Scenario: Consolidado tras entrada
- **WHEN** se apunta una entrada de un
  producto en un almacén
- **THEN** `StockTotal` de ese producto y
  almacén refleja la suma de sus lotes

### Requirement: Fuera de alcance de este corte
El capability de flags deja de aplazar el
lote de arranque oculto: este change lo
persiste como lote `1`. Siguen fuera CRUD
visible de lotes, Functionality Batch, nº de
serie e Index de flags.

#### Scenario: Sin CRUD de lotes
- **WHEN** se revisan rutas y UI de este corte
- **THEN** no hay pantallas de alta o listado
  de lotes
