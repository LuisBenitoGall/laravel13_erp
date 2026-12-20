## Purpose

Maestro de centros de coste (`Worksite`) perteneciente a la Company de
sesión: identidad mínima, aislamiento tenant y CRUD con menú bajo
Empresas, distinto de Workplace y sin tarifas en ficha. Label UI:
«Centros de coste» (código `Worksite` / `worksites`).

## Requirements

### Requirement: Maestro Worksite perteneciente a Company
El sistema SHALL persistir centros de coste en `worksites` con
`company_id` como único ancla de pertenencia, más `name`, `slug`,
`billing_center`, `status` y soft delete. SHALL NOT almacenar
`customer_provider_id`, `provider_id` ni columnas de discount/margin.

#### Scenario: Pertenencia a la company de sesión
- **WHEN** un actor crea un Worksite en la company de sesión
- **THEN** la fila queda con ese `company_id` y es visible solo en el
  perímetro de esa company (R-TEN-05)

#### Scenario: Sin FK a customer_providers ni rates
- **WHEN** se inspecciona el esquema de `worksites`
- **THEN** no existe `customer_provider_id` ni columnas de
  discount/margin de ficha

### Requirement: Slug único por company
Cada Worksite SHALL tener `slug` único por `company_id` considerando
filas soft-deleted (mismo criterio que Workplace). El alta SHALL
generar el slug a partir del nombre.

#### Scenario: Colisión de slug
- **WHEN** ya existe un Worksite (activo o soft-deleted) con el mismo
  slug en la company
- **THEN** el alta/edición genera o exige un slug distinto sin chocar

### Requirement: billing_center informativo
El campo `billing_center` SHALL ser boolean (default false). En este
capability SHALL NOT imponerse unicidad de un único billing center por
company.

#### Scenario: Varios marcados
- **WHEN** dos Worksites Active de la misma company tienen
  `billing_center` true
- **THEN** ambas filas son válidas

### Requirement: CRUD Worksite con ServerTable
El sistema SHALL exponer CRUD Inertia bajo `/admin/companies/worksites`
(Index `<ServerTable>`, Create, Edit, soft delete) con Policy y
permisos `worksites.*`. URIs SHALL cumplir R-URL-01.

#### Scenario: Index Tabulator
- **WHEN** un actor con `worksites.view` abre el Index
- **THEN** ve el listado ServerTable de Worksites de su company de
  sesión

#### Scenario: Create Edit Delete
- **WHEN** un actor autorizado crea, edita o elimina un Worksite
- **THEN** la mutación aplica solo a registros de su company de sesión

### Requirement: Menú Centros de coste tras Centros de trabajo
El sistema SHALL registrar/mantener Functionality `worksites` bajo
Module `empresas` y exponer el ítem de menú «Centros de coste» hacia
`/admin/companies/worksites`, colocado **inmediatamente después** de
Centros de trabajo (`workplaces`).

#### Scenario: Orden de menú
- **WHEN** un actor con permiso ve el menú Empresas
- **THEN** el ítem de Centros de coste aparece a continuación del de
  Centros de trabajo

#### Scenario: Entrada usable
- **WHEN** un usuario con `empresas.access` y `worksites.view` obtiene
  el menú
- **THEN** puede abrir el Index de Worksites desde ese ítem

### Requirement: Sin CRUD nested bajo clientes
El sistema SHALL NOT exponer nested bajo la ficha de cliente/proveedor
como sustituto del maestro de sesión ni UI de overrides de tarifa en
obra. SHALL permitir el tab nested declarado en
`commercial-link-worksites` (listado + modal create/edit/status/delete
de Worksites de la Company contraparte, sin pricing).

#### Scenario: Rutas nested retiradas
- **WHEN** se revisan las rutas admin de companies
- **THEN** no quedan rutas nested de maestro/pricing-por-obra bajo
  cliente; sí pueden existir las rutas del tab
  `commercial-link-worksites`

#### Scenario: Rutas nested comerciales permitidas
- **WHEN** se revisan las rutas admin de companies
- **THEN** existen rutas nested
  `customers|{providers}/{cp}/worksites*` del tab comercial

#### Scenario: Sin overrides de tarifa en ficha CP
- **WHEN** un actor abre el tab Centros de coste del CP
- **THEN** no hay UI de rates/discount/margin de obra en ese tab

### Requirement: Aislamiento tenant
Las operaciones sobre Worksite SHALL respetar R-TEN-05 respecto a
`company_id`, **salvo** el circuito declarado en
`commercial-link-worksites` (ficha CP + authz create abierta en
tutelada / ciclo de vida tutora / dueño en cuenta propia; lectura
R-TEN-10 anclada al vínculo).

#### Scenario: Cross-tenant
- **WHEN** un actor intenta acceder a un Worksite de otra company
  fuera del circuito comercial autorizado
- **THEN** no obtiene la fila / la operación no aplica

#### Scenario: Lectura vía ficha CP
- **WHEN** un actor con permisos abre el table nested del tab CP
- **THEN** puede listar Worksites de la Company contraparte aunque no
  sea CurrentCompany

### Requirement: Worksites de Company tutelada o contraparte comercial
El sistema MAY persistir Worksites con `company_id` igual a una Company
tutelada (u otra contraparte comercial). El Index y CRUD bajo
`/admin/companies/worksites` de la sesión SHALL seguir acotados a
CurrentCompany. La gestión en nombre de una tutelada o lectura vía
vínculo comercial SHALL ocurrir por el tab
`commercial-link-worksites`.

#### Scenario: company_id = tutelada
- **WHEN** un actor autorizado crea un CC desde el tab CP de una
  contraparte tutelada
- **THEN** el Worksite queda con `company_id` = id de la tutelada

#### Scenario: Index sesión no lista tuteladas ajenas
- **WHEN** la tutora lista `/admin/companies/worksites` en su sesión
- **THEN** no ve por defecto los CC cuya `company_id` es la tutelada
  (siguen en el tab CP)

### Requirement: Edit Worksite con tab Direcciones operativo
El Edit de Worksite SHALL exponer el tab Direcciones con el listado
CRUD de `worksite_locations` (capability `worksite-locations`). SHALL
NOT mostrar el placeholder de pestaña vacía / próximamente.

#### Scenario: Ya no placeholder
- **WHEN** un actor abre el tab Direcciones tras el change
- **THEN** no ve el mensaje de pestaña vacía; ve el ServerTable de
  direcciones (aunque no haya filas aún)

### Requirement: CTAs de barra en Edit Worksite
El Edit Worksite SHALL exponer en la barra de acciones (junto a
Volver) un CTA para añadir dirección (siempre visible en Edit) y un
control para eliminar el centro de coste con confirmación.

#### Scenario: Añadir dirección visible
- **WHEN** un actor con permiso abre el Edit de un Worksite (cualquier
  tab)
- **THEN** ve el CTA de añadir dirección en la barra superior

#### Scenario: Eliminar centro de coste desde Edit
- **WHEN** el actor confirma Eliminar en la barra del Edit
- **THEN** el Worksite se soft-deletea y se redirige al Index de
  centros de coste

### Requirement: Edit maestro Mis CC sin pricing de venta
La ficha Edit de centros de coste de la company de sesión
(`/admin/companies/worksites/{worksite}/edit`) SHALL NOT exponer
gestión de tarifas ni de márgenes de venta (tabs, paneles o props
de pool). Esa ficha gestiona el maestro del CC (datos, direcciones,
estado), no condiciones de venta.

#### Scenario: Sin tab Tarifas ni Márgenes
- **WHEN** un actor autorizado abre Edit de un CC de su sesión
- **THEN** no ve pestaña Tarifas ni pestaña Márgenes ni UI para
  asignar el pool de venta de ese CC

#### Scenario: Props sin pool
- **WHEN** se carga esa ficha Edit
- **THEN** la página no recibe listados ni opciones de tarifas o
  márgenes del pool CC×provider
