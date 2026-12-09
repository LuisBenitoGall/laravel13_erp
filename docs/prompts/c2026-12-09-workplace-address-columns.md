<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-workplace-address-columns
Rule: 10-architecture
Summary: En la ServerTable de centros de trabajo (sesión y tab CP
  Cliente/Proveedor), exponer dirección, CP, población, provincia y
  país como columnas separadas con filtro like/string cada una
  (espejo del change de columnas de direcciones de CC).
Goals:
- En Index `/admin/companies/workplaces` y en el tab Centros de trabajo
  de Edit Cliente/Proveedor, mostrar columnas geo separadas:
  **Dirección**, **CP**, **Población**, **Provincia**, **País**.
- Cada una de esas cinco columnas SHALL tener filtro header
  string/like.
- Label del código postal = **CP** (abreviado), no el título largo.
- Alcance: ambas superficies (sesión + ficha CP); alinear columnas
  entre `Workplaces/Index` y `CommercialLinkWorkplacesPanel`.
- Backend table (sesión + nested comercial): filterables/sortables
  sobre `address`, `cp`, `town_name`, `province_name`, `country_name`
  (joins/whereHas para geo). Resource ya expone esos campos.
- Mantener el resto de columnas de listado ya presentes (nombre,
  principal, estado).
NonGoals:
- Cambiar formulario/modal Create-Edit de Workplace.
- Selects geo en filtros (string/like).
- Direcciones de Worksite (ya change propio).
- Authz / tutela.
Skills:
- openspec-propose
- (ServerTable / Workplace filters — 10 completa)
Notes:
- Origen: mensaje tras archive; Luis: mismo criterio que columnas de
  direcciones de CC; sesión
  `/admin/companies/workplaces` + tab CP clientes/proveedores.
- Hoy Index/panel CP muestran nombre + población + CP (label largo) +
  principal + estado; faltan dirección, provincia, país como columnas
  filtrables (no hay `address_label` compuesto como en locations).
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.
- Nota archive: `c2026-12-09-commercial-link-user-contacts` ya estaba
  en `openspec/changes/archive/2026-12-09-...` (nada que archivar).


## ADDED Requirements

<!-- Presentación de listado; 10 puede modelar como MODIFIED workplaces
     + commercial-link-workplaces. -->


## MODIFIED Requirements

### Requirement: Listado Workplace con columnas geo separadas
El Index de workplaces de sesión y el ServerTable del tab Centros de
trabajo en ficha CP SHALL mostrar columnas Dirección, CP, Población,
Provincia y País, cada una con filtro like/string. SHALL mantener
nombre, principal y estado.

#### Scenario: Cinco columnas filtrables en Index sesión
- **WHEN** un actor abre `/admin/companies/workplaces`
- **THEN** ve Dirección, CP, Población, Provincia y País con filtro
  cada una

#### Scenario: Mismo layout en ficha CP
- **WHEN** un actor abre el tab Centros de trabajo en Edit Cliente o
  Proveedor
- **THEN** ve el mismo desglose de columnas geo y filtros
