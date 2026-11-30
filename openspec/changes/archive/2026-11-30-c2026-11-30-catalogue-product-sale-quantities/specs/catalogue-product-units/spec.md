# Spec Delta

## ADDED Requirements

### Requirement: MOQ e incremento en Product
El sistema SHALL persistir en Product `moq` y `sale_increment` como
decimal con 2 decimales, NOT NULL, default 1.00. SHALL NOT almacenarlos
en `product_unit`. Valores SHALL ser estrictamente mayores que cero.

#### Scenario: Defaults
- **WHEN** un producto se crea o migra sin editar cantidades
- **THEN** MOQ e incremento valen 1.00

#### Scenario: Decimales
- **WHEN** un actor autorizado guarda MOQ 1.25 e incremento 0.50
- **THEN** ambos quedan persistidos con esa precisión

#### Scenario: No positivos
- **WHEN** se envía MOQ o incremento ≤ 0
- **THEN** la operación se rechaza

### Requirement: Resolución UoM de venta
La UoM de venta de un Product SHALL resolverse así: (1) unidad preferida
del pivote si existe; (2) en caso contrario la Unit global con
`is_default=true`. Las cantidades MOQ/incremento SHALL interpretarse en
esa UoM resuelta.

#### Scenario: Con preferida
- **WHEN** el producto tiene unidad preferida
- **THEN** esa preferida es la UoM de venta

#### Scenario: Sin preferida
- **WHEN** el producto no tiene preferida y existe Unit default global
- **THEN** esa Unit default es la UoM de venta

## MODIFIED Requirements

### Requirement: Layout tab Unidades dos columnas
El tab Unidades SHALL presentar el maestro UoM en la columna izquierda
(adoptadas, base, coeficientes, preferida) y en la columna derecha los
campos editables de MOQ e incremento (default 1.00, step 0.01).

#### Scenario: Columna maestro usable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede editar maestro UoM (base, coef, preferida) y guardar

#### Scenario: Sin MOQ aún
- **WHEN** se abre el tab Unidades tras este change
- **THEN** hay campos editables de MOQ e incremento (el placeholder
  queda retirado)

#### Scenario: Columna cantidades editable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede editar y guardar MOQ e incremento del producto

#### Scenario: Dos columnas completas
- **WHEN** se abre el tab Unidades tras el change
- **THEN** izquierda muestra maestro UoM y derecha MOQ e incremento

### Requirement: Tab Unidades en Edit
La ficha Edit de Product SHALL exponer el tab «Unidades» con maestro UoM
(adoptadas, base, coeficientes a base, preferida/venta) y cantidades
(MOQ e incremento) en layout de dos columnas. Las opciones SHALL incluir
Units Active y las ya vinculadas. El guardado del tab SHALL persistir
también MOQ e incremento.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Unidades
- **THEN** ve maestro UoM y campos de cantidades y puede guardar

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe base, coeficientes, preferida, MOQ, incremento y
  fallback de Unit default
