<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-commercial-link-codes
Rule: 10-architecture
Summary: Códigos de cliente y de proveedor en la relación
  `customer_providers` (no en `companies`), con patrones NumberingPattern
  (`doc_type` customer/provider), códigos legacy XOR, resolución
  code→legacy→company id, y dos CRUD de patrones bajo Empresas.
Goals:
- Modelar en `customer_providers` los códigos bilaterales de la relación:
  el **cliente** de la fila fija el código de **proveedor** (y su legado /
  patrón); el **proveedor** de la fila fija el código de **cliente** (y su
  legado / patrón). La tabla es relación compartida, no maestro de una
  sola company.
- Campos (naming orientativo acordado): `customer_code`, `provider_code`,
  `customer_numbering_pattern_id`, `provider_numbering_pattern_id`,
  `legacy_customer_code`, `legacy_provider_code`.
- Política XOR por lado: nuevo **o** legacy **o** ninguno; nunca ambos.
- Resolución de visualización/búsqueda por lado:
  `code ?? legacy ?? customer_id|provider_id` (id de la **Company** del
  polo, nunca el id de la fila CP). Referenciar cliente/proveedor = la
  parte, no la relación.
- Misma formulación de motor que productos: `NumberingPattern` +
  `NumberingService`; ampliar `doc_type` con customer y provider.
- Asignación del código **nuevo** en **Edit → tab General** (no Create,
  no tab «Códigos»), vía patrón Active; emitido = RO con reset explícito
  (`clear_own_code`); XOR con legacy; sin código manual suelto.
- Unicidad por tenant emisor: códigos `provider_*` únicos entre filas
  con ese `customer_id`; `customer_*` únicos entre filas con ese
  `provider_id` (igual para legacy).
- UI Edit Cliente / Proveedor: solo **tu mitad** del circuito (Mis
  clientes → `customer_*`; Mis proveedores → `provider_*`). Proveedor y
  cliente son entornos distintos: no mezclar el código de la otra mitad
  en el mismo formulario.
- Dos CRUD distintos de patrones bajo Empresas (ubicación acordada):
  patrones de clientes y patrones de proveedores (similares, separados).
- Nota de diseño futuro (NonGoal de implementación): cuentas contables
  podrán marcar “usar sufijo como código CP → no aplicar patrones”; el
  valor iría a `legacy_*` (caso Viuda Vila 4300000399 → 000399).
NonGoals:
- Implementar la configuración contable / flag “sufijo = código CP”.
- Cambiar semántica b2b/b2c en este change (siguen por circuito al alta;
  no son excluyentes; el proveedor podrá cambiarlos en madurez — fuera
  de alcance aquí salvo no romper lo existente).
- Regenerar el código emitido in-place (sí hay reset explícito que
  limpia y permite elegir de nuevo).
- Poner códigos en `companies`.
- Copiar códigos entre la fila directa y la inversa del checkbox
  “también como…” (dos contratos distintos).
Skills:
- openspec-propose
- tenancy-rbac
- v1-reference (codificación / cuenta contable como contexto futuro)
- (NumberingPattern / NumberingService — 10 completa)
Notes:
- Origen: `/opsx-explore` post clientes-proveedores; analogía productos
  (`ref` + patrón) pero **XOR** nuevo/legado ≠ coexistencia `ref`+`manual_ref`.
- Filas duales del checkbox inverso: cada fila tiene sus mitades; no
  sincronizar códigos entre sentidos.
- Naming: `legacy_*` (no `old_*`).
- b2b/b2c: pueden ser ambos true (ej. Amazon Standard + Business mismo
  NIF); no aplicar XOR a esos flags.
- Glosario / Admin.md / module-map: 10 actualiza términos de códigos CP
  y Functionalities de patrones.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Códigos bilaterales en customer_providers
El sistema SHALL persistir en `customer_providers` códigos de cliente y
de proveedor (nuevo + legacy + FK de patrón por lado), sin almacenarlos
en `companies`. Por lado SHALL aplicarse XOR entre código nuevo y
legacy. La resolución efectiva SHALL ser código nuevo, si no legacy, si
no el `customer_id` o `provider_id` del polo.

#### Scenario: Código vive en la relación
- **WHEN** ACME identifica a PROVEX como proveedor
- **THEN** el código de proveedor se guarda en la fila CP, no en la
  Company PROVEX

#### Scenario: XOR nuevo y legacy
- **WHEN** un lado ya tiene código nuevo
- **THEN** no puede persistirse a la vez el legacy de ese mismo lado (y
  a la inversa)

#### Scenario: Resolución de visualización
- **WHEN** se muestra o busca el código efectivo de un polo
- **THEN** se usa nuevo, si falta legacy, si falta el id de Company del
  polo

### Requirement: Emisión por NumberingPattern en Edit
El código nuevo de cada lado SHALL emitirse en Edit vía
`NumberingService` y un `NumberingPattern` Active del `doc_type`
customer o provider de la company emisora. Create del vínculo SHALL NOT
exigir ni asignar esos códigos. Un código emitido SHALL mostrarse RO con
reset explícito (`clear_own_code`); no regenerar in-place.

#### Scenario: Asignación en Edit General
- **WHEN** en tab General del circuito se elige un patrón Active y aún
  no hay código emitido ni legacy en ese lado
- **THEN** se persisten el código formateado y la FK al patrón

#### Scenario: Reset tras emisión
- **WHEN** el lado ya tiene código con FK de patrón y el actor lo
  elimina/resetea
- **THEN** se anulan código y FK y vuelve el selector (si no hay legacy)

### Requirement: Solo el lado propio del circuito
En Mis clientes se edita solo customer_*; en Mis proveedores solo
provider_*. SHALL NOT mezclar la mitad ajena en el mismo formulario
(ficha cliente ≠ ficha proveedor).

#### Scenario: Proveedor no edita código de cliente
- **WHEN** el actor está en Edit proveedor
- **THEN** no ve ni muta customer_*

### Requirement: Dos CRUD de patrones bajo Empresas
El sistema SHALL exponer CRUD separados de patrones de numeración para
`doc_type` customer y provider bajo el menú Empresas, reutilizando el
motor NumberingPattern / NumberingService.

#### Scenario: Patrones aislados por tipo
- **WHEN** un actor gestiona patrones de clientes
- **THEN** solo opera sobre patrones `doc_type=customer` de su company
  (ídem providers)


## MODIFIED Requirements

<!-- 10 enlaza numbering-patterns (nuevos doc_type), customer-pricing-defaults /
     providers (Edit códigos), glosario. -->
