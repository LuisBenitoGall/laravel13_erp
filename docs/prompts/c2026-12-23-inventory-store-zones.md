<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-23-inventory-store-zones
Rule: 10-architecture
Summary: Oleada 2 del mapa: zonas y plantillas en la edición
  del almacén, siempre vinculadas a ese Store. Tabs General |
  Zonas. Código de zona editable con cascada a huecos. Sin
  borrar zonas, sin CRUD de huecos, sin canvas.
Goals:
- Gestionar zonas dentro de cada almacén. Functionality sigue
  siendo `stores` (permisos de edición de almacén). Sin
  Functionality nueva ni Index global de zonas.
- Pasar el Edit de almacén a tabs: General (ficha actual) y
  Zonas. El mapa no vive fuera de su almacén.
- En el tab Zonas: encender el mapa (`has_map`); listar, crear
  y editar zonas (código, nombre, plantilla).
- Encender el mapa desde esa UI. El alta de almacén sigue
  naciendo con el mapa apagado. Create de almacén no enciende
  el mapa.
- Plantilla por zona: la ya persistida (segmentos aisle / rack
  / level / slot, orden canónico, separador `-`). Dos zonas
  del mismo almacén pueden tener plantillas distintas. La UI
  no pide JSON: elige segmentos y muestra vista previa del
  código (p. ej. `PCK-A-03-02-B`).
- Código de zona editable tras el alta. Nuevo código único en
  el almacén (incluye zonas eliminadas: no se recicla).
- Al renombrar el código de zona, reescribir el primer tramo
  de todos los huecos de esa zona, incluidos soft-deleted, en
  la misma operación. Si algún código nuevo choca, se aborta
  entero. El id del hueco no cambia.
- Plantilla editable solo si la zona no tiene huecos.
- URIs bajo `/admin/stocks/stores/{store}/…` (R-URL-01).
- R-TEN-05 en listado y mutaciones de zonas.
NonGoals:
- Borrar zonas (oleadas posteriores).
- CRUD UI de huecos, Active/Inactive de huecos (oleada 3).
- Generador por rangos / asistente (oleada 4).
- Apagar el mapa; ciclo de vida amplio (oleada 5).
- Canvas / plano del espacio (oleada 13). Tab Plano no entra.
- Vista dedicada del mapa fuera del Edit: el debate dejó el
  CTA para cuando el mapa crezca; oleada 2 cabe en tabs.
- Stock, kardex, consolidado, reservas, lotes, nº de serie.
- Functionality propia del mapa.
- Index de zonas de toda la company.
- Reabrir featured, tipología, cubicaje, flags de producto.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-23. Plan:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
  Contrato archivado:
  `c2026-12-22-inventory-store-map-contract`.
- Hoy: `has_map`, `StoreZone`, `StoreBin`, `EnableStoreMap` y
  `CreateStoreZone` existen; Edit de almacén sin tabs ni mapa;
  `StoreResource` no expone `has_map`; no hay rutas de zonas.
- Luis: zonas dentro de cada almacén. Tabs en Edit como otras
  fichas; si más adelante satura, CTA a vista de ubicaciones
  siempre ligada al almacén. Oleada 2: tabs.
- Luis: el código de zona sí se puede cambiar. Explore:
  cascada a huecos vivos y eliminados = menos conflicto con
  el unique que no recicla.
- Luis: borrar zonas espera a oleadas posteriores.
- Plantilla bloqueada si hay huecos: ya estaba en el plan de
  oleada 2.
- Listado del tab: el debate no cerró ServerTable vs panel
  simple; 10 elige sin Index global.
- Rename de zona no cambia la plantilla.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01, Module `stocks`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Edit de almacén con tab Zonas
El Edit de un almacén SHALL usar tabs. SHALL existir el tab
General con la ficha vigente y el tab Zonas para el mapa de
ese almacén. SHALL NOT haber Index de zonas de toda la
company. Las URIs SHALL cumplir R-URL-01.

#### Scenario: Edit muestra tabs
- **WHEN** un actor con permiso de edición abre un almacén
- **THEN** ve los tabs General y Zonas de ese almacén

#### Scenario: Zonas de otro almacén
- **WHEN** se listan o mutan zonas desde el Edit de un almacén
- **THEN** solo aplican zonas de ese almacén y de la company
  de sesión (R-TEN-05)

### Requirement: Encender el mapa desde el tab Zonas
Un actor autorizado SHALL poder encender el mapa del almacén
desde el tab Zonas. El alta del almacén SHALL seguir dejando
el mapa apagado. Mientras el mapa esté apagado SHALL NOT
crearse zonas.

#### Scenario: Encender mapa
- **WHEN** un actor autorizado enciende el mapa de un almacén
- **THEN** el almacén queda con mapa y puede tener zonas

#### Scenario: Sin mapa no hay alta de zona
- **WHEN** el mapa está apagado y se intenta crear una zona
- **THEN** la operación se rechaza

### Requirement: Alta y edición de zona
En un almacén con mapa, el sistema SHALL permitir crear y
editar zonas con código, nombre y plantilla. El código de
zona SHALL poder cambiarse tras el alta. Dos zonas del mismo
almacén MAY tener plantillas distintas. SHALL NOT cambiarse
la plantilla si la zona ya tiene huecos.

#### Scenario: Alta de zona
- **WHEN** un actor autorizado crea una zona con código,
  nombre y plantilla en un almacén con mapa
- **THEN** la zona queda persistida en ese almacén

#### Scenario: Plantilla distinta por zona
- **WHEN** se crean en el mismo almacén una zona de picking
  fina y una de campa
- **THEN** cada zona conserva su plantilla

#### Scenario: Plantilla bloqueada con huecos
- **WHEN** se intenta cambiar la plantilla de una zona que
  ya tiene huecos
- **THEN** la operación se rechaza

### Requirement: Renombrar código de zona con cascada
Al cambiar el código de una zona, el sistema SHALL exigir
unicidad del nuevo código en el almacén. SHALL reescribir el
primer tramo del código de todos los huecos de esa zona,
incluidos los eliminados, en la misma operación. Si algún
código de hueco resultante ya existe en el almacén, SHALL
rechazar el cambio completo. El identificador del hueco
SHALL permanecer.

#### Scenario: Rename sin huecos
- **WHEN** se cambia el código de una zona sin huecos a uno
  libre en el almacén
- **THEN** la zona queda con el código nuevo

#### Scenario: Rename con huecos vivos y eliminados
- **WHEN** se cambia el código de zona `PCK` a `PIC` y esa
  zona tiene huecos activos y eliminados
- **THEN** todos esos huecos pasan a códigos que empiezan
  por `PIC` y conservan su id

#### Scenario: Colisión al renombrar
- **WHEN** el rename de zona produciría un código de hueco
  ya usado en el almacén
- **THEN** no cambia ni la zona ni ningún hueco

### Requirement: Sin baja de zona en este corte
Este corte SHALL NOT permitir borrar zonas.

#### Scenario: Sin acción borrar
- **WHEN** un actor abre el tab Zonas
- **THEN** no hay acción de borrar zona

## MODIFIED Requirements

### Requirement: CRUD ServerTable bajo /admin/stocks/stores
El sistema SHALL exponer Index `<ServerTable>`, Create, Edit,
status, featured y soft delete bajo `/admin/stocks/stores*`
con Policy y permisos `stores.*`. SHALL NOT exponer página
Show. URIs SHALL cumplir R-URL-01. Create SHALL usar el kit
de formularios del ERP. Edit SHALL usar tabs General y Zonas
según `inventory-store-zones`.

#### Scenario: Index Tabulator
- **WHEN** un actor con `stores.view` abre el Index
- **THEN** ve el listado ServerTable de almacenes de su
  company

#### Scenario: Create Edit Delete
- **WHEN** un actor autorizado crea, edita o elimina un
  almacén
- **THEN** la mutación aplica solo a registros de su company
  de sesión

#### Scenario: Edit con tab Zonas
- **WHEN** un actor autorizado abre Edit de un almacén
- **THEN** puede pasar del tab General al tab Zonas de ese
  almacén

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar stock, kardex, reservas,
lotes, vínculo almacén↔producto, código, teléfono, fax,
observaciones ni flags v1 (`sale_store`, `calculate_stock`,
`modify_cost_price`, clave de reruns). SHALL NOT migrar
datos v1. El CRUD de almacenes SHALL NOT ofrecer canvas ni
CRUD de huecos. El contrato persistible del mapa vive en
`inventory-store-map-contract`. Las zonas y plantillas en
UI viven en `inventory-store-zones`. Create de almacén
SHALL NOT mostrar el mapa. Edit SHALL ofrecer el tab Zonas.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este corte
- **THEN** no hay kardex, canvas, CRUD de huecos, código ni
  flags v1

#### Scenario: Create sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas ni
  huecos

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible
(`has_map`, zona, hueco, unicidad, tenant). La UI de zonas
y el encendido del mapa SHALL vivir en
`inventory-store-zones`. SHALL NOT exigir ya que Stocks
carezca de pantallas de zona. SHALL NOT exponer CRUD de
huecos, generador, canvas, kardex ni movimientos. SHALL
NOT añadir Functionality de menú.

#### Scenario: Contrato sigue sin huecos ni canvas
- **WHEN** se revisan rutas y UI de Stocks tras el contrato
- **THEN** no hay CRUD de huecos, kardex ni canvas
