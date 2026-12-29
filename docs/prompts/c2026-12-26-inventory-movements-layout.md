<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-26-inventory-movements-layout
Rule: 10-architecture
Summary: Corregir el CTA de almacenes del puesto
    (aspecto Tabulator, Acciones a la derecha,
    icono Warehouse) y añadir el título del
    formulario como v1 «Movimiento en {almacén}».
Goals:
- El botón de acción de cada almacén mantiene el
  aspecto de los botones de la columna Acciones
  de las tablas Tabulator (Luis).
- Las acciones se alinean a la derecha (Luis).
- El icono de dos flechas contrapuestas
  (`ArrowLeftRight`) no representa la acción;
  se sustituye (Luis).
- Icono del CTA: almacén / Warehouse (Luis,
  elegido al redactar este brief).
- Incluir texto explicativo de lo que hace el
  módulo del formulario del movimiento, como v1
  (Luis; foto 2: «Movimiento en» + nombre del
  almacén).
NonGoals:
- No debatido en esta corrección: layout de
  dos columnas, buscador, scroll, aviso
  «Selecciona un almacén», clic en fila,
  URIs, POST, search, stores ni reglas de
  stock. 10 no amplía alcance.
- Implementar en explore / en 20 antes de
  actualizar el contrato.
Skills:
- openspec-propose
- inertia-react-development
- form-layout-polish
- v1-reference
Notes:
- Origen: revisión UI de Luis tras apply de
  este mismo change (20/20 contra D1–D5).
  20 pausó: el pedido choca con D3
  (`ArrowLeftRight`) y D4 (el form no declara
  el título v1). Luis eligió devolver a 10.
- Change ya propuesto; artefactos en
  `openspec/changes/c2026-12-26-inventory-movements-layout/`.
  10 actualiza proposal / design / spec delta
  / tasks. No crear un change nuevo.
- Estado actual: `Movements.tsx` usa botón
  ghost centrado e icono `ArrowLeftRight`.
  El form no muestra «Movimiento en …».
- Foto 1 (Luis): tabla con Acciones centradas,
  icono de dos flechas, ceros en ámbar, form
  debajo sin título de módulo.
- Foto 2 (v1): CTA con tooltip «Seleccionar
  almacén»; form con encabezado
  «Movimiento en ALMACÉN BARCELONA».
- Tooltip «Seleccionar almacén»: no
  re-debatido; el contrato vigente lo mantiene.
- Cabecera «Acciones» centrada vs a la
  derecha: Luis dijo que las acciones se
  alinean a la derecha; no precisó la
  cabecera. 10 no inventa: A/B o pregunta
  si hace falta cerrarlo frente a
  `frontend.md` / ServerTable.
- Copy i18n exacto es/en/ca del título: Luis
  pidió el texto como v1; no dictó las
  traducciones. 10 cierra claves; no inventar
  literales de UI.
- Tasks 4.3 / 4.7 / 4.8 del apply previo
  cumplían el contrato anterior. Tras
  actualizar artefactos, 10 deja tasks
  nuevas o reabre las afectadas para que
  20 reaplique.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con
  este fichero. Explore/20 no invocan a 10.

## ADDED Requirements

### Requirement: Aspecto y alineación del CTA de almacén
El CTA de cada almacén SHALL usar el aspecto de
los botones de acción de la columna Acciones de
las tablas Tabulator. Las acciones SHALL
alinearse a la derecha. El icono SHALL ser
Warehouse (almacén), no dos flechas
contrapuestas.

#### Scenario: CTA con aspecto Tabulator
- **WHEN** un actor autorizado ve la tabla de
  almacenes del artículo
- **THEN** el botón de acción tiene el aspecto
  de los botones de Acciones Tabulator, queda
  a la derecha y muestra el icono Warehouse

### Requirement: Título del formulario de movimiento
Con almacén elegido, el formulario SHALL mostrar
un texto explicativo como v1: movimiento en el
almacén seleccionado.

#### Scenario: Título al elegir almacén
- **WHEN** un actor autorizado elige un almacén
- **THEN** el formulario muestra el texto de
  movimiento en ese almacén, como v1

## MODIFIED Requirements

### Requirement: CTA de almacén con icono y tooltip
El bloque de almacenes SHALL ofrecer en cada fila
un CTA con icono Warehouse y tooltip para elegir
ese almacén. El icono SHALL representar la
acción de seleccionar almacén.

#### Scenario: CTA abre el formulario
- **WHEN** un actor autorizado pulsa el CTA de un
  almacén
- **THEN** aparece el formulario de ese almacén
