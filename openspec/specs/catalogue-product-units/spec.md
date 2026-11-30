## Purpose

Asociación de un Product de company con Units del catálogo Admin global
(N:N), con unidad preferida, unidad base, coeficientes a base, y
cantidades de venta (MOQ e incremento) en el tab Unidades a dos columnas.

## Requirements

### Requirement: Pivote Product Unit con preferida
El sistema SHALL persistir la adopción de Units por Product en un pivote
N:N con flags de preferida (`is_default`) y base (`is_base`) y
`factor_to_base` decimal. Como máximo una preferida y una base por
producto cuando el conjunto no está vacío. SHALL permitir conjunto vacío
(sin unidades). Si hay al menos una adoptada, SHALL exigir exactamente
una preferida y una base pertenecientes al conjunto, y factores válidos
en alternativas. SHALL NOT persistir MOQ ni incremento en el pivote
(viven en columnas de Product).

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

### Requirement: Sync autorizado por catalogue.update
La mutación de unidades del producto SHALL exigir permiso
`catalogue.update` (Policy update del Product) y pertenencia a la
company de sesión. SHALL NOT exigir permisos `units.*` del catálogo
Admin.

#### Scenario: Sync OK
- **WHEN** un actor con `catalogue.update` sincroniza unidades de un
  producto propio
- **THEN** el pivote se actualiza

#### Scenario: Sin permiso o tenant
- **WHEN** un actor sin update o sobre producto de otra company fuerza
  el sync
- **THEN** la operación se rechaza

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

### Requirement: Layout tab Unidades dos columnas
El tab Unidades SHALL presentar el maestro UoM en la columna izquierda
(adoptadas, base, coeficientes, preferida) y en la columna derecha los
campos editables de MOQ e incremento (default 1.00, step 0.01).

#### Scenario: Columna maestro usable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede editar maestro UoM (base, coef, preferida) y guardar

#### Scenario: Columna cantidades editable
- **WHEN** un actor autorizado abre el tab Unidades
- **THEN** puede editar y guardar MOQ e incremento del producto

#### Scenario: Dos columnas completas
- **WHEN** se abre el tab Unidades tras el change
- **THEN** izquierda muestra maestro UoM y derecha MOQ e incremento
