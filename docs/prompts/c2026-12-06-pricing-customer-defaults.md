<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-06-pricing-customer-defaults
Rule: 10-architecture
Summary: Fase 1 del motor de precios de venta — modalidad y valores
  por defecto en la ficha de cliente (radio none/descuento/margen,
  lista de descuentos o margen único), sin centros de coste ni pedidos.
Goals:
- Persistir en el **cliente** una modalidad por radio-button:
  **ninguno** (default) | **descuento** | **margen**.
- Modo **ninguno** → el precio de partida será el PVP
  (`base_sale_price` del cimiento ProductPrice); sin % de ficha.
- Modo **descuento** → lista ordenada de **uno o varios** % de
  descuento por defecto en ficha (Luis: forma de persistencia tipo
  JSON u equivalente que fije 10); en resolución futura esos % de
  ficha del mismo actor van en cascada entre sí.
- Modo **margen** → **un solo** % de margen sobre el coste de
  referencia del producto; no hay lista.
- Un cliente no combina descuento y margen a la vez (radio exclusivo).
- UI en la ficha del cliente (radio + campos según modo); i18n;
  specs; Pest de persistencia/validación/cambio de modalidad.
- Dejar escrito en specs/docs el **mapa de fases** acordado y los
  invariantes de resolución ya cerrados en explore (para Fases 2+),
  sin implementarlos aún.
- Anclaje de “cliente”: hoy v2 no tiene aún CustomerProvider/obra;
  **10 decide** entidad/superficie (p. ej. commercial data de
  Company-como-cliente) o change prerequisito mínimo explícito.
NonGoals:
- Centros de coste / obra (Fase 2).
- Precio pactado producto×cliente×CC (Fase 3).
- Motor de resolución usable en pedidos ni snapshot en documentos
  (Fases 4–5).
- Descuentos específicos de un pedido concreto.
- Cambiar ProductPrice Capa 0 (coste ref. / PVP / histórico / moneda).
- Tarifas tipológicas A/B/C como catálogo aparte (si 10 las modela,
  fuera de esta fase salvo que las use como soporte del radio).
- Portal / tienda B2C.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore` post Capa 0 precios; debate modalidades
  margen vs descuento; Luis cierra circuito y pide **fases** + brief
  de la **primera**.
- **Roadmap de fases (acuerdo explore — no implementar todas aquí):**
  - **Fase 1 (este change):** defaults modalidad+valores en cliente.
  - **Fase 2:** defaults en centro de coste/obra (mismo modo que
    cliente; valores propios; CC **sustituye** lista/% del cliente;
    cambio de radio en cliente → **reset seguro** de valores de CC;
    pedidos previos intactos). Al cerrar Fase 2: tests que ejerciten
    **F1+F2** juntos (compatibilidad).
  - **Fase 3:** precio pactado (producto × cliente × CC; uno o varios
    CC, no “todos” por omisión); máxima jerarquía sobre ficha;
    permite descuentos de pedido encima. Tests acumulativos F1+F2+F3.
  - **Fase 4:** motor de resolución de precio de partida (domain
    service / tests de matriz; sin UI de pedido obligatoria).
    Tests acumulativos con F1–F3.
  - **Fase 5:** enganche a pedido/líneas — descuentos de documento en
    cascada; **congelar valores** en el documento (solo edición
    manual posterior; sin recálculo automático si cambia ficha/PVP).
    Tests acumulativos F1–F5.
- **Invariantes ya cerrados (documentar; aplicar en fases que toquen):**
  - Ficha ≠ documento.
  - Descuentos de pedido siempre en cascada; no hay márgenes nuevos
    en pedido (el margen solo viene de ficha cliente/CC).
  - Cliente↔CC: se pisan (sustitución de la lista o del margen), no
    se concatenan entre ficha cliente y ficha CC.
  - Pactado pisa cualquier condición de ficha; no pisa edición manual
    del usuario en el pedido; sí admite descuentos de pedido.
  - Snapshot: se guarda el valor en pedido/línea, no una referencia
    viva a precios/ficha.
- Decisión Luis persistencia descuentos ficha: varios %; él sugiere
  JSON; 10 elige JSON vs tabla sin cambiar la semántica de lista
  ordenada.
- Tests acumulativos: **obligatorios desde el cierre de Fase 2 en
  adelante** (cada fase nueva + todas las anteriores).
- Misión explore: **solo brief Fase 1** → `/opsx-propose` en sesión
  nueva. No implementar.


## ADDED Requirements

### Requirement: Modalidad de precio por defecto en cliente
El sistema SHALL permitir en la ficha de cliente una modalidad de
precio por defecto con exactamente uno de: ninguno, descuento o
margen (selector tipo radio). El valor por defecto del sistema SHALL
ser ninguno. SHALL NOT permitir descuento y margen activos a la vez
en el mismo cliente.

#### Scenario: Default ninguno
- **WHEN** se crea o se consulta un cliente sin modalidad configurada
- **THEN** la modalidad efectiva es ninguno (partida futura = PVP)

#### Scenario: Elegir descuento
- **WHEN** un actor autorizado selecciona modalidad descuento y guarda
- **THEN** el cliente queda en modo descuento y puede persistir su
  lista de % 

#### Scenario: Elegir margen
- **WHEN** un actor autorizado selecciona modalidad margen y guarda
- **THEN** el cliente queda en modo margen y puede persistir un único %

#### Scenario: Cambio de modalidad
- **WHEN** se cambia el radio de modalidad y se guarda
- **THEN** la nueva modalidad queda persistida (el reset de centros
  de coste queda para Fase 2)

### Requirement: Lista de descuentos por defecto en cliente
En modalidad descuento, el cliente SHALL poder guardar una lista
ordenada de uno o más porcentajes de descuento por defecto. La forma
de almacenamiento (JSON u otra) la fija 10 sin perder orden ni
cardinalidad.

#### Scenario: Varios descuentos
- **WHEN** se guardan p. ej. 10, 5 y 2 % en ese orden
- **THEN** la lista queda persistida ordenada con esos valores

#### Scenario: Lista vacía en modo descuento
- **WHEN** el modo es descuento y la lista está vacía
- **THEN** 10 define validación (rechazar vs permitir vacío = PVP
  efectivo); documentar en design

### Requirement: Margen único por defecto en cliente
En modalidad margen, el cliente SHALL guardar exactamente un
porcentaje de margen de beneficio por defecto (no una lista).

#### Scenario: Guardar margen
- **WHEN** se guarda un margen 25 %
- **THEN** queda persistido ese único valor

### Requirement: Mapa de fases e invariantes documentados
El change SHALL dejar en specs y/o docs de módulo el roadmap Fase 1–5
y los invariantes de resolución/snapshot acordados en explore, marcando
explícitamente qué queda pendiente (CC, pactado, motor, pedido).

#### Scenario: Docs
- **WHEN** se consulte la documentación de precios/tarifas tras el
  change
- **THEN** describe Fase 1 hecha y Fases 2–5 + invariantes como
  pendientes/contrato


## MODIFIED Requirements

_(ninguno previsto en specs globales de ProductPrice; 10 añade
MODIFIED solo si reutiliza un requirement existente de
catalogue-product-prices o Admin terceros)_
