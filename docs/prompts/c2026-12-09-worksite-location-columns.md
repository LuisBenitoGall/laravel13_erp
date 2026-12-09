<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-worksite-location-columns
Rule: 10-architecture
Summary: En la ServerTable de direcciones de centros de coste, sustituir
  la columna agrupada `address_label` por cinco columnas filtrables
  (dirección, CP, población, provincia, país), en Edit sesión y en
  ficha Cliente/Proveedor (mismo panel).
Goals:
- Sustituir la columna única que agrupa dirección + CP + población +
  provincia + país por **cinco columnas**: Dirección, **CP**,
  Población, Provincia, País.
- Cada una de esas cinco columnas SHALL tener filtro (header filter).
- Label de la columna de código postal = **CP** (abreviado).
- Alcance: tabla de **direcciones** (`WorksiteLocation`) del Edit
  `/admin/companies/worksites/{id}` (tab Direcciones) **y** del
  drill-down en tab Centros de coste de Cliente/Proveedor — mismo
  `WorksiteLocationsPanel` compartido.
- Backend table (sesión + nested comercial): exponer/filtrar por los
  campos sueltos; población/provincia/país vía relación (nombres).
- Mantener el resto de columnas ya presentes que no son el agrupado
  (p. ej. fecha de alta, principal).
NonGoals:
- Cambiar columnas del Index de Worksites (name / billing_center /
  status).
- Cambiar el formulario/modal de alta-edición de location.
- Selects geo en filtros (filtros string/like por columna, salvo que
  10 documente otra necesidad técnica).
- Pricing, sedes, authz.
Skills:
- openspec-propose
- (ServerTable / WorksiteLocation filters — 10 completa)
Notes:
- Origen: `/opsx-explore`. Luis: separar la columna agrupada en 5 con
  filtro cada una; sesión + clientes/proveedores.
- Clarificación explore: no es el Index de CC sino la tabla de
  **direcciones** del CC; un solo panel cubre ambos circuitos.
- Resource ya expone `address`, `cp`, `town_name`, `province_name`,
  `country_name`; hoy la UI usa `address_label`.
- Tests actuales asertan `address_label` en table JSON → actualizar.
- Destino de `address_label` en Resource (mantener/retirar): 10 decide.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

<!-- Ninguno puramente nuevo de dominio; el cambio es de presentación
     del listado. 10 puede modelarlo como MODIFIED de worksite-locations. -->


## MODIFIED Requirements

### Requirement: Tab Direcciones con ServerTable y mass actions
El listado de locations (Edit sesión y drill-down comercial que
reutilice el mismo panel) SHALL mostrar columnas separadas de
dirección, CP, población, provincia y país, cada una con filtro.
SHALL NOT usar una única columna `address_label` como presentación
principal de esos datos.

#### Scenario: Cinco columnas filtrables
- **WHEN** un actor abre la tabla de direcciones de un CC
- **THEN** ve columnas Dirección, CP, Población, Provincia y País,
  cada una con filtro de cabecera

#### Scenario: Mismo layout en ficha CP
- **WHEN** un actor abre el drill-down de direcciones en el tab
  Centros de coste de Cliente o Proveedor
- **THEN** ve el mismo desglose de columnas y filtros
