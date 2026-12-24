<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-23-inventory-store-bin-generator
Rule: 10-architecture
Summary: Oleada 4 del mapa: generador de huecos por rangos
  en la página de huecos de una zona. Rango con ancho por
  tramo. Previsualizar y persistir. Si un código ya existe,
  no se crea ninguno. El alta a mano sigue.
Goals:
- Generar huecos de **una** zona desde su página de huecos.
  Functionality sigue `stores`. CTA en la barra superior
  de la vista, junto a Añadir hueco (Luis).
- Un rango por cada segmento de la plantilla de esa zona.
  Desde–hasta con el mismo ancho (`A–C`, `01–08`). El
  servidor expande y compone los códigos completos.
- Previsualizar recuento y muestra de códigos antes de
  persistir.
- Persistir la tanda solo si ningún código existe ya en el
  almacén (Active, Inactive o eliminado). Si hay choque,
  no se crea ninguno (Luis: A).
- El alta a mano de la oleada 3 sigue para excepciones.
- Permisos de edición del almacén padre. URIs bajo `/admin`
  (R-URL-01). R-TEN-05.
NonGoals:
- Alta a mano por tramos (ya está; no se reabre).
- Saltar códigos existentes y crear el resto.
- Lista explícita de valores por tramo.
- Ampliar mapa / relanzar generación (oleada 5).
- Borrar zonas o huecos; apagar mapa; editar código de hueco.
- Canvas / plano (oleada 13).
- Stock, kardex, consolidado, reservas, lotes de producto,
  nº de serie.
- Functionality propia del mapa.
- Tab Huecos del almacén e Index global de huecos.
- Asistente conversacional (el plan deja el wizard como piel).
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-23. Plan:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
  Contrato, zonas y huecos a mano archivados.
- Hoy: página nested de huecos; CTA superior solo Añadir;
  `CreateStoreBin` por tramos; unique withTrashed; status
  Active/Inactive. Specs aún dicen «sin generador».
- Luis: generador en la página de huecos; CTA arriba.
- Explore recomendó rango con ancho; Luis: ok.
- Luis: choque = no crear ninguno. No es lote de producto.
- Explore: previsualizar recuento y muestra. Luis: ok al
  recorte cerrado.
- Explore: desde y hasta misma forma (letras sueltas o
  números del mismo ancho). `1` y `01` siguen distintos.
- Tope de tamaño de la tanda: no cerrado. 10 puede
  proponerlo; no inventar un número de negocio sin A/B.
- Persistencia Active: el recorte no lo restó; el alta a
  mano nace Active.
- Rutas exactas: no cerradas; bajo
  `/admin/stocks/stores/{store}/zones/{zone}/bins` y
  R-URL-01.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01, Module `stocks`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Generar huecos desde la página de la zona
En la página de huecos de una zona, un actor autorizado
SHALL poder generar huecos de esa zona. El CTA SHALL estar
en la barra superior de la vista. SHALL NOT generar huecos
de otra zona ni de otro almacén. Las URIs SHALL cumplir
R-URL-01.

#### Scenario: CTA Generar arriba
- **WHEN** un actor autorizado abre los huecos de una zona
- **THEN** ve el CTA de generar en la barra superior

#### Scenario: Generación de otra zona
- **WHEN** se genera en una zona
- **THEN** solo se crean huecos de esa zona, de ese almacén
  y de la company de sesión (R-TEN-05)

### Requirement: Rangos con ancho por tramo
El generador SHALL pedir un rango desde–hasta por cada
segmento de la plantilla. Desde y hasta SHALL tener la
misma forma y el mismo ancho. El servidor SHALL expandir
cada rango y componer los códigos completos con el código
de zona fijo.

#### Scenario: Rango picking
- **WHEN** en zona `PCK` se informa pasillo `A–C`, rack
  `01–08`, nivel `1–4` y hueco `A–B`
- **THEN** la expansión incluye `PCK-A-01-1-A` y
  `PCK-C-08-4-B`

#### Scenario: Ancho distinto
- **WHEN** un rango numérico mezcla anchos (`1–08`)
- **THEN** la operación se rechaza

### Requirement: Previsualizar antes de persistir
Antes de persistir, el sistema SHALL mostrar el recuento
de huecos a crear y una muestra de códigos. SHALL NOT
persistir en el paso de previsualización.

#### Scenario: Vista previa
- **WHEN** un actor autorizado pide previsualizar rangos
  válidos
- **THEN** ve el recuento y códigos de muestra y aún no
  hay huecos nuevos persistidos

### Requirement: Choque aborta la tanda
Si algún código de la tanda ya existe en el almacén,
incluidos Inactive y eliminados, el sistema SHALL NOT
crear ningún hueco de esa tanda.

#### Scenario: Un código ya existe
- **WHEN** la tanda incluye un código ya ocupado en el
  almacén
- **THEN** no se persiste ningún hueco nuevo de esa tanda

#### Scenario: Tanda libre
- **WHEN** ningún código de la tanda existe en el almacén
- **THEN** se persisten todos los huecos de la tanda

### Requirement: Acceso HTTP del generador bajo stocks
Las rutas del generador SHALL vivir bajo
`/admin/stocks/stores/{store}/zones/{zone}` y el gate del
Module `stocks`. Sin permiso de edición del almacén SHALL
responder 403. Un almacén o zona de otra company SHALL NOT
ser operable (R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza la
  generación
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas del generador no son usables

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del
mapa (`has_map`, zona, hueco, unicidad, tenant, status del
hueco). La UI de zonas SHALL vivir en
`inventory-store-zones`. La UI de huecos SHALL vivir en
`inventory-store-bins`. El generador SHALL vivir en
`inventory-store-bin-generator`. SHALL NOT exponer canvas,
kardex ni movimientos. SHALL NOT añadir Functionality de
menú.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks
- **THEN** no hay kardex ni canvas

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar stock, kardex,
reservas, lotes, vínculo almacén↔producto, código,
teléfono, fax, observaciones ni flags v1 (`sale_store`,
`calculate_stock`, `modify_cost_price`, clave de reruns).
SHALL NOT migrar datos v1. El CRUD de almacenes SHALL NOT
ofrecer canvas. El contrato persistible del mapa vive en
`inventory-store-map-contract`. Las zonas viven en
`inventory-store-zones`. Los huecos en UI viven en
`inventory-store-bins`. El generador vive en
`inventory-store-bin-generator`. Create de almacén SHALL
NOT mostrar el mapa. Edit SHALL ofrecer el tab Zonas.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este
  corte
- **THEN** no hay kardex, canvas, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas
  ni huecos
