<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-07-pricing-worksite-defaults
Rule: 10-architecture
Summary: Fase 2 del motor de precios de venta — defaults de modalidad y valores
    10|  en Worksite/CC (centro de coste / obra), heredando o sustituyendo los del
  cliente según disponibilidad de valores.
Goals:
- Mantener la modalidad del cliente como referencia: los Worksites/CC aplican
  el mismo modo (none|discount|margin) que el cliente por defecto.
- Si un Worksite/CC no tiene “modalidad/valores definidos” (estado unset),
  se aplica la modalidad/valores definidos en el cliente.
- Si el cliente tampoco tiene modalidad definida (cliente en none),
  el resultado efectivo usa PVP.
- Si un Worksite/CC sí tiene valores definidos en el modo vigente del cliente:
  - en modo discount: ese Worksite sustituye los descuentos de ficha del cliente
    por sus propios porcentajes (puede tener varios descuentos, en lista ordenada).
  - en modo margin: ese Worksite sustituye el margen de ficha del cliente por su
    propio margen único.
- Cambio de radio (modalidad) en el cliente: implica reset seguro de los valores
  de sus Worksites (quedan en estado unset o equivalentes) para que hereden el
  nuevo modo; los pedidos existentes no se afectan.
- Al cerrar Fase 2: ejecutar tests combinados Fase 1 + Fase 2 (compatibilidad).
NonGoals:
- Precio pactado producto×cliente×CC (Fase 3).
- Motor resolutivo completo para pedidos ni snapshot en documentos (Fase 4–5).
- Descuentos o márgenes nuevos en pedido (ya quedan como Fase 5 según roadmap).
- Cambios en Capa 0 `ProductPrice`.
- UI de pedido/lineas.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
- v1-reference
Notes:
- Origen: debate posterior a Fase 1 (defaults en CustomerProvider) y renombre
  de FKs en `customer_providers`.
- Definición cerrada (Fase 2) sobre fallback:
  - CC sin valores definidos => hereda modalidad/valores del cliente.
  - Cliente en none => PVP (sin % ni margen).
- Invariantes ya cerrados desde explore (documentar y respetar):
  - Ficha ≠ documento.
  - Cliente↔CC: en Fase 2, el CC sustituye solo cuando tiene valores definidos;
    si no, hereda.
  - Pedidos previos no se modifican cuando cambia configuración de ficha.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva. No implementar.

## ADDED Requirements

### Requirement: Worksite/CC aplica herencia y fallback de modalidad
Cuando el cliente tiene una modalidad de precio por defecto (none|discount|margin),
el Worksite/CC aplica:
- si el Worksite/CC no tiene valores de modalidad definidos (unset),
  se aplica la modalidad y valores definidos del cliente;
- si el cliente está en none,
  el modo efectivo es none (PVP).

#### Scenario: CC unset hereda discount del cliente
- **WHEN** el cliente está en modo `discount` y un Worksite/CC está en unset
- **THEN** el Worksite/CC usa la lista de descuentos del cliente

#### Scenario: CC unset hereda margin del cliente
- **WHEN** el cliente está en modo `margin` y un Worksite/CC está en unset
- **THEN** el Worksite/CC usa el margen del cliente

#### Scenario: Cliente none => PVP aunque CC exista
- **WHEN** el cliente está en modo `none`
- **THEN** un Worksite/CC sin valores definidos aplica PVP (sin % ni margen)

### Requirement: Worksite/CC sustituye solo cuando tiene valores definidos
Cuando el cliente está en `discount`, `margin` (no none), y el Worksite/CC tiene
valores definidos para ese modo:
- en modo `discount`, esos valores sustituyen la lista de descuentos del cliente;
- en modo `margin`, esos valores sustituyen el margen del cliente.

#### Scenario: Sustitución discount
- **WHEN** el cliente está en `discount` con una lista de % y un Worksite/CC define
  su propia lista de % ordenada
- **THEN** la lista de Worksite/CC se usa en lugar de la lista del cliente

#### Scenario: Sustitución margin
- **WHEN** el cliente está en `margin` con un margen % y un Worksite/CC define su
  propio margen único
- **THEN** el margen del Worksite/CC se usa en lugar del margen del cliente

### Requirement: Cambio de modalidad en cliente resetea Worksites
Si se cambia la modalidad (radio) del cliente y se guarda:
- sus Worksites/CC quedan en estado unset/uneditable respecto a los valores de ficha,
  de modo que en usos futuros hereden el nuevo modo del cliente;
- los pedidos existentes no se ven afectados.

#### Scenario: Reset al cambiar discount->margin
- **WHEN** un cliente pasa de `discount` a `margin` y guarda
- **THEN** sus Worksites se resetean para heredar `margin`

#### Scenario: No afecta pedidos previos
- **WHEN** existen pedidos ya creados antes del cambio de modalidad del cliente
- **THEN** esos pedidos no cambian precios ya congelados

## MODIFIED Requirements

### Requirement: Roadmap e invariantes de precios documentados
La documentación existente actualiza el roadmap para reflejar que:
- Fase 1 está hecha,
- Fase 2 se implementa (Worksite defaults + herencia/sustitución),
- Fase 3–5 siguen pendientes,
y se mantiene el contrato de invariantes de resolución.

#### Scenario: Docs tras Fase 2
- **WHEN** se consultan las docs de precios/tarifas tras el change
- **THEN** Fase 2 aparece hecha y Fase 3–5 + invariantes quedan pendientes/contrato

