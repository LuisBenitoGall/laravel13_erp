# Spec Delta

## ADDED Requirements

### Requirement: Título Edit rol con nombre subrayado
El Edit de roles de plataforma SHALL mostrar un título de ficha de
edición (patrón `RecordSummary` o equivalente canónico) donde el nombre
del rol sea la parte variable subrayada.

#### Scenario: Edit rol
- **WHEN** Super Admin abre la edición de un rol de plataforma
  gestionable
- **THEN** ve un título de edición con el nombre del rol subrayado
