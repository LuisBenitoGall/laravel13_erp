# Spec Delta

## ADDED Requirements

### Requirement: Modal para adoptar unidades del producto
El tab Unidades SHALL exponer un CTA que abre un modal para marcar o
desmarcar las Units posibles del producto (Active y las ya vinculadas).
Aplicar en el modal SHALL actualizar solo el estado del formulario; la
persistencia SHALL ocurrir con el Guardar del tab (sync existente).

#### Scenario: Abrir y aplicar conjunto
- **WHEN** un actor con `catalogue.update` pulsa el CTA y confirma un
  conjunto de unidades en el modal
- **THEN** el panel refleja esas adoptadas sin haber guardado aún en
  servidor

#### Scenario: Guardar tab
- **WHEN** el actor guarda el tab tras cambiar el conjunto en el modal
- **THEN** el sync existente persiste adopción, base, preferida, coef
  y cantidades según el contrato actual

### Requirement: Empty state con fallback Unit default
Si el producto no tiene unidades adoptadas, el tab SHALL deshabilitar
base y preferida y SHALL indicar de forma visible que la UoM de venta
es la Unit global con `is_default=true` (vía la UoM de venta resuelta).

#### Scenario: Sin adoptadas
- **WHEN** el conjunto de unidades del producto está vacío
- **THEN** no se exigen base ni preferida y se muestra el fallback a
  la Unit default global

#### Scenario: Primera adopción
- **WHEN** se adopta la primera unidad
- **THEN** base y preferida se rellenan automáticamente con esa unidad

#### Scenario: Vaciar conjunto
- **WHEN** se desmarcan todas las unidades adoptadas
- **THEN** base y preferida quedan limpias y reaparece el empty state
  con el default global

## MODIFIED Requirements

### Requirement: Tab Unidades en Edit
La ficha Edit de Product SHALL exponer el tab «Unidades» con maestro UoM
(CTA+modal para el conjunto, lista solo adoptadas, base, coeficientes a
base, preferida/venta) y cantidades (MOQ e incremento) en layout de dos
columnas. Las opciones del modal SHALL incluir Units Active y las ya
vinculadas. El guardado del tab SHALL persistir también MOQ e incremento.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Unidades
- **THEN** ve maestro UoM (con CTA de gestión del conjunto) y campos
  de cantidades y puede guardar

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe base, coeficientes, preferida, MOQ, incremento,
  fallback de Unit default y el flujo CTA/modal de adopción

### Requirement: Layout tab Unidades dos columnas
El tab Unidades SHALL presentar el maestro UoM en la columna izquierda
con CTA+modal para definir el conjunto, lista solo de adoptadas (base,
coeficientes, preferida) y en la columna derecha los campos editables
de MOQ e incremento (default 1.00, step 0.01). SHALL NOT listar el
catálogo Active completo inline en un scroll corto al final del maestro.

#### Scenario: Columna maestro usable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede gestionar el conjunto vía CTA/modal, editar base,
  coef y preferida de las adoptadas y guardar

#### Scenario: Columna cantidades editable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede editar y guardar MOQ e incremento del producto

#### Scenario: Dos columnas completas
- **WHEN** se abre el tab Unidades tras el change
- **THEN** izquierda muestra maestro UoM (CTA + adoptadas) y derecha
  MOQ e incremento

#### Scenario: Orden cognitivo
- **WHEN** se abre el tab Unidades
- **THEN** el conjunto de unidades del producto es accionable de forma
  prominente (CTA) antes o junto a base/preferida

#### Scenario: Solo adoptadas en panel
- **WHEN** hay N unidades adoptadas
- **THEN** el panel lista esas N (con coef si no son base), no el
  catálogo Active completo
