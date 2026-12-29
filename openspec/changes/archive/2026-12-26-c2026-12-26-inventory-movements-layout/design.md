# Design

## Context

Ver proposal.md — Why. Brief de layout y
corrección UI de Luis (2026-12-26). El apply
previo dejó layout D1–D5; Luis devolvió el CTA
y el título del formulario.

Huecos cerrados: icono `Warehouse`; cabecera
«Acciones» centrada y botones a la derecha
(Luis; `frontend.md` / ServerTable); tooltip
«Seleccionar almacén» se mantiene.

E2E §4: **N/A**.

## Goals / Non-Goals

**Goals:**

- Layout v1 en escritorio; filas en móvil.
- CTA con aspecto Tabulator, icono Warehouse.
- Título del form «Movimiento en {almacén}».

**Non-Goals:**

- Reabrir layout, buscador, scroll o aviso.
- Cambiar URIs, POST, search o reglas de stock.
- Convertir la tabla de almacenes en ServerTable.

## Decisions

### D1 — Rejilla

- Escritorio (`lg+`): dos columnas, ~1/3 + ~2/3.
- Izquierda: buscador y últimos 5.
- Derecha: artículo, tabla, aviso o formulario.
- Por debajo de `lg`: búsqueda → últimos 5 →
  almacenes → aviso/form.
- Alternativa `md`: descartada.
- Alternativa almacenes | form: descartada.

### D2 — Buscador

- Resultados en capa anclada al campo.
- Alternativa lista debajo: descartada.

### D3 — Tabla de almacenes

- Tabla HTML, no ServerTable. Todos los Active,
  orden nombre. Sin paginación.
- Columnas: almacén, cantidad, Acciones.
- CTA: clases `tabulator-actions-btn` (fondo
  marca `#10A37F`, tamaño `--st-action-size`),
  icono `Warehouse`, `title` y `aria-label`
  «Seleccionar almacén».
- Botones alineados a la derecha
  (`tabulator-actions-wrap` / `justify-end`).
- Cabecera «Acciones» centrada (Luis;
  `frontend.md`).
- Clic en la fila también elige.
- Fila elegida resaltada.
- Cantidad ≤ 0: fondo ámbar suave.
- Contenedor `overflow-y-auto` y `max-h`.
- Alternativa `ArrowLeftRight`: descartada
  (Luis: no representa la acción).
- Alternativa botón ghost: descartada (Luis:
  aspecto Tabulator).
- Alternativa cabecera a la derecha: descartada
  (Luis: cabecera centrada).

### D4 — Aviso y formulario

- Sin artículo: aviso de elegir artículo.
- Con artículo y sin almacén: «Selecciona un
  almacén»; sin formulario.
- Con almacén: `InventoryMovementForm` debajo
  de la tabla, con título «Movimiento en» +
  nombre del almacén, como v1.
- form-layout-polish en el form.
- Tras Guardar se mantiene el contexto vigente.

### D5 — i18n y permisos

- Claves existentes: tooltip, aviso, Acciones.
- Clave nueva `inventario_movimiento_en`:
  es «Movimiento en»; en «Movement in»;
  ca «Moviment a». El nombre del almacén va
  a continuación, como v1.
- Puesto sigue `inventory.create`. Sin rutas
  nuevas. R-TEN-05 intacto.

## Excepciones a standards

- **frontend.md §5:** el puesto no es Index ni
  Create/Edit. Quinto patrón ya aceptado.
- La tabla de almacenes no es `<ServerTable>`,
  pero el CTA reutiliza el aspecto de Acciones
  Tabulator.

## Risks / Trade-offs

- [Tope de altura] → `max-h` relativo al
  viewport; con 3 almacenes no debe aparecer
  scroll.
- [Capa del buscador] → z-index; Escape cierra.
- [Clic fila + CTA] → mismo handler.
- [Clases Tabulator fuera de Tabulator] →
  reutilizar `tabulator-actions-btn` sin montar
  ServerTable.

## Migration Plan

- Sin migración. Rollback = CTA ghost + sin
  título de form.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. Icono, aspecto, alineación, cabecera
y título v1 quedan cerrados. Luis revisa D3–D5
de esta corrección antes de reaplicar.
