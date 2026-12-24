<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-22-inventory-store-map-contract
Rule: 10-architecture
Summary: Oleada 1 del mapa de ubicaciones: contrato persistible
  (opt-in por almacén, zona con plantilla propia, hueco con
  código único en el almacén). Sin UI de negocio del mapa, sin
  generador, sin stock y sin canvas.
Goals:
- Dejar persistible el contrato del mapa interno del almacén,
  dominio Inventory, company de sesión (R-TEN-05).
- El mapa es opt-in por almacén. Un almacén sin mapa sigue
  siendo un saco; no se le crean zonas ni huecos por defecto.
- Un almacén con mapa podrá tener N zonas. Cada zona tendrá su
  propia plantilla (el debate aceptó picking fino y campa
  gruesa en el mismo almacén). En este corte no hay alta/edición
  de zonas en UI.
- El hueco es el sitio nombrado. Identidad = código completo de
  la ruta, no el último tramo. Ejemplo debatido:
  `PCK-A-03-02-B`. El código nombra el sitio; no lleva
  producto, lote ni ocupación.
- Unicidad del código completo del hueco dentro del almacén.
  Dos almacenes de la misma company pueden repetir el mismo
  código de hueco.
- Unicidad del código de zona dentro del almacén.
- Nombres de trabajo del debate: zona / hueco. No usar
  `Location` a secas (`WorksiteLocation` ya es dirección de
  obra). 10 valida nombres contra glosario (`StoreZone` /
  `StoreBin` fueron nombres de trabajo, no regla cerrada) y
  los añade al glosario antes de usarlos en código.
- Factories y tests de invariantes: tenant, opt-in, unicidad.
- R-URL-01: si este corte expone alguna URI autenticada, bajo
  `/admin`.
NonGoals:
- UI de negocio del mapa: Index, Create, Edit, árbol, ServerTable
  de zonas o huecos (oleadas 2 y 3).
- Asistente, formulario de rangos, generador masivo (oleada 4).
- Ampliar, inactivar, ciclo de vida operativo (oleada 5).
- Canvas / plano del espacio / dibujar el edificio (oleada 13;
  el edificio quedó fuera).
- Stock, kardex, consolidado, reservas, movimientos, lotes,
  nº de serie (oleadas 6–9).
- Atributos de hueco: calibre, capacidad, picking/reserva
  (oleada 10).
- Rutas de picking (oleada 14).
- Functionality nueva de menú: el debate no la cerró; no
  inventarla en este corte de contrato.
- Código, teléfono y flags v1 del almacén (siguen aplazados).
- Reabrir featured, tipología, cubicaje, flags de producto,
  pricing, Premium.
- Migración de datos v1 (v1 no tenía mapa de ubicaciones).
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
Notes:
- Origen: `/opsx-explore`. Debate 2026-12-22. Plan de oleadas:
  `docs/prompts/c2026-12-22-inventory-store-map-oleadas.md`.
  Luis: sistema estable y fiable aunque se tarde más. Empezar
  por la oleada 1.
- Tras `c2026-12-22-stocks-stores` (CRUD Store archivado) y
  flags de producto. Spec vigente `inventory-stores`: este
  corte de almacenes NO gestiona ubicaciones internas; este
  change abre el contrato, no el CRUD del mapa.
- Prioridad de producto: stock en un hueco. Eso exige huecos
  nombrados, sistemáticos, mantenibles, lógicos y sin
  repeticiones. El stock llega en oleadas posteriores; el
  kardex nacerá ya con almacén + hueco (oleada 6).
- Plantilla distinta por zona: aceptado. En oleada 1 solo
  queda en el contrato; la UI de plantillas es oleada 2.
- Prefijo corto de almacén en etiqueta: no este corte. v2 no
  tiene `code` de almacén.
- Functionality propia vs ir dentro de Almacenes: no cerrado.
  Este corte no añade ítem de menú.
- v1: `Stock.store_id`; sin ubicaciones internas. Referencia
  solo lectura: `C:\laragon\www\laravel8_erp_viudavila`.
- Kernel: Company tenant, `BelongsToCompany`, CurrentCompany,
  R-TEN-05, R-URL-01, Module `stocks` Optional ya existente.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.

## ADDED Requirements

### Requirement: Mapa opt-in por almacén
El sistema SHALL permitir que un almacén tenga mapa interno de
ubicaciones o no lo tenga. Un almacén sin mapa SHALL seguir
pudiendo existir solo con los datos ya vigentes de `Store`.
SHALL NOT crear zonas ni huecos por defecto al crear un almacén.

#### Scenario: Alta de almacén sin mapa
- **WHEN** un actor autorizado crea un almacén con nombre y tipo
- **THEN** el almacén existe sin zonas ni huecos

#### Scenario: Tenant del mapa
- **WHEN** se persiste zona o hueco de un almacén
- **THEN** solo aplica a la company de sesión (R-TEN-05)

### Requirement: Zona con plantilla propia
En un almacén con mapa, el sistema SHALL persistir zonas. Cada
zona SHALL poder tener su propia plantilla de nomenclatura,
distinta de otra zona del mismo almacén. El código de zona
SHALL ser único dentro del almacén.

#### Scenario: Dos zonas, dos plantillas
- **WHEN** un almacén con mapa tiene una zona de picking y una
  zona de campa
- **THEN** cada zona conserva su propia plantilla

#### Scenario: Código de zona repetido
- **WHEN** se intenta persistir en el mismo almacén dos zonas
  con el mismo código
- **THEN** la operación se rechaza

### Requirement: Hueco nombrado y único en el almacén
El sistema SHALL persistir huecos como sitio nombrado del mapa.
La identidad del hueco SHALL ser el código completo de su ruta.
Ese código SHALL ser único dentro del almacén. El código SHALL
NOT incluir producto, lote ni ocupación. El mismo código de
hueco MAY repetirse en otro almacén de la misma company.

#### Scenario: Código completo único
- **WHEN** se intenta persistir en el mismo almacén dos huecos
  con el mismo código completo
- **THEN** la operación se rechaza

#### Scenario: Mismo código en otro almacén
- **WHEN** dos almacenes de la misma company tienen un hueco
  con el mismo código completo
- **THEN** ambos pueden persistir

#### Scenario: Aislamiento cruzado
- **WHEN** un actor intenta persistir o leer zona o hueco de
  un almacén de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Contrato sin UI de mapa ni stock
Este corte SHALL persistir el contrato y SHALL cubrirlo con
factories y tests. SHALL NOT exponer CRUD de zonas o huecos,
generador, canvas, kardex ni movimientos de stock.

#### Scenario: Sin pantallas de mapa
- **WHEN** se revisan rutas y UI de Stocks de este corte
- **THEN** no hay Index ni formularios de zonas o huecos, ni
  kardex, ni canvas

## MODIFIED Requirements

### Requirement: Fuera de alcance de este corte
El capability `inventory-stores` deja de afirmar que el sistema
en conjunto no gestiona ubicaciones internas: el contrato del
mapa nace en `inventory-store-map-contract`. El CRUD de
almacenes SHALL seguir sin stock, kardex, reservas, lotes,
vínculo almacén↔producto, código, teléfono, fax, observaciones
ni flags v1. SHALL NOT migrar datos v1. El CRUD de almacenes
SHALL NOT ofrecer aún el mapa en su UI.

#### Scenario: CRUD de almacenes sin mapa en UI
- **WHEN** se revisan Index, Create y Edit de almacenes
- **THEN** no hay kardex ni pantallas de mapa, código ni flags
  v1
