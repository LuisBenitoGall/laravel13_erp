# Spec Delta — company-tutelage

## ADDED Requirements

### Requirement: Tutora gestiona contactos de usuarios de la tutelada
La company tutora SHALL poder crear, editar (teléfonos), eliminar y
marcar primario de emails adicionales y teléfonos de Users vinculados
a la Company tutelada desde el modal edit del tab Usuarios del vínculo
comercial, con el perímetro de gestión del tab.

#### Scenario: Tutora añade email al contacto
- **WHEN** la tutora añade un email adicional desde el edit comercial
- **THEN** existe el `UserEmail` del User de la tutelada

#### Scenario: No tutora 403
- **WHEN** un actor sin ser tutora de la contraparte intenta mutar
  emails/phones del contacto vía nested CP
- **THEN** la operación falla (403)
