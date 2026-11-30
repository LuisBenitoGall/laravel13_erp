# Spec Delta

## ADDED Requirements

### Requirement: Título Edit rol empresa con nombre subrayado
El Edit de roles de empresa (locales no universales editables) SHALL
mostrar un título de ficha de edición (patrón `RecordSummary` o
equivalente canónico) donde el nombre del rol sea la parte variable
subrayada.

#### Scenario: Edit rol de empresa
- **WHEN** un actor autorizado abre la edición de un rol de empresa
  editable
- **THEN** ve un título de edición con el nombre del rol subrayado
