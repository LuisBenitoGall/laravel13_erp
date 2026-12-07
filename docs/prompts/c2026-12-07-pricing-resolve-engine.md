<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-07-pricing-resolve-engine
Rule: 10-architecture
Summary: Fase 4 del motor de precios de venta — servicio de dominio que resuelve
  el precio de partida (calculado) a partir de PVP + ficha F1/F2 + pactado F3.
  Solo servicio + tests de matriz; sin UI y sin pedidos.
Goals:
- Introducir un **servicio/helper de resolución** (nombre final lo decide 10) que,
  dados producto + CustomerProvider + Worksite opcional, devuelva el **precio
  de partida ya calculado** (opción B), no solo parámetros.
- Orden de resolución acordado:
  1. Si hay **pactado** aplicable (`LookupCustomerProductPrice`) → el importe
     pactado es el precio resuelto (pisa ficha).
  2. Si no → usar ficha efectiva (`ResolveEffectiveCustomerPricing`):
     - `none` → partida = PVP vigente.
     - `discount` → aplicar la lista de % **en cascada** sobre el PVP y
       devolver el neto calculado.
     - `margin` → **calcular** el importe con el % de margen sobre el PVP
       (no limitarse a informar el %).
- Salida del servicio (mínimo debatido):
  - precio resuelto (o `null` si el producto no tiene PVP vigente);
  - moneda vigente del producto;
  - origen (pactado / ficha / PVP — detalle de enum/labels lo decide 10);
  - desglose interno (base, lista %, margen, etc.) **solo para el proveedor**;
    el cliente final ve el precio resuelto, **nunca** el desglose.
- Sin PVP vigente: precio `null` + **aviso** de producto sin precio
  (mecanismo concreto — excepción, flag, mensaje i18n — lo decide 10).
- **Solo servicio + tests** (matriz acumulativa F1+F2+F3+F4). Sin pantallas.
- Admin + `/admin` si hubiera HTTP (no previsto); no reabrir dominio Catalog
  vs Admin salvo lectura de `Product`/`ProductPrice`.
- Actualizar docs roadmap: Fase 4 hecha (motor); Fase 5 pendiente.
NonGoals:
- Pedidos, líneas, descuentos de **documento**, snapshot (Fase 5).
- UI CRUD de pactados, pantallas de cliente/producto, UI de depuración del
  motor.
- Mostrar desglose al cliente final (prohibido; solo proveedor).
- Cambiar Capa 0 `ProductPrice` (más allá de leer PVP/moneda vigente).
- Reabrir F1–F3 (persistencia ficha/obra/pactado) salvo orquestar los
  helpers ya existentes.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- testing-best-practices
Notes:
- Origen: `/opsx-explore` post F1–F3 archivadas; siguiente hito del roadmap.
- Piezas ya en código a orquestar: `ProductPrice` vigente,
  `ResolveEffectiveCustomerPricing`, `LookupCustomerProductPrice`.
- Invariantes de roadmap a respetar: ficha≠documento; pactado pisa ficha;
  descuentos de pedido (documento) = F5, no F4; sin margen nuevo en pedido.
- Fórmula aritmética exacta de cascada/margen y redondeo (decimales R-* /
  ProductPrice): **no cerrada en explore** → 10 decide alineado a standards
  (sin cambiar la semántica “calcular neto / calcular con margen”).
- Nombre del servicio, forma del DTO/aviso “sin precio”, dominio exacto del
  fichero: decide 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Resolver precio de partida calculado
El sistema SHALL exponer un servicio de dominio que, dados Product,
CustomerProvider y Worksite opcional, calcule y devuelva el precio de
partida resuelto según pactado → ficha → PVP.

#### Scenario: Pactado gana
- **WHEN** existe un pactado aplicable para ese producto/cliente/obra
- **THEN** el precio resuelto es el importe pactado (sin aplicar ficha)

#### Scenario: Ficha discount calcula cascada
- **WHEN** no hay pactado y la ficha efectiva es `discount` con lista de %
  y el producto tiene PVP vigente
- **THEN** el servicio aplica los % en cascada sobre el PVP y devuelve el
  neto calculado

#### Scenario: Ficha margin calcula importe
- **WHEN** no hay pactado y la ficha efectiva es `margin` con % y hay PVP
- **THEN** el servicio calcula y devuelve el importe con margen (no solo
  el %)

#### Scenario: Ficha none usa PVP
- **WHEN** no hay pactado y la ficha efectiva es `none` y hay PVP
- **THEN** el precio resuelto es el PVP vigente

#### Scenario: Producto sin PVP
- **WHEN** el producto no tiene precio vigente
- **THEN** el precio resuelto es `null` y hay aviso de producto sin precio

### Requirement: Desglose solo para el proveedor
El resultado del servicio MAY incluir desglose (base, %, margen, origen)
para uso del proveedor. SHALL NOT exponerse como precio al cliente final;
el cliente ve solo el precio resuelto.

#### Scenario: Contrato de visibilidad
- **WHEN** se documenta o consume la salida del motor en este change
- **THEN** queda explícito que el desglose es interno/proveedor y el
  precio resuelto es lo visible al cliente

### Requirement: Solo servicio sin UI
Este change SHALL implementar el motor como servicio + tests de matriz.
SHALL NOT añadir pantallas Inertia ni enganche a pedidos.

#### Scenario: Alcance sin UI ni pedido
- **WHEN** se revisa el alcance del change
- **THEN** no hay UI del motor ni mutación de documentos de pedido

### Requirement: Tests acumulativos F1–F4
Al cerrar la fase, la suite relevante SHALL cubrir matriz de resolución
compatible con F1+F2+F3+F4.

#### Scenario: Suite filtrada verde
- **WHEN** se ejecutan los tests acordados del change
- **THEN** pasan en verde

## MODIFIED Requirements

### Requirement: Roadmap e invariantes de precios documentados
La documentación actualiza el roadmap: Fase 4 (motor de partida) hecha;
Fase 5 (pedido/snapshot) pendiente; se mantiene pactado pisa ficha y
desglose no visible al cliente.

#### Scenario: Docs tras Fase 4
- **WHEN** se consultan las docs de precios/tarifas tras el change
- **THEN** Fase 4 aparece como motor hecho y Fase 5 queda pendiente
