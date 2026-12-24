<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-23-inventory-store-bins
Rule: 10-architecture
Summary: Oleada 3 del mapa: huecos a mano dentro de cada
  zona. Se abren desde la fila de la zona. Alta por tramos;
  el servidor compone el código. Active/Inactive. Sin borrar
  huecos, sin generador, sin canvas, sin stock.
Goals:
- Mantener huecos (`StoreBin`) dentro de una zona del
  almacén. Functionality sigue `stores`. Sin Index global
  de huecos de la company.
- Desde la fila de una zona, en el Edit del almacén, abrir
  los huecos de esa zona (Luis).
- Listar los huecos de esa zona.
- Alta por tramos según la plantilla de la zona: código de
  zona fijo + un campo por segmento. El servidor compone el
  código completo (p. ej. `PCK-A-03-02-B`) y valida
  plantilla y unicidad.
- El código completo sigue siendo único en el almacén,
  también respecto de huecos eliminados: no se recicla.
- Status Active/Inactive. Un hueco Inactive conserva su
  código.
- Este corte SHALL NOT borrar huecos.
- Permisos de edición del almacén padre. URIs bajo `/admin`
  (R-URL-01).
- R-TEN-05 en listado y mutaciones.
NonGoals:
- Borrar huecos.
- Generador por rangos / asistente (oleada 4).
- Borrar zonas; apagar mapa; ciclo de vida amplio (oleada 5).
- Canvas / plano (oleada 13).
- Stock, kardex, consolidado, reservas, lotes, nº de serie.
- Functionality propia del mapa.
- Tab Huecos del almacén e Index global de huecos.
- Alta por código completo en texto libre (Luis: por tramos).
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
  Contrato y zonas UI archivados.
- Hoy: `StoreBin` persiste `code` sin `status`;
  `CreateStoreBin` existe sin HTTP; rutas de zonas sin
  bins; tab Zonas sin drill a huecos. Purpose de
  `inventory-store-zones`: «sin CRUD de huecos».
- Luis: huecos desde la fila de la zona; alta por tramos.
- Recorte cerrado: desactivar y no borrar. Luis: ok.
- El plan de oleada 3 pide CRUD, listado/árbol, ServerTable
  + ficha. El recorte plausible listaba «editar código».
  El recorte que Luis confirmó no mencionó edición ni
  ficha. 10 SHALL NOT inventar edición de código ni
  página Show: si las incluye, A/B y decide Luis.
- Explore propuso dejar fuera cambiar un hueco de zona.
  Luis no lo contradijo; no está en el recorte cerrado.
- El debate de tramos usó segmentos de plantilla
  (aisle / rack / level / slot) y zona fija al entrar
  desde su fila.
- `store_bins.code` ya es string(84) tras el contrato.
- El hueco hoy no tiene `status`. El recorte pide
  Active/Inactive; 10 cierra la persistencia.
- Listado: el recorte cerrado dijo «listar»; ServerTable
  estaba en el plan y en el recorte plausible. 10 elige
  el kit de listados del ERP, sin Index global.
- Rutas anidadas exactas: no cerradas; deben vivir bajo
  `/admin/stocks/stores/{store}` y R-URL-01.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01, Module `stocks`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Huecos desde la fila de la zona
Desde el listado de zonas del Edit de un almacén, un actor
autorizado SHALL poder abrir los huecos de esa zona. SHALL
NOT haber Index de huecos de toda la company ni un tab
Huecos del almacén en este corte. Las URIs SHALL cumplir
R-URL-01.

#### Scenario: Abrir huecos de una zona
- **WHEN** un actor autorizado actúa sobre la fila de una
  zona
- **THEN** ve el listado de huecos de esa zona

#### Scenario: Huecos de otra zona o almacén
- **WHEN** se listan o mutan huecos de una zona
- **THEN** solo aplican huecos de esa zona, de ese almacén
  y de la company de sesión (R-TEN-05)

### Requirement: Alta de hueco por tramos
En una zona de un almacén con mapa, el sistema SHALL
permitir crear un hueco informando un tramo por cada
segmento de la plantilla. El código de zona SHALL ir fijo.
El servidor SHALL componer el código completo y SHALL
rechazar tramos o códigos que no cumplan la plantilla o
la unicidad del almacén.

#### Scenario: Alta picking fino
- **WHEN** un actor autorizado crea un hueco en zona `PCK`
  con plantilla pasillo, estantería, nivel y hueco e
  informa `A`, `03`, `02`, `B`
- **THEN** queda persistido el hueco `PCK-A-03-02-B`

#### Scenario: Tramos incompletos
- **WHEN** falta un tramo exigido por la plantilla
- **THEN** la operación se rechaza

#### Scenario: Código duplicado
- **WHEN** el código compuesto ya existe en el almacén
- **THEN** la operación se rechaza

### Requirement: Status Active e Inactive del hueco
El hueco SHALL tener status Active o Inactive. Un actor
autorizado SHALL poder activar o desactivar un hueco.
Desactivar SHALL NOT liberar ni reciclar el código.

#### Scenario: Desactivar conserva código
- **WHEN** se desactiva un hueco
- **THEN** queda Inactive y su código sigue ocupado en el
  almacén

### Requirement: Sin baja de hueco en este corte
Este corte SHALL NOT permitir borrar huecos.

#### Scenario: Sin acción borrar
- **WHEN** un actor abre el listado de huecos de una zona
- **THEN** no hay acción de borrar hueco

### Requirement: Acceso HTTP de huecos bajo stocks
Las rutas de huecos SHALL vivir bajo `/admin/stocks/stores/{store}`
y el gate del Module `stocks`. Sin permiso de edición del
almacén SHALL responder 403. Un almacén o zona de otra
company SHALL NOT ser operable (R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza el alta
  de hueco
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas de huecos no son usables

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del
mapa (`has_map`, zona, hueco, unicidad, tenant). La UI de
zonas SHALL vivir en `inventory-store-zones`. La UI de
huecos SHALL vivir en `inventory-store-bins`. SHALL NOT
exponer generador, canvas, kardex ni movimientos. SHALL
NOT añadir Functionality de menú.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks
- **THEN** no hay generador, kardex ni canvas

### Requirement: Fuera de alcance de este corte
Este capability SHALL NOT gestionar stock, kardex,
reservas, lotes, vínculo almacén↔producto, código,
teléfono, fax, observaciones ni flags v1 (`sale_store`,
`calculate_stock`, `modify_cost_price`, clave de reruns).
SHALL NOT migrar datos v1. El CRUD de almacenes SHALL NOT
ofrecer canvas. El contrato persistible del mapa vive en
`inventory-store-map-contract`. Las zonas viven en
`inventory-store-zones`. Los huecos en UI viven en
`inventory-store-bins`. Create de almacén SHALL NOT
mostrar el mapa. Edit SHALL ofrecer el tab Zonas.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este
  corte
- **THEN** no hay kardex, canvas, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas
  ni huecos
