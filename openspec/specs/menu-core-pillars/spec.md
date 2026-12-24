## Purpose

Pilares de menú como Modules del catálogo: `empresas` (Mis empresas +
Directorio + Centros de trabajo + Configuración de la empresa), `usuarios`
(Usuarios empresa → Index ServerTable; Todos los usuarios; company-roles),
`cuenta` (Mi cuenta = `/admin/account` + CTA renew; Mis módulos),
`dashboard` (hoja) y `configuracion` (SA AdminOnly: Módulos, Roles, Permisos,
Países, Monedas, Bancos, Unidades, Tipos de movimiento, Tipos de IVA, Grupos contables, Métodos de
pago, Contenidos, Galería, Cuentas, Autorizaciones). La ficha Edit del propio
user (`/admin/profile`) no es ítem de menú lateral (acceso vía avatar). Sin
bloques sintéticos ni slugs `admin`/`workspace`.

## Requirements

### Requirement: Pilares de menú Empresas, Usuarios y Configuración SA
El sistema SHALL exponer en el menú los pilares como Modules del catálogo:
`empresas` (con Mis empresas / `companies` y Delegaciones / `delegations`), `usuarios`
(con Usuarios empresa / `company-users` y Roles de empresa / `company-roles`), `cuenta`
(Mi cuenta = `/admin/account` + CTA renew; Mis módulos / `company-modules`), `dashboard`
(hoja) y `configuracion` solo vía Module AdminOnly (visible para Super Admin con
excepción de capas), con subítems al menos Módulos, Roles, Permisos, Países,
Monedas, Bancos, Unidades, Tipos de movimiento, Tipos de IVA, Grupos contables y Autorización de
módulos. SHALL NOT incluir un ítem de menú genérico «Funcionalidades» (Index
independiente): la gestión de funcionalidades queda anclada a Module/Edit. Mis
empresas SHALL seguir listando solo companies vinculadas; el cambio es de
agrupación bajo Module real, no de perímetro. Delegaciones SHALL listar hijas de la
matriz de sesión. Configuración AdminOnly SHALL ser visible solo para Super Admin (o
actor con capas+AND sobre `configuracion`). SHALL NOT enlazar la ficha Edit del propio
user (`/admin/profile`) desde el menú lateral.

#### Scenario: Mis empresas label
- **WHEN** un usuario con companies vinculadas ve el menú
- **THEN** la entrada al listado de empresas del perímetro se muestra como Mis
  empresas bajo el Module `empresas` (o label equivalente acordado)

#### Scenario: Configuración solo SA
- **WHEN** un usuario no Super Admin obtiene el menú sin capas/permisos AND de
  `configuracion`
- **THEN** no ve el Module Configuración AdminOnly

#### Scenario: SA ve Configuración
- **WHEN** un Super Admin obtiene el menú
- **THEN** ve Configuración como el Module `configuracion` con Módulos, Roles,
  Permisos, Países, Monedas, Bancos, Unidades, Tipos de movimiento, Tipos de IVA y Grupos contables,
  y no ve un ítem genérico Funcionalidades ni un bloque sintético ajeno al
  catálogo

#### Scenario: SA ve Configuración como Module
- **WHEN** un Super Admin obtiene el menú
- **THEN** Configuración es el Module `configuracion` con sus Functionalities
  de catálogo, no un bloque sintético

#### Scenario: Ítem Delegaciones bajo Empresas
- **WHEN** el actor tiene acceso al module empresas y a `delegations.view`
- **THEN** el aside muestra el ítem Delegaciones hacia el Index de Delegaciones

### Requirement: Ítem Países en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Países
(Functionality `countries`) que enlaza el Index del catálogo geográfico Admin.

#### Scenario: SA abre Países desde el menú
- **WHEN** Super Admin abre Países desde Configuración
- **THEN** navega al Index de countries

### Requirement: Ítem Monedas en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Monedas
(Functionality `currencies`) que enlaza el Index del catálogo de monedas Admin.

#### Scenario: SA abre Monedas desde el menú
- **WHEN** Super Admin abre Monedas desde Configuración
- **THEN** navega al Index de currencies

### Requirement: Ítem Conversión monedas en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Conversión
monedas (Functionality `exchange-rates`), ordenado inmediatamente después de
Monedas, que enlaza el Index del maestro de cotizaciones Admin.

#### Scenario: SA abre Conversión monedas desde el menú
- **WHEN** Super Admin abre Conversión monedas desde Configuración
- **THEN** navega al Index de exchange-rates

### Requirement: Ítem Bancos en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Bancos
(Functionality `banks`) que enlaza el Index del catálogo de bancos (dominio
Banks).

#### Scenario: SA abre Bancos desde el menú
- **WHEN** Super Admin abre Bancos desde Configuración
- **THEN** navega al Index de banks

### Requirement: Ítem Unidades en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Unidades
(Functionality `units`) que enlaza el Index del catálogo de unidades Admin.

#### Scenario: SA abre Unidades desde el menú
- **WHEN** Super Admin abre Unidades desde Configuración
- **THEN** navega al Index de units

### Requirement: Ítem tipos de movimiento en Configuración
El sistema SHALL incluir bajo Configuración (Module
`settings`) un ítem de tipos de movimiento
(Functionality `stock-movements`) que enlaza el Index
del catálogo global.

#### Scenario: SA abre tipos desde el menú
- **WHEN** Super Admin abre tipos de movimiento desde
  Configuración
- **THEN** navega al Index de stock-movements

### Requirement: Ítem Tipos de IVA en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Tipos de IVA
(Functionality `vat-types`) que enlaza el Index del catálogo VatType Admin.

#### Scenario: SA abre Tipos de IVA desde el menú
- **WHEN** Super Admin abre Tipos de IVA desde Configuración
- **THEN** navega al Index de vat-types

### Requirement: Ítem Grupos contables en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Grupos contables
(Functionality `accounting-account-types`) que enlaza el Index del catálogo
AccountingAccountType.

#### Scenario: SA abre Grupos contables desde el menú
- **WHEN** Super Admin abre Grupos contables desde Configuración
- **THEN** navega al Index de accounting-account-types

### Requirement: Ítem Métodos de pago en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Métodos
de pago (Functionality `payment-methods`) que enlaza el Index del
catálogo PaymentMethod Admin, sin sustituir los catálogos existentes.

#### Scenario: SA abre Métodos de pago desde el menú
- **WHEN** Super Admin abre Métodos de pago desde Configuración
- **THEN** navega al Index de payment-methods

### Requirement: Ítem Contenidos en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem
Contenidos (Functionality `contents`) que enlaza el Index de Contents
Admin, sin sustituir los catálogos existentes.

#### Scenario: SA abre Contenidos desde el menú
- **WHEN** Super Admin abre Contenidos desde Configuración
- **THEN** navega al Index de contents

### Requirement: Ítem Galería en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Galería
(Functionality `gallery`), ordenado inmediatamente después de Contenidos,
que enlaza el Index `/admin/gallery`.

#### Scenario: SA abre Galería desde el menú
- **WHEN** Super Admin abre Galería desde Configuración
- **THEN** navega al Index de gallery

### Requirement: Ítem Cuentas en Configuración
El sistema SHALL incluir bajo el Module `configuracion` un ítem Cuentas
(Functionality `accounts`), ordenado inmediatamente después de Galería,
que enlaza el Index `/admin/accounts`.

#### Scenario: SA abre Cuentas desde el menú
- **WHEN** Super Admin abre Cuentas desde Configuración
- **THEN** navega al Index de accounts

### Requirement: Ítem Permisos hacia catálogo de permisos
El sistema SHALL incluir un ítem de menú Permisos distinto de Roles bajo el
Module `configuracion`. Ese ítem SHALL enlazar el Index Admin del catálogo
Spatie de permisos. El set canónico auto-provisionado por Functionality SHALL
ser exactamente `viewAny`/`view`/`create`/`update`/`delete` más el comodín
`{module}.access`.

#### Scenario: Permisos abre el catálogo
- **WHEN** Super Admin abre Permisos desde el menú Configuración
- **THEN** navega al Index de permisos Spatie (no a Roles)

#### Scenario: Contrato de acciones canónicas
- **WHEN** se documenta o valida el set auto-provisionado por Functionality
- **THEN** son exactamente las cinco acciones anteriores más el comodín de
  módulo `access` (no un set de siete)

### Requirement: Menú Usuarios con Usuarios empresa y Todos
El sistema SHALL exponer bajo el Module `usuarios` las entradas de menú
«Usuarios empresa» (Functionality `company-users` → Index Usuarios empresa) y
«Todos los usuarios» (Functionality de directorio global). Este change SHALL NOT
exigir la entrada Roles de empresa bajo Usuarios ni bajo Empresas.

#### Scenario: Submenú Usuarios
- **WHEN** un usuario con acceso al Module Usuarios obtiene el menú
- **THEN** ve Usuarios empresa y Todos los usuarios

#### Scenario: Usuarios empresa abre Index company-users
- **WHEN** un usuario con company de sesión abre Usuarios empresa
- **THEN** navega al Index ServerTable de Usuarios empresa (no al Members HTML
  legacy como destino de menú)

### Requirement: Mis empresas apunta a /admin/companies
El menú SHALL enlazar Mis empresas a la ruta Index bajo `/admin/companies`
(`admin.companies.index`). SHALL NOT usar `partners.companies` ni
`/partners/companies`.

#### Scenario: Href Mis empresas
- **WHEN** el menú construye el href de Mis empresas
- **THEN** apunta a `/admin/companies` (ruta admin)

### Requirement: Menú Empresas con Mis empresas y Directorio
El pilar `empresas` (con Mis empresas) SHALL añadir el subítem Directorio
(Functionality `company-directory` → `/admin/company-directory`) junto a Mis
empresas, sin sustituir el Index de Mis empresas.

#### Scenario: Dos entradas
- **WHEN** el usuario ve el menú Empresas
- **THEN** tiene Mis empresas y Directorio como entradas distintas

### Requirement: Menú Empresas con Centros de trabajo
El pilar `empresas` SHALL añadir el subítem Centros de trabajo
(Functionality `workplaces` → `/admin/workplaces`) junto a Mis empresas y
Directorio, sin sustituir esas entradas.

#### Scenario: Entrada distinta
- **WHEN** el usuario ve el menú Empresas
- **THEN** tiene Centros de trabajo como entrada distinta de Mis empresas
  y Directorio

### Requirement: Menú Empresas con Configuración de la empresa
El pilar `empresas` SHALL añadir el subítem Configuración de la empresa
(Functionality `company-settings` → `/admin/company-settings`) junto a
Mis empresas, Directorio y Centros de trabajo, sin sustituir esas
entradas.

#### Scenario: Entrada distinta
- **WHEN** el usuario ve el menú Empresas
- **THEN** tiene Configuración de la empresa como entrada distinta de
  Mis empresas, Directorio y Centros de trabajo

### Requirement: Menú Empresas con patrones de cliente y proveedor
El pilar Empresas SHALL incluir «Patrones de clientes»
(`customer-patterns` → `/admin/companies/customer-patterns`)
inmediatamente tras Clientes, y «Patrones de proveedores»
(`provider-patterns` → `/admin/companies/provider-patterns`)
inmediatamente tras Proveedores, sin sustituir esas entradas.

#### Scenario: Orden relativo
- **WHEN** un actor con permisos `.view` de esas Functionalities ve el
  menú Empresas
- **THEN** el orden incluye … Clientes → Patrones de clientes → …
  Proveedores → Patrones de proveedores …

### Requirement: Cuenta con Mi cuenta y Mis módulos
El sistema SHALL exponer bajo el Module `cuenta` las Functionalities de Mi
cuenta (slug actual `profile`: destino `/admin/account` con histórico de
`company_accounts` de la empresa en sesión y CTA a renovación/upgrade) y
`company-modules` (Mis módulos → Index company-modules existente). SHALL
NOT rediseñar tiles de company-modules en este change. SHALL NOT usar Mi
cuenta como enlace a la ficha Edit del propio user (`/admin/profile`). La
ficha self SHALL quedar fuera del menú lateral (acceso vía avatar). La
visibilidad de menú de esas Functionalities SHALL exigir `cuenta.access`
**y** el permiso Spatie `.view` de cada Functionality (`profile.view`,
`company-modules.view`).

#### Scenario: Mis módulos bajo cuenta
- **WHEN** un usuario con `cuenta.access` y `company-modules.view` y capas
  company satisfechas obtiene el menú
- **THEN** ve Mis módulos bajo Cuenta y navega al Index company-modules

#### Scenario: Mi cuenta bajo cuenta
- **WHEN** un usuario con `cuenta.access` y `profile.view` obtiene el menú
- **THEN** ve Mi cuenta bajo Cuenta, navega a `/admin/account` (histórico
  de la cuenta SaaS de la empresa) y no navega a la ficha Edit del propio
  user

### Requirement: Profile ficha solo desde avatar; sin activo en lateral
La ficha `/admin/profile` SHALL ser accesible desde el menú del avatar del
topbar. El menú lateral SHALL NOT incluir un href a `/admin/profile`. Mientras
la URL sea `/admin/profile` o subruta de esa ficha self, el AsideNav SHALL NOT
marcar ningún ítem como activo (`aria-current`).

#### Scenario: Avatar abre profile
- **WHEN** el usuario elige Perfil en el desplegable del avatar
- **THEN** navega a `/admin/profile`

#### Scenario: Lateral sin href profile
- **WHEN** se construye el menú lateral
- **THEN** ningún ítem enlaza a `/admin/profile`

#### Scenario: Profile sin highlight
- **WHEN** el actor está en `/admin/profile` (o subruta de la ficha self)
- **THEN** ningún ítem del lateral tiene estado activo / `aria-current`
