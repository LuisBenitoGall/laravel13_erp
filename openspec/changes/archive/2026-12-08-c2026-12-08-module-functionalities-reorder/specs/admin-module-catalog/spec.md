# Spec Delta — admin-module-catalog

## ADDED Requirements

### Requirement: Reordenar Functionalities de un Module
El sistema SHALL permitir reordenar las Functionalities no eliminadas de un
Module vía modal drag & drop (cards label/nombre), CTA en ActionBar del Edit,
persistiendo `sort` con un request bajo `/admin` (R-URL-01) sin full reload
Inertia. SHALL NOT exigir DnD en el ServerTable anidado.

#### Scenario: Persistencia sin recarga de vista
- **WHEN** el operador completa el reordenado en el modal
- **THEN** los `sort` quedan en BD y la UI refleja el orden sin recargar la
  vista completa Inertia

#### Scenario: Payload completo del módulo
- **WHEN** el cliente envía la lista ordenada de IDs
- **THEN** el servidor exige el conjunto exacto de Functionalities no
  soft-deleted del `module_id` y responde 422 si faltan, sobran, son ajenas o
  duplicadas

#### Scenario: 403 sin permiso
- **WHEN** un actor sin `functionalities.update` llama al endpoint de reorder
- **THEN** la mutación responde 403 y el CTA no está disponible

### Requirement: Realign no pisa sort asignado
Las rutinas de realign/seed que asignan `functionalities.sort` desde un mapa
canónico SHALL actualizar solo filas con `sort` NULL. SHALL NOT sobrescribir
valores numéricos ya presentes.

#### Scenario: Sort manual sobrevive realign
- **WHEN** una Functionality tiene `sort` no NULL y se ejecuta RealignMenuCatalog
  (o seeder que aplica el mismo sort map)
- **THEN** su `sort` permanece igual

#### Scenario: NULL se rellena
- **WHEN** una Functionality del mapa tiene `sort` NULL y corre el realign de sort
- **THEN** recibe el valor de provisión del mapa para su slug

## MODIFIED Requirements

### Requirement: Edit de Module — UI con tabs
La página Edit de Module SHALL mostrar dos pestañas de página: «Módulo» (info general)
y «Funcionalidades» (CRUD anidado vía ServerTable + modales; véanse requisitos de
Functionality anidada). El Volver de Edit SHALL ir siempre al Index de Módulos
(`/admin/modules`). La ActionBar SHALL incluir la acción de nueva funcionalidad y,
con `functionalities.update`, el CTA de reordenar Functionalities (modal DnD).

#### Scenario: Tabs visibles en Edit
- **WHEN** el usuario abre Edit de un Module
- **THEN** ve las pestañas Módulo y Funcionalidades

#### Scenario: Pestaña Funcionalidades sin CRUD
- **WHEN** el usuario abre la pestaña Funcionalidades
- **THEN** ve el ServerTable de funcionalidades del módulo con acciones de toggle,
  Edit y Delete, y puede crear desde la ActionBar (CRUD anidado activo)

#### Scenario: Volver a Modules Index
- **WHEN** el usuario pulsa Volver en Modules/Edit
- **THEN** navega al Index de Módulos

#### Scenario: CTA reordenar en ActionBar
- **WHEN** un actor con `functionalities.update` edita un Module
- **THEN** la ActionBar expone el CTA que abre el modal de reordenado
