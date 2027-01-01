# Spec Delta

## ADDED Requirements

### Requirement: ServerTable con filas anidadas opt-in
El wrapper `ServerTable` SHALL ofrecer una
opción opt-in de filas anidadas reutilizable.
Sin la opción, los listados planos SHALL
permanecer como hoy.

#### Scenario: Listado sin opción de anidado
- **WHEN** un Index usa ServerTable sin la
  opción de filas anidadas
- **THEN** el listado se comporta como un
  ServerTable plano actual

#### Scenario: Detalle dentro de la fila
- **WHEN** un listado declara la opción y el
  actor despliega una fila
- **THEN** el detalle aparece dentro de esa
  misma tabla, bajo la fila madre, no en un
  bloque fuera del ServerTable

### Requirement: Nested Tables de Tabulator
El anidamiento SHALL usar Nested Tables de
Tabulator (`rowFormatter` y Tabulator hija
con columnas propias). SHALL NOT usar Data
Tree. Solo `ServerTable` SHALL instanciar
Tabulator (R-FE-07).

#### Scenario: Sin Tabulator fuera de ServerTable
- **WHEN** un Index declara filas anidadas
- **THEN** la página no instancia Tabulator;
  solo `ServerTable` crea la tabla padre y
  la hija

#### Scenario: Data Tree no se usa
- **WHEN** se implementa el anidamiento de
  ServerTable
- **THEN** no se activa Data Tree de
  Tabulator

### Requirement: Tabla hija no paginada
La tabla hija SHALL NOT ser un ServerTable
paginado. SHALL NOT mostrar toolbar,
filtros de cabecera ni persistencia.
Estilos SHALL vivir en `tabulator-erp.css`.

#### Scenario: Hija sin paginación ni toolbar
- **WHEN** un listado despliega filas
  anidadas
- **THEN** la tabla hija no muestra
  paginador, toolbar ni filtros de
  cabecera, y no persiste estado

### Requirement: Norma frontend filas anidadas
`docs/standards/frontend.md` SHALL documentar
la opción opt-in de filas anidadas de
`ServerTable` (Nested Tables, hija no
paginada, R-FE-07).

#### Scenario: Norma publicada
- **WHEN** un agente implemente o extienda
  un Index tras este change
- **THEN** `frontend.md` describe la opción
  opt-in de filas anidadas de ServerTable
