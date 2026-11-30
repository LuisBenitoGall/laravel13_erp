# Spec Delta

## ADDED Requirements

### Requirement: Unidad base y factor a base
Cuando un Product tenga unidades adoptadas, el sistema SHALL designar
exactamente una como base (`is_base`) con factor 1. Cada alternativa
SHALL persistir `factor_to_base` > 0 con el significado «1 unidad de
esta fila = N unidades de la base». Base y preferida (`is_default`)
SHALL poder coincidir o diferir dentro del conjunto adoptado.

#### Scenario: Marcar base
- **WHEN** un actor autorizado adopta unidades, elige una base y guarda
- **THEN** queda exactamente una fila `is_base=true` con factor 1

#### Scenario: Alternativa con coef
- **WHEN** guarda una alternativa con factor 25 respecto a la base
- **THEN** persiste que 1 de esa unidad equivale a 25 de la base

#### Scenario: Sin base con adoptadas
- **WHEN** hay adoptadas y no hay base válida en el conjunto
- **THEN** la operación se rechaza

#### Scenario: Coef inválido
- **WHEN** una alternativa tiene factor ausente, cero o negativo
- **THEN** la operación se rechaza

#### Scenario: Preferida y base coexisten
- **WHEN** base y preferida son válidas (iguales o distintas) en el
  conjunto
- **THEN** ambas designaciones quedan persistidas

### Requirement: Layout tab Unidades dos columnas
El tab Unidades SHALL presentar el maestro UoM en la columna izquierda
(adoptadas, base, coeficientes, preferida). La columna derecha SHALL
quedar reservada/placeholder para cantidades (MOQ/incremento) sin
campos editables de cantidad en este change.

#### Scenario: Columna maestro usable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede editar maestro UoM (base, coef, preferida) y guardar

#### Scenario: Sin MOQ aún
- **WHEN** se abre el tab Unidades tras este change
- **THEN** no hay campos editables de MOQ ni incremento

## MODIFIED Requirements

### Requirement: Pivote Product Unit con preferida
El sistema SHALL persistir la adopción de Units por Product en un pivote
N:N con flags de preferida (`is_default`) y base (`is_base`) y
`factor_to_base` decimal. Como máximo una preferida y una base por
producto cuando el conjunto no está vacío. SHALL permitir conjunto vacío
(sin unidades). Si hay al menos una adoptada, SHALL exigir exactamente
una preferida y una base pertenecientes al conjunto, y factores válidos
en alternativas. SHALL NOT persistir MOQ, incremento ni máximo de pedido
en este capability (change posterior).

#### Scenario: Adoptar varias y preferida
- **WHEN** un actor autorizado guarda varias unidades Active, una
  preferida y una base (con factores de alternativas) 
- **THEN** el pivote refleja esas asociaciones, una sola
  `is_default=true` y una sola `is_base=true`

#### Scenario: Conjunto vacío
- **WHEN** el actor guarda sin unidades adoptadas
- **THEN** el producto queda sin filas de pivote y sin preferida ni base

#### Scenario: Preferida obligatoria si hay adoptadas
- **WHEN** hay unidades adoptadas y no se envía preferida válida
- **THEN** la operación se rechaza

#### Scenario: Preferida fuera del conjunto
- **WHEN** la preferida no está entre las adoptadas
- **THEN** la operación se rechaza

#### Scenario: Nueva Inactive rechazada
- **WHEN** se intenta adoptar por primera vez una Unit Inactive
- **THEN** la operación se rechaza

#### Scenario: Inactive ya vinculada
- **WHEN** una Unit ya asociada pasa a Inactive
- **THEN** sigue pudiendo permanecer en el conjunto del producto

### Requirement: Tab Unidades en Edit
La ficha Edit de Product SHALL exponer el tab «Unidades» con maestro UoM
(adoptadas, base, coeficientes a base, preferida/venta) y layout de dos
columnas (cantidades reservadas a un change posterior). Las opciones
SHALL incluir Units Active y las ya vinculadas.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Unidades
- **THEN** ve el maestro UoM y puede guardar asociaciones, base, coef y
  preferida

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe base, coeficientes y preferida en el vínculo
  Product↔Unit
