# Spec Delta

## MODIFIED Requirements

### Requirement: Index con filtros avanzados y presets
El Index de productos SHALL montar el kit de filtros avanzados
(toolbar + modal + presets + franja chips/badge del kit) con campos al
menos para nombre, tipo, estado, familia, categoría y etiqueta, usando
el canal `filter` en modo `merge`. Tipo, estado, familia, categorías y
etiquetas SHALL admitir selección múltiple en el modal y enviarse con
tipo de filtro `in` (array). El endpoint table SHALL aceptar esos
campos en la whitelist filterable e interpretar listas como unión (OR)
dentro de cada campo. Un actor autorizado SHALL poder limpiar, aplicar y
guardar/cargar presets según `table-filter-presets`.

#### Scenario: Products abre filtros
- **WHEN** un actor autorizado abre el Index de productos y el modal de
  filtros avanzados
- **THEN** ve los campos declarados (dropdowns multi-select donde
  aplique) y puede limpiar, aplicar y gestionar presets

#### Scenario: Filtro por taxonomía en table
- **WHEN** el actor aplica filtros avanzados de familia, categoría o
  etiqueta
- **THEN** el listado remoto solo incluye productos que cumplan esos
  filtros dentro de la company de sesión

#### Scenario: Varios valores en un campo
- **WHEN** el actor elige varios valores en un dropdown del modal
  (p. ej. dos categorías) y aplica
- **THEN** el listado incluye productos que coinciden con cualquiera de
  esos valores para ese campo
