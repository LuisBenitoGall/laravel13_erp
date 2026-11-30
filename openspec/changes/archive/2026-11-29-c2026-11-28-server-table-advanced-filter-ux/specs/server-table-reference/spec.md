# Spec Delta

## ADDED Requirements

### Requirement: Badge de filtros avanzados en toolbar
Cuando un Index active filtros avanzados, el botón «Filtros avanzados»
SHALL mostrar un badge numérico con el número de filtros avanzados
activos. Sin filtros avanzados activos SHALL NOT mostrar badge de
conteo.

#### Scenario: Badge tras Aplicar
- **WHEN** el actor aplica uno o más filtros avanzados
- **THEN** el botón muestra el contador correspondiente

#### Scenario: Sin avanzados
- **WHEN** no hay filtros avanzados aplicados
- **THEN** el botón no muestra badge de conteo

### Requirement: Franja Filtrado por con chips dismissibles
Cuando haya al menos un filtro avanzado activo y el Index declare meta
de chips, el sistema SHALL mostrar entre la toolbar y la tabla una
franja «Filtrado por:» con chips `etiqueta: valor(es)` y ×. Los
filtros de cabecera SHALL NOT aparecer en esa franja. Sin avanzados
activos SHALL NOT mostrarse la franja.

#### Scenario: Chips tras Aplicar
- **WHEN** el actor aplica uno o más filtros avanzados
- **THEN** ve chips con etiqueta y valor(es) bajo la toolbar

#### Scenario: Sin franja
- **WHEN** no hay filtros avanzados aplicados
- **THEN** no se muestra la franja de chips

### Requirement: Dismiss de chip sin abrir modal
Pulsar × en un chip SHALL retirar ese filtro avanzado, recargar la
tabla y actualizar chips/badge sin abrir el modal.

#### Scenario: Dismiss de un chip
- **WHEN** el actor pulsa × en un chip
- **THEN** ese filtro avanzado deja de aplicarse, la tabla recarga y el
  chip/badge se actualizan sin abrir el modal

## MODIFIED Requirements

### Requirement: Modal búsqueda avanzada genérico (opt-in)
El sistema SHALL proveer un componente modal genérico de búsqueda avanzada
que recibe los campos/inputs por parámetro y dispara el filtrado remoto
por el mismo canal `filter[]`. SHALL exponer un disparador canónico en la
toolbar de `ServerTable` a la izquierda de «Mostrar / ocultar columnas»
cuando el Index lo active. Integración desde ActionBar permanece opt-in
compatible pero no es el canon documentado. En el dashboard de Módulos
SHALL NOT mostrarse el botón. El modal SHALL ofrecer Limpiar, Aplicar y
flujo de presets (guardar / seleccionar sin aplicar / renombrar / borrar)
cuando el Index declare `table_key` de presets. El ancho del modal SHALL
usar la utilidad de proyecto `modal-lg` (`max-width: min(92vw, 72rem)`)
junto a `max-w-none` en `DialogContent`, mayor que el previo `max-w-lg`.
La documentación (`frontend.md` / catálogo) SHALL describir toolbar,
Limpiar/Aplicar, presets, ancho (`modal-lg`), multi-select donde
aplique, chips «Filtrado por» y badge.

#### Scenario: Módulos sin búsqueda avanzada
- **WHEN** se renderiza el Index de Módulos
- **THEN** no aparece el botón de búsqueda avanzada en la ActionBar ni en
  la toolbar

#### Scenario: Abrir desde toolbar
- **WHEN** un Index opta por filtros avanzados y el actor pulsa el botón
  de la toolbar a la izquierda de columnas
- **THEN** se abre el modal con los campos declarados por ese Index

#### Scenario: Modal aplica filtros
- **WHEN** una página Index activa advanced search y el usuario aplica el
  modal
- **THEN** `ServerTable` solicita datos con los filtros del modal en el
  protocolo table (`merge` o `replace` según el Index)

#### Scenario: Limpiar en el modal
- **WHEN** el actor pulsa Limpiar en el modal
- **THEN** los campos del draft quedan vacíos y los filtros avanzados
  aplicados dejan de enviarse (la tabla vuelve a depender solo de
  cabecera u otros canales activos)

#### Scenario: Modal más ancho
- **WHEN** se abre el modal de filtros avanzados
- **THEN** usa `modal-lg` (~92vw / hasta 72rem) y ocupa un ancho
  claramente mayor que el modal estrecho previo (`max-w-lg`)

#### Scenario: Documentación alineada
- **WHEN** se consulte `frontend.md` / catálogo de componentes tras el
  change
- **THEN** describe botón en toolbar, Limpiar/Aplicar, presets, ancho,
  multi-select donde aplique, chips «Filtrado por», badge y el
  consumidor Products
