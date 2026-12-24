<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-23-inventory-store-bin-expand
Rule: 10-architecture
Summary: Oleada 5 del mapa: ampliar huecos de una zona con
  un segundo CTA. Mismos rangos con ancho. Se saltan los
  códigos que ya existen y se crean solo los que faltan.
  Si no falta ninguno, es error. Generar de la 4 no cambia.
Goals:
- En la página de huecos de una zona, un segundo CTA
  **Ampliar** en la barra superior, junto a Añadir y
  Generar (Luis). Functionality sigue `stores`.
- Mismos rangos con ancho que la oleada 4.
- Los códigos de la tanda que ya existen en el almacén
  (Active, Inactive o eliminado) se saltan. Se crean solo
  los que faltan.
- Si todos los códigos del rango ya existen, la operación
  es error: cero nuevos no vale (Luis).
- Generar de la oleada 4 sigue abortando si hay choque.
- Permisos de edición del almacén padre. URIs bajo `/admin`
  (R-URL-01). R-TEN-05.
NonGoals:
- Cambiar la regla de choque de Generar (oleada 4).
- Borrar zonas o huecos (Luis: fuera).
- Apagar el mapa (Luis: fuera).
- Editar código de hueco.
- Stock, kardex, consolidado, reservas, lotes de producto,
  nº de serie.
- Canvas / plano (oleada 13).
- Functionality propia del mapa.
- Tab Huecos del almacén e Index global de huecos.
- Reabrir alta a mano ni rangos de la 4.
Skills:
- openspec-propose
- tenancy-rbac
- inertia-react-development
- form-layout-polish
- laravel-best-practices
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-23. Plan:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
- Hoy: Generar aborta si un código existe; no hay Ampliar.
  Añadir zona, Inactive y no reciclar ya existen.
  Inactivar «hueco vacío» de verdad espera al stock
  (oleada 6+).
- Luis: segundo CTA; cero nuevos = error; borrar y apagar
  mapa fuera.
- Preview de Ampliar (nuevos vs ya existentes): estaba en
  el recorte plausible; el recorte cerrado no lo restó.
  10 no lo omite sin A/B: la 4 exige preview.
- Tope 2000 de la 4: no reabierto. 10 lo aplica a Ampliar
  salvo A/B.
- Persistencia Active: continuidad del alta y de Generar.
- El change `c2026-12-23-inventory-store-bin-generator`
  seguía en `openspec list` al redactar; archivar antes
  de apply de la 5.
- Kernel: CurrentCompany, R-TEN-05, R-URL-01, Module `stocks`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Ampliar huecos desde la página de la zona
En la página de huecos de una zona, un actor autorizado
SHALL poder ampliar huecos de esa zona. El CTA Ampliar
SHALL estar en la barra superior, distinto de Generar.
SHALL NOT ampliar huecos de otra zona ni de otro almacén.
Las URIs SHALL cumplir R-URL-01.

#### Scenario: CTA Ampliar arriba
- **WHEN** un actor autorizado abre los huecos de una zona
- **THEN** ve el CTA Ampliar en la barra superior

#### Scenario: Ampliación de otra zona
- **WHEN** se amplía en una zona
- **THEN** solo se crean huecos de esa zona, de ese
  almacén y de la company de sesión (R-TEN-05)

### Requirement: Ampliar salta códigos existentes
Ampliar SHALL usar rangos con ancho por tramo. SHALL
omitir los códigos de la tanda que ya existan en el
almacén, incluidos Inactive y eliminados. SHALL crear
solo los códigos libres. SHALL NOT modificar ni reciclar
los huecos existentes.

#### Scenario: Alargar pasillo
- **WHEN** la zona `PCK` ya tiene pasillos `A–C` y se
  amplía a `A–D` con el resto de rangos iguales
- **THEN** se crean solo los huecos del pasillo `D`

#### Scenario: No pisa Inactive
- **WHEN** un código de la tanda existe Inactive
- **THEN** ese hueco no se reactiva ni se duplica

### Requirement: Cero huecos nuevos es error
Si todos los códigos de la tanda de Ampliar ya existen
en el almacén, el sistema SHALL rechazar la operación y
SHALL NOT persistir nada.

#### Scenario: Rango ya cubierto
- **WHEN** se amplía un rango cuyos códigos ya existen
  todos
- **THEN** la operación se rechaza y no hay huecos nuevos

### Requirement: Acceso HTTP de ampliar bajo stocks
Las rutas de Ampliar SHALL vivir bajo
`/admin/stocks/stores/{store}/zones/{zone}` y el gate del
Module `stocks`. Sin permiso de edición del almacén SHALL
responder 403. Un almacén o zona de otra company SHALL NOT
ser operable (R-TEN-05).

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de edición fuerza Ampliar
- **THEN** recibe 403

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas de Ampliar no son usables

## MODIFIED Requirements

### Requirement: Contrato sin UI de mapa ni stock
Este capability permanece como contrato persistible del
mapa (`has_map`, zona, hueco, unicidad, tenant, status del
hueco). La UI de zonas SHALL vivir en
`inventory-store-zones`. La UI de huecos SHALL vivir en
`inventory-store-bins`. El generador SHALL vivir en
`inventory-store-bin-generator`. Ampliar SHALL vivir en
`inventory-store-bin-expand`. SHALL NOT exponer canvas,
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
`inventory-store-bin-generator`. Ampliar vive en
`inventory-store-bin-expand`. Create de almacén SHALL NOT
mostrar el mapa. Edit SHALL ofrecer el tab Zonas.

#### Scenario: Sin stock ni flags
- **WHEN** se revisan rutas y UI de almacenes de este
  corte
- **THEN** no hay kardex, canvas, código ni flags v1

#### Scenario: Create y Edit sin mapa
- **WHEN** un actor abre Create de un almacén
- **THEN** no ve control para encender el mapa ni zonas
  ni huecos
