<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-22-stocks-stores
Rule: 10-architecture
Summary: Primer corte del Module Optional `stocks`: CRUD de
  Almacenes (`Store`) por company. Tipo obligatorio (regular /
  incidencias / consumo interno), featured manual ≤1 por
  tipología, dirección y cubicaje opcionales. Sin stock ni mapa
  de ubicaciones.
Goals:
- Nuevo Module SaaS **Optional** slug `stocks`. Label UI de menú
  puede ser «Stocks». Toda URI de Functionality bajo `/admin`.
- Primera Functionality: Almacenes. Naming de entidad: 10 valida
  contra glosario (`Store` / no `Warehouse`).
- Cada empresa crea sus N almacenes (`company_id` de sesión).
- Tipo obligatorio: regulares, de incidencias, de consumo
  interno. El tipo se puede cambiar en Edit, salvo si el
  almacén está `featured`.
- `featured` (principal): se marca a mano; como máximo uno por
  (company + tipología); puede haber cero. No se promociona
  otro al desmarcar, desactivar o borrar.
- Un almacén `featured` no cambia de tipología hasta quitarle
  esa condición.
- Dirección física opcional: `address`, `cp`, `town_id`.
- Dimensiones opcionales en metros: largo, ancho, alto.
  Volumen usable opcional en m³. Si hay L×A×H, el usable por
  defecto es ese producto; el usuario puede corregirlo. Si
  luego cambian las medidas, la UI pregunta si recalcular o
  conservar el usable manual.
- CRUD completo: Index, Create, Edit, status, featured, soft
  delete. Index con listado estándar del ERP.
- Status Active/Inactive.
- R-URL-01: `/admin/stocks/...`.
NonGoals:
- Stock, kardex, consolidado, reservas, lotes, nº de serie.
- Mapa / ubicaciones internas del almacén.
- Vínculo operativo almacén↔producto (llega con stock).
- Código de almacén, teléfono, `sale_store`, `calculate_stock`
  y flags v1 similares (change siguiente).
- Fax, clave de reruns, `modify_cost_price`.
- Auto-promoción de featured; featured único por empresa
  (es por tipología).
- Cambiar tipo mientras el almacén es featured.
- Reabrir pricing, productos Premium, Mis centros de coste.
- Migración de datos v1 en este corte (10 confirma si aplica).
Skills:
- openspec-propose
- tenancy-rbac
- v1-reference
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-22. Luis: Module
  `stocks` (aunque el kernel pide slug EN; misma tensión que
  `rrhh`). Optional. Tipo editable. Featured por tipología.
  Volumen usable. Código/teléfono/flags = siguiente change.
- Featured: manual; no hace falta que quede alguno marcado.
- Volumen: segunda opción debatida (cálculo L×A×H + override);
  si cambian medidas, la UI pregunta.
- Unidades fijas: metros y m³.
- Dominio PHP: el debate habló de módulo stocks; el mapa
  reserva Inventory. 10 decide y documenta; no inventar otra
  capa.
- v1: `Store`, module `stocks`, tipos r/i/c, featured por
  company (v2 = por tipología), tipo no editable (v2 sí, con
  la guarda featured). Referencia solo lectura:
  `C:\laragon\www\laravel8_erp_viudavila`.
- Observaciones, código y contacto no entran en este corte
  (código/teléfono aplazados; observaciones no se pidieron).
- Kernel R-URL-01: todo cuelga de `/admin`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Module stocks y CRUD de almacenes
El sistema SHALL exponer el Module Optional `stocks` y el CRUD de
almacenes de la company de sesión bajo `/admin/stocks`. Cada
company SHALL poder tener N almacenes. El alta SHALL exigir
nombre y tipo.

#### Scenario: Alta con tipo
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** existe el almacén de su company con ese tipo

#### Scenario: Tipo obligatorio
- **WHEN** se intenta crear un almacén sin tipo
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o muta un almacén
- **THEN** solo aplican filas de la company de sesión (R-TEN-05)

### Requirement: Tipología de almacén
El tipo SHALL ser uno de: regular, incidencias, consumo interno.
SHALL poder cambiarse en Edit si el almacén no está `featured`.
SHALL NOT cambiarse mientras el almacén esté `featured`.

#### Scenario: Cambio de tipo permitido
- **WHEN** un almacén no featured cambia de tipo
- **THEN** queda con el tipo nuevo

#### Scenario: Featured no cambia de tipo
- **WHEN** se intenta cambiar el tipo de un almacén featured
- **THEN** la operación se rechaza hasta quitar featured

### Requirement: Featured por tipología
`featured` SHALL marcarse a mano. SHALL haber como máximo un
featured por company y tipología. MAY haber cero featured en una
tipología. Al desmarcar, desactivar o borrar el featured SHALL
NOT promocionarse otro almacén.

#### Scenario: Marcar principal del tipo
- **WHEN** se marca featured un almacén de tipo regular y ya
  había otro regular featured
- **THEN** solo el nuevo queda featured entre los regulares

#### Scenario: Cero featured permitido
- **WHEN** se quita featured al único principal de un tipo
- **THEN** ese tipo queda sin almacén featured

### Requirement: Dirección y cubicaje opcionales
El almacén MAY tener `address`, `cp` y `town_id`. MAY tener
largo, ancho y alto en metros y volumen usable en m³. Si existen
las tres medidas, el usable por defecto SHALL ser L×A×H. El
usuario MAY corregir el usable. Si cambian las medidas tras un
usable manual, la UI SHALL preguntar si recalcular o conservar
el valor manual.

#### Scenario: Sin dirección ni medidas
- **WHEN** se crea un almacén solo con nombre y tipo
- **THEN** se persiste sin dirección ni dimensiones

#### Scenario: Usable por defecto
- **WHEN** se informan largo, ancho y alto y no se indica usable
- **THEN** el volumen usable queda L×A×H en m³

#### Scenario: Cambio de medidas con usable manual
- **WHEN** hay usable manual y el usuario cambia una medida
- **THEN** la UI pregunta si recalcular o conservar el usable


## MODIFIED Requirements

<!-- Ninguno: capability nueva. -->
