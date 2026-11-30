<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-30-catalogue-product-sale-quantities
Rule: 10-architecture
Summary: Completar la columna derecha del tab Unidades con MOQ e
  incremento de venta (decimal 2, default 1) en Product, más unidad
  global `units.default` como fallback de UoM cuando no hay preferida.
Goals:
- **MOQ** + **incremento** (múltiplo de pedido) por producto, default
  **1** y **1**, permitiendo decimales de **2 dígitos** (sumar/restar
  con precisión 0,01).
- Campos en **`products`** (no en `product_unit`): regla comercial del
  artículo; se interpretan en la UoM de venta resuelta.
- Resolución UoM de venta: (1) preferida del producto
  (`product_unit.is_default`); (2) si no hay → Unit con
  **`units.default = true`** (como máximo una en toda la tabla);
  candidata seed/dato: slug **`uds`**.
- Columna derecha del tab Unidades (placeholder 3a → campos editables);
  guardar junto al flujo del tab / Update que fije 10.
- Migración `units.default` + invariante ≤1 true + asegurar Unit `uds`
  (o la que 10 elija) marcada default. CRUD Admin para editar el flag =
  **change posterior** (Luis lo declara explícito).
- Specs Catalogue (+ admin-units si toca el flag); docs Catalog; Pest
  (defaults, decimales, fallback UoM, ≤1 default).
NonGoals:
- Máximo de pedido (descartado).
- MOQ/incremento distintos B2B vs B2C en ficha.
- Poner MOQ en `product_unit` (corregido en explore: va en `products`).
- UI CRUD completa de Units para marcar default (change aparte).
- Consumidores pedidos/tienda validando aún (pueden quedar helpers
  listos si 10 lo ve barato; no es el foco del change).
- Cambiar maestro UoM base/coef (ya en 3a).
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` change **3b** tras 3a archivado
  (`catalogue-product-units-uom`).
- Decisiones Luis: default 1 con decimal 2; fallback preferida →
  `units.default` (uds); MOQ en `products` (no pivote); CRUD Units
  default después.
- Nombre exacto del campo incremento (`sale_increment` / etc.) lo fija
  10.
- Visión §2.6 MOQ; B2B+B2C comparten default de producto.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: MOQ e incremento en Product
El sistema SHALL persistir en Product una cantidad mínima de venta (MOQ)
y un incremento de pedido, ambos decimal con 2 decimales y valor por
defecto 1. SHALL NOT almacenarlos en el pivote `product_unit`.

#### Scenario: Defaults
- **WHEN** un producto existe sin haber editado cantidades
- **THEN** MOQ e incremento valen 1,00 (o equivalente decimal 2)

#### Scenario: Decimales
- **WHEN** un actor autorizado guarda MOQ 1,25 e incremento 0,50
- **THEN** ambos valores quedan persistidos con esa precisión

#### Scenario: Valores no positivos
- **WHEN** se envía MOQ o incremento ≤ 0
- **THEN** la operación se rechaza

### Requirement: Unidad global default en Units
El catálogo `units` SHALL tener un flag boolean `default` con como
máximo una fila true en toda la tabla. Esa Unit SHALL usarse como UoM
de venta cuando el producto no tenga unidad preferida. El seeder/dato
SHALL dejar una Unit usable (slug `uds` según lo debatido) marcada
default. La UI Admin para cambiar el flag queda fuera de este change.

#### Scenario: Fallback sin preferida
- **WHEN** un producto no tiene `is_default` en product_unit
- **THEN** la UoM de venta resuelta es la Unit con `default = true`

#### Scenario: Con preferida
- **WHEN** el producto tiene unidad preferida
- **THEN** esa preferida prevalece sobre `units.default`

#### Scenario: Una sola default
- **WHEN** se intenta marcar una segunda Unit como default sin
  desmarcar la anterior
- **THEN** el sistema garantiza ≤1 true (transacción / unset previo
  según 10)

### Requirement: Columna cantidades en tab Unidades
El tab Unidades SHALL sustituir el placeholder de la columna derecha por
campos editables de MOQ e incremento (default 1), visibles junto al
maestro UoM.

#### Scenario: Editar cantidades
- **WHEN** un actor con `catalogue.update` abre el tab Unidades
- **THEN** puede editar y guardar MOQ e incremento del producto


## MODIFIED Requirements

### Requirement: Tab Unidades layout dos columnas
La columna derecha del tab Unidades SHALL dejar de ser solo placeholder
y SHALL exponer MOQ e incremento; la izquierda permanece el maestro UoM
(base, coef, preferida).

#### Scenario: Dos columnas completas
- **WHEN** se abre el tab Unidades tras el change
- **THEN** izquierda muestra maestro UoM y derecha MOQ e incremento
