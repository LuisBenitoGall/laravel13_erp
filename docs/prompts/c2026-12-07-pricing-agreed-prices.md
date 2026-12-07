<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-07-pricing-agreed-prices
Rule: 10-architecture
Summary: Fase 3 del motor de precios de venta — persistencia del precio pactado
  (importe fijo producto × cliente comercial × obra/CC opcional). Solo datos y
  lookup; sin UI CRUD de cliente/producto ni motor completo ni pedidos.
Goals:
- Introducir la entidad/tabla de **precios pactados** (nombre final lo decide 10):
  una fila = un alcance (producto + customer_provider + worksite opcional + price).
- Modelo de fila (acordado en explore):
  - `customer_provider_id` (FK a `customer_providers`) — **sin** columna
    `provider_id` desnormalizada (el tenant se deriva del CP para evitar
    discrepancias).
  - `product_id` (FK a `products`).
  - `worksite_id` **nullable** (FK a `worksites`): null = nivel cliente / sin CC;
    no-null = esa obra concreta. Clientes sin centros de coste son válidos.
  - `price` = importe pactado.
- Arquitectura **A**: un row por cada centro de coste (o por el alcance sin obra);
  no cabecera+pivote.
- Esta tabla es **solo pactados** (precio fijo). No es aplicación de tarifas/
  modalidades de ficha (`pricing_mode` / `discount_rates` / `margin_rate` en
  CustomerProvider/Worksite).
- Moneda: siempre la **moneda vigente** del producto (PVP / `ProductPrice`
  vigente); sin moneda propia en la fila pactada.
- Dominio Admin; URIs bajo `/admin` (R-URL-01) para cualquier superficie HTTP
  que 10 decida (si la hay). Luis: no reabrir “¿Catalog vs Admin?” ni omitir
  `/admin`.
- Semántica de jerarquía ya acordada en el roadmap: el pactado **pisa** la
  ficha (F1/F2) cuando existe para ese alcance.
- Al cerrar Fase 3: tests acumulativos Fase 1 + Fase 2 + Fase 3
  (compatibilidad / lookup).
- Actualizar docs de roadmap (Catalog/Admin/module-map según toque): Fase 3
  hecha a nivel persistencia/lookup; F4–F5 pendientes.
NonGoals:
- UI CRUD desde ficha cliente o ficha producto (va más tarde; Luis lo dejó
  explícito fuera de este change).
- Motor resolutivo completo de “precio de partida” (Fase 4).
- Pedidos, líneas, descuentos de documento, snapshot (Fase 5).
- Cambios a Capa 0 `ProductPrice` (más allá de leer la moneda/PVP vigente).
- Cambiar la semántica de tarifas F1/F2 (`ResolveEffectiveCustomerPricing`
  ficha) salvo lo mínimo para documentar/conectar lookup de pactado si 10 lo
  considera necesario sin convertir F3 en F4.
- Arquitectura B (cabecera + pivote de obras).
- Columna `provider_id` redundante en la tabla de pactados.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- testing-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore` post F1+F2 archivadas (`pricing-customer-defaults`,
  `pricing-worksite-defaults`); siguiente hito del roadmap de precios.
- Referencia funcional v1 (solo lectura): `customer_products` con
  `product_id` / `customer_id` / `cc_id` nullable / `price` — no clonar stack.
- Aislamiento tenant: sin `provider_id` en la fila; 10 define cómo cumplir
  R-TEN-05 (p. ej. scope vía `customer_providers.provider_id` / `whereHas`).
  Es deliberadamente distinto del patrón desnormalizado de `worksites`.
- Unique / softDeletes / Auditable / nombre de tabla / Functionality: **no
  cerrados en explore** → decide 10 (A/B si hace falta) sin reabrir los
  puntos ya cerrados arriba.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Persistencia de precio pactado producto×cliente×obra
El sistema SHALL persistir precios pactados como filas de alcance único
(producto + vínculo comercial `customer_providers` + obra opcional), con
importe fijo. No almacena modalidad de tarifa ni moneda propia.

#### Scenario: Pactado a nivel cliente (sin obra)
- **WHEN** se guarda un precio pactado con `worksite_id` null para un
  `customer_provider_id` y un `product_id`
- **THEN** esa fila representa el pacto a nivel cliente (válido también cuando
  el cliente no tiene centros de coste)

#### Scenario: Pactado por centro de coste
- **WHEN** se guarda un precio pactado con `worksite_id` de una obra del mismo
  customer provider
- **THEN** esa fila aplica solo a esa obra (un row por CC; mismo importe en
  otra obra = otra fila)

#### Scenario: Solo customer_provider_id como ancla comercial
- **WHEN** se inspecciona el esquema de la entidad de pactados
- **THEN** existe FK `customer_provider_id` y **no** existe columna
  `provider_id` desnormalizada en esa tabla

#### Scenario: Moneda vigente del producto
- **WHEN** se interpreta un precio pactado
- **THEN** la moneda es la del PVP / `ProductPrice` vigente del producto
  (sin campo moneda en la fila pactada)

### Requirement: Pactado ≠ tarifa de ficha
La tabla/entidad de pactados SHALL usarse exclusivamente para precios fijos
acordados; la aplicación de descuentos/márgenes de ficha sigue en
CustomerProvider/Worksite (Fases 1–2).

#### Scenario: No sustituye pricing_mode
- **WHEN** un cliente tiene `pricing_mode` discount|margin y además un pactado
  para un producto
- **THEN** el pactado no se almacena como % de ficha; es un importe distinto
  que, en resolución posterior, pisa la ficha

### Requirement: Sin UI CRUD cliente/producto en esta fase
Este change SHALL NO implementar pantallas de alta/edición de pactados desde
ficha de cliente ni de producto (aplazado explícitamente).

#### Scenario: Alcance sin UI de ficha
- **WHEN** se revisa el alcance del change
- **THEN** no hay requirement de CRUD Inertia en Edit Customer ni Edit Product
  para pactados

### Requirement: Tests acumulativos F1+F2+F3
Al cerrar la fase, la suite relevante SHALL cubrir compatibilidad con defaults
de cliente/obra y el lookup/persistencia del pactado.

#### Scenario: Suite filtrada verde
- **WHEN** se ejecutan los tests acordados del change (incl. casos F1+F2+F3)
- **THEN** pasan en verde

## MODIFIED Requirements

### Requirement: Roadmap e invariantes de precios documentados
La documentación de precios/tarifas actualiza el roadmap: Fase 3 (persistencia
pactado) hecha en el sentido de este change; Fase 4 (motor) y Fase 5 (pedido)
siguen pendientes; se mantiene que el pactado pisa la ficha y que no hay
columna `provider_id` en la entidad de pactados.

#### Scenario: Docs tras Fase 3
- **WHEN** se consultan las docs de precios/tarifas tras el change
- **THEN** Fase 3 aparece cubierta como pactado persistido/lookup y F4–F5
  quedan pendientes
