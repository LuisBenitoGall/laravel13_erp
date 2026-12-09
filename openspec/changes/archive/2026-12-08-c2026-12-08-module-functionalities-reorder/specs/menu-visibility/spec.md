# Spec Delta — menu-visibility

## MODIFIED Requirements

### Requirement: Ordenación de menú por sort
El sistema SHALL ordenar las raíces del menú (Modules) y las Functionalities
hijas por `sort` ASC con valores NULL al final (NULLS LAST) y desempate por
`slug` ASC. SHALL NOT usar solo `slug` como criterio primario. Tras una
mutación autorizada que cambie `functionalities.sort`, el sistema SHALL
invalidar la cache de catálogo de menú de forma que las siguientes lecturas
del menú reflejen el nuevo orden.

#### Scenario: Modules ordenados por sort
- **WHEN** hay Modules visibles con distinto `sort`
- **THEN** el menú lateral los muestra en orden de `sort` (menor primero), y a
  igualdad de `sort` por `slug`

#### Scenario: Functionalities ordenadas por sort
- **WHEN** un Module visible tiene Functionalities con distinto `sort`
- **THEN** el submenú las muestra en orden de `sort`, y a igualdad de `sort`
  por `slug`

#### Scenario: NULL sort al final
- **WHEN** hay Modules (o Functionalities) visibles con `sort` NULL junto a
  otros con `sort` numérico
- **THEN** los de `sort` NULL quedan después de los que tienen valor, y entre
  sí se desempata por `slug`

#### Scenario: Menú refleja orden editado
- **WHEN** se ha persistido un nuevo `sort` para las Functionalities de un
  Module visible (reordenado desde Module Edit)
- **THEN** el submenú de ese Module muestra las hijas en el orden resultante
  en la siguiente construcción de menú tras invalidar cache
