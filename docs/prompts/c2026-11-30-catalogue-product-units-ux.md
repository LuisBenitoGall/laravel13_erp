<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-30-catalogue-product-units-ux
Rule: 10-architecture
Summary: Rediseñar la UX del tab Unidades (maestro UoM): CTA que abre
  modal para adoptar unidades; panel solo con adoptadas + base/
  preferida/coef; empty state explícito con fallback `units.is_default`.
Goals:
- Corregir orden cognitivo: primero definir el **conjunto** de
  unidades del producto, después configurar base / preferida / coef.
- **CTA** en el tab («Gestionar…» o equivalente que fije 10) que abre
  un **modal** con búsqueda + checkboxes de Units Active (+ ya
  vinculadas inactivas si aplica).
- Modal = **draft** al form; el **Guardar del tab** sigue siendo el
  único sync (`PUT …/units`). Sin segundo endpoint.
- En el panel: lista **solo de adoptadas** (sin catálogo completo
  inline ni scroll corto de 31 ítems), más selects de base y
  preferida y coeficientes de alternativas.
- **Estado vacío** (0 adoptadas): base/preferida deshabilitadas;
  mensaje visible de que la UoM de venta es la Unit global
  `is_default=true` (p. ej. Uds).
- Al adoptar la **primera** unidad: auto-rellenar base = preferida =
  esa unidad.
- Al **vaciar** el conjunto: limpiar base/preferida en cliente y
  mostrar el banner del default global.
- Specs / docs Catalog / Pest de presencia UI (sin cambiar pivote ni
  `ProductSaleUnit` salvo que 10 detecte hueco mínimo de copy).
NonGoals:
- Cambiar reglas del pivote `product_unit` (adopción, base, coef,
  preferida) ya cerradas en 3a/3b.
- Cambiar resolución `ProductSaleUnit` (preferida → `units.is_default`).
- CRUD Admin del flag `is_default` en Units.
- MOQ / incremento (ya en sale-quantities); solo reubicar/clarificar
  hint de UoM resuelta si el layout lo pide.
- Consumidores pedidos/tienda.
Skills:
- openspec-propose
- inertia-react-development
- testing-best-practices
- laravel-best-practices
Notes:
- Origen: `/opsx-explore` post sale-quantities; Luis confundió el
  Select de «Unidad base» (solo adoptadas) con el catálogo Active;
  el bug era UX, no datos (`unit_options` ya trae las 31 Active).
- Diagnóstico: lista de adoptadas al final, dentro de `max-h-80`,
  detrás de base/preferida → no intuitivo.
- Decisiones Luis: encaja CTA+modal+lista adoptada+empty state;
  modal draft; auto-primera; vaciar limpia + banner; change **solo
  UI/UX** nuevo (`catalogue-product-units-ux`).
- Copy exacto del CTA / modal / empty state lo fija 10 (i18n).
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Modal para adoptar unidades del producto
El tab Unidades SHALL exponer un CTA que abre un modal para marcar/
desmarcar las Units posibles del producto (Active + ya vinculadas).
Aplicar en el modal SHALL actualizar solo el estado del formulario;
la persistencia SHALL ocurrir con el Guardar del tab.

#### Scenario: Abrir y aplicar conjunto
- **WHEN** un actor con `catalogue.update` pulsa el CTA y confirma
  un conjunto de unidades en el modal
- **THEN** el panel refleja esas adoptadas sin haber guardado aún en
  servidor

#### Scenario: Guardar tab
- **WHEN** el actor guarda el tab tras cambiar el conjunto en el modal
- **THEN** el sync existente persiste adopción, base, preferida, coef
  y cantidades según el contrato actual

### Requirement: Empty state con fallback Unit default
Si el producto no tiene unidades adoptadas, el tab SHALL deshabilitar
base y preferida y SHALL indicar de forma visible que la UoM de venta
es la Unit global con `is_default=true`.

#### Scenario: Sin adoptadas
- **WHEN** el conjunto de unidades del producto está vacío
- **THEN** no se exigen base/preferida y se muestra el fallback a la
  Unit default global

#### Scenario: Primera adopción
- **WHEN** se adopta la primera unidad
- **THEN** base y preferida se rellenan automáticamente con esa unidad

#### Scenario: Vaciar conjunto
- **WHEN** se desmarcan todas las unidades adoptadas
- **THEN** base y preferida quedan limpias y reaparece el empty state
  con el default global


## MODIFIED Requirements

### Requirement: Layout tab Unidades dos columnas / maestro UoM
La columna izquierda (maestro) SHALL dejar de listar el catálogo
completo inline en un scroll corto al final. SHALL mostrar CTA+modal
para el conjunto, y en el panel solo las adoptadas con base,
preferida y coeficientes; la columna derecha de cantidades se
mantiene.

#### Scenario: Orden cognitivo
- **WHEN** se abre el tab Unidades
- **THEN** el conjunto de unidades del producto es accionable de
  forma prominente (CTA) antes o junto a base/preferida, sin ocultar
  el catálogo Active en un bloque scroll al final del maestro

#### Scenario: Solo adoptadas en panel
- **WHEN** hay N unidades adoptadas
- **THEN** el panel lista esas N (con coef si no son base), no las
  ~31 Active del catálogo
