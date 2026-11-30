<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-29-catalogue-product-units
Rule: 10-architecture
Summary: Asociar unidades del catálogo Admin global a Product
  (N:N + una preferida), con UI ágil en un tab nuevo de la ficha Edit;
  sin coeficientes ni roles stock/venta/compra.
Goals:
- **Vincular** Product con Units ya existentes (catálogo Admin global
  Active); no crear otro maestro de unidades.
- Modelo **N:N + 1 preferida** (opción B confirmada por Luis): el
  producto adopta varias unidades y elige una por defecto entre las
  adoptadas. Patrón UI de referencia: monedas de empresa (checks +
  Select de default).
- **Tab nuevo «Unidades»** en Edit de producto (`RecordEditLayout`),
  interfaz clara: lista de adoptadas + Select «Unidad por defecto».
- Permiso de mutación vía ficha producto (`catalogue.update`); lectura
  de opciones Unit para el picker sin exigir `units.*` al usuario de
  Catalog (detalle lo cierra 10).
- Actualizar ficha `docs/modules/Catalog.md` (sacar unidades del «No
  entra» / backlog coherente); specs `catalogue-products` (+ delta
  admin-units solo si hace falta consumo documentado); tests Pest
  (sync, preferida, tenant, Active + Inactive ya vinculada).
NonGoals:
- Coeficientes de conversión; roles stock/venta/compra (product_units
  v1-like completo).
- Solo `unit_id` 0..1 sin N:N (opción A descartada).
- CRUD del catálogo Unit (ya existe en Configuración).
- Precios/tarifas; SKU/IVA/cuentas.
- Thumbs Index / MediaPicker.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` post ficha producto; Luis elige **B** (N:N +
  preferida, sin coeficientes) y tab nuevo.
- Unit = global sin `company_id`; Product = company. Module-map: Catalog
  consume Unit de Admin.
- v1 tenía `unit_id` + `product_units` con coef/roles — no clonar en
  este change.
- Orden del tab respecto a Imágenes/Documentos: lo fija 10 si no se
  debate más.
- Reglas preferida vacía / obligatorio si hay adoptadas: espejo monedas
  o A/B de 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Product adopta unidades N:N con preferida
El sistema SHALL permitir asociar a un Product cero o más Units del
catálogo global y designar como máximo una unidad preferida entre las
asociadas. SHALL NOT introducir coeficientes ni roles stock/venta/compra
en este change.

#### Scenario: Adoptar varias y preferida
- **WHEN** un actor autorizado marca varias unidades Active y elige una
  preferida entre ellas y guarda
- **THEN** las asociaciones y la preferida quedan persistidas para ese
  producto de su company

#### Scenario: Preferida solo entre adoptadas
- **WHEN** el actor intenta fijar preferida una unidad no adoptada
- **THEN** la operación se rechaza o se corrige según el contrato que
  cierre 10

#### Scenario: Unidad Inactive ya vinculada
- **WHEN** una unidad asociada deja de estar Active en el catálogo
- **THEN** sigue visible/usable en la ficha del producto ya vinculado
  (patrón monedas / taxonomía)

### Requirement: Tab Unidades en Edit de producto
La ficha Edit de Product SHALL exponer un tab «Unidades» con UI ágil:
selección de unidades adoptadas y Select de unidad por defecto entre
las seleccionadas. SHALL autorizarse con el permiso de actualización
del producto.

#### Scenario: Abrir tab
- **WHEN** un actor con `catalogue.update` abre Edit de un producto y el
  tab Unidades
- **THEN** ve el catálogo de opciones adoptables y puede guardar
  asociaciones + preferida

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de update fuerza mutación de unidades
  del producto
- **THEN** la operación se rechaza


## MODIFIED Requirements

### Requirement: Alcance ficha Catalog (docs)
La ficha `docs/modules/Catalog.md` SHALL reflejar que Product asocia
Units (N:N + preferida) vía tab Unidades, y dejar de listar esa
asociación como «No entra» en el sentido de este change.

#### Scenario: Ficha alineada
- **WHEN** se consulte Catalog.md tras el change
- **THEN** describe el vínculo Product↔Unit y el tab Unidades
