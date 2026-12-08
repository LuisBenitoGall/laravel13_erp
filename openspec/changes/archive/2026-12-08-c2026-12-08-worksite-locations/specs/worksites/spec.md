# Spec Delta

## ADDED Requirements

### Requirement: Edit Worksite con tab Direcciones operativo
El Edit de Worksite SHALL exponer el tab Direcciones con el listado
CRUD de `worksite_locations` (capability `worksite-locations`). SHALL
NOT mostrar el placeholder de pestaña vacía / próximamente.

#### Scenario: Ya no placeholder
- **WHEN** un actor abre el tab Direcciones tras el change
- **THEN** no ve el mensaje de pestaña vacía; ve el ServerTable de
  direcciones (aunque no haya filas aún)

### Requirement: CTAs de barra en Edit Worksite
El Edit Worksite SHALL exponer en la barra de acciones (junto a
Volver) un CTA para añadir dirección (siempre visible en Edit) y un
control para eliminar el centro de coste con confirmación.

#### Scenario: Añadir dirección visible
- **WHEN** un actor con permiso abre el Edit de un Worksite (cualquier
  tab)
- **THEN** ve el CTA de añadir dirección en la barra superior

#### Scenario: Eliminar centro de coste desde Edit
- **WHEN** el actor confirma Eliminar en la barra del Edit
- **THEN** el Worksite se soft-deletea y se redirige al Index de
  centros de coste
