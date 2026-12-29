# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha Inventory, glosario,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Datos (playbook §3)

- [x] 2.1 Sin migración ni factory nueva. Verificar
      que este change no añade migrate

## 3. Backend (playbook §4)

- [x] 3.1 Sin rutas ni Actions nuevas. El puesto
      sigue GET `/admin/stocks/inventory/movements`
      con `inventory.create` y `module:stocks`.
      Verificar Feature existentes de 403, guest y
      V-21 siguen en verde
- [x] 3.2 Almacenes siguen ordenados por nombre y
      acotados a la company. Feature R-TEN-05 de
      últimos 5 y stores sin regresión

## 4. Frontend e i18n (playbook §5)

- [x] 4.1 Rejilla `lg+` dos columnas; debajo de
      `lg` apilar búsqueda, últimos 5, almacenes,
      aviso/form. Verificar en viewport escritorio
      y móvil
- [x] 4.2 Resultados del buscador en capa anclada
      al campo; no empujan últimos 5. Verificar al
      buscar un artículo
- [x] 4.3 Tabla almacén, cantidad, Acciones. CTA
      con aspecto `tabulator-actions-btn`, icono
      `Warehouse`, tooltip «Seleccionar almacén».
      Botones a la derecha; cabecera Acciones
      centrada. Clic en fila también elige.
      Verificar aspecto, icono, alineación y ambos
      caminos abren el form
- [x] 4.4 Con artículo y sin almacén: «Selecciona
      un almacén» y sin formulario. Verificar aviso
- [x] 4.5 Contenedor de almacenes con `max-h` y
      `overflow-y-auto`: 3 almacenes sin barra;
      muchas filas con scroll interno y form
      debajo. Verificar ambos casos
- [x] 4.6 Saldo ≤ 0 con fondo ámbar en la celda
      de cantidad. Verificar 0 y negativo
- [x] 4.7 i18n es/en/ca de tooltip, aviso,
      Acciones y título «Movimiento en». Verificar
      lang files
- [x] 4.8 form-layout-polish en el formulario del
      puesto, incluido el título del módulo.
      Verificar alineación de campos y título
- [x] 4.9 Con almacén elegido, el form muestra
      «Movimiento en» + nombre del almacén, como
      v1. Verificar al elegir Principal

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-07: puesto con `inventory.create` —
      cubierto en 3.1
- [x] 5.2 V-21: Feature plantilla §13 del puesto —
      cubierto en 3.1
- [x] 5.3 R-TEN-05 — cubierto en 3.2
- [x] 5.4 V-01 no: este corte no mueve kardex
- [x] 5.5 V-08 no: sin ítem de menú nuevo
- [x] 5.6 E2E N/A (`e2e.md` §4)

## 6. Cierre calidad

- [x] 6.1 Pint dirty si hay PHP + PHPStan + tests
      del puesto e Inventario en verde; sin wipe
      de la BD local
- [x] 6.2 NonGoals: sin ServerTable de almacenes,
      sin paginación, sin precios/IVA, sin cambiar
      POST ni reglas de stock; sin reabrir layout

## Workflow follow-up

- Revisión humana de Luis antes de reaplicar (D3–D5
  de la corrección).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.

## Devolución 20 → 10 (revisión UI de Luis, 2026-12-26)

Cerrada: 10 actualizó proposal / design / spec /
tasks (look Tabulator, botones a la derecha,
cabecera Acciones centrada, icono Warehouse,
título v1). 20 reaplica 4.3 / 4.7 / 4.8 / 4.9.
