## Purpose

Module SaaS `products` (Optional) con Functionalities `catalogue`
(Artículos), `families`, `categories`, `tags`, `tariffs`,
`profit-margins` y `product-patterns` (Artículos patrones), menú grupo
Catálogo, y permisos Spatie `catalogue.*` / `families.*` /
`categories.*` / `tags.*` / `tariffs.*` / `profit-margins.*` /
`product-patterns.*` + comodín `products.access`.

## Requirements

### Requirement: Module products Optional
El sistema SHALL exponer el Module con slug `products`, level Optional y
status Active en catálogo global, con Functionalities hijas `catalogue`,
`families`, `categories`, `tags`, `tariffs`, `profit-margins` y
`product-patterns`.

#### Scenario: Module en catálogo
- **WHEN** un Super Admin consulta el catálogo de módulos
- **THEN** existe Module `products` Optional Active con Functionalities
  `catalogue`, `families`, `categories`, `tags`, `tariffs`,
  `profit-margins` y `product-patterns`

### Requirement: Functionality catalogue y families
El sistema SHALL registrar permisos Spatie `catalogue.view`,
`catalogue.viewAny`, `catalogue.create`, `catalogue.update`,
`catalogue.delete`, `families.view`, `families.viewAny`, `families.create`,
`families.update`, `families.delete`, `categories.view`,
`categories.viewAny`, `categories.create`, `categories.update`,
`categories.delete`, `tags.view`, `tags.viewAny`, `tags.create`,
`tags.update`, `tags.delete`, `tariffs.view`, `tariffs.viewAny`,
`tariffs.create`, `tariffs.update`, `tariffs.delete`,
`profit-margins.view`, `profit-margins.viewAny`,
`profit-margins.create`, `profit-margins.update`,
`profit-margins.delete`, `product-patterns.view`,
`product-patterns.viewAny`, `product-patterns.create`,
`product-patterns.update`, `product-patterns.delete`, más el comodín
de módulo `products.access`.

#### Scenario: Permisos sembrados
- **WHEN** se ejecuta el seed/realign de menú y módulos
- **THEN** existen los permisos `catalogue.*`, `families.*`,
  `categories.*`, `tags.*`, `tariffs.*`, `profit-margins.*`,
  `product-patterns.*` y `products.access`

### Requirement: Menú Catálogo
El sistema SHALL mostrar un grupo de menú «Catálogo» con ítems
«Artículos» (`catalogue`, ruta `/products`), «Familias» (`families`,
ruta `/products/families`), «Categorías» (`categories`, ruta
`/products/categories`), «Etiquetas» (`tags`, ruta `/products/tags`),
«Tarifas» (`tariffs`, ruta `/products/tariffs`), «Márgenes de
beneficio» (`profit-margins`, ruta `/products/profit-margins`) y
«Artículos patrones» (`product-patterns`, ruta `/products/patterns`)
cuando el Module `products` esté Active, autorizado y encendido para
la company, y el usuario tenga el `.view` correspondiente (más el
comodín `products.access` según kernel). Orden: Márgenes de beneficio
**después** de Tarifas y **antes** de Artículos patrones.

#### Scenario: Ítems visibles con permiso
- **WHEN** un usuario con `catalogue.view`, `families.view`,
  `categories.view`, `tags.view`, `tariffs.view`,
  `profit-margins.view` y `product-patterns.view` (módulo on) carga
  el shell
- **THEN** ve Catálogo → Artículos, Familias, Categorías, Etiquetas,
  Tarifas, Márgenes de beneficio y Artículos patrones

#### Scenario: Sin families.view
- **WHEN** un usuario tiene `catalogue.view` pero no `families.view`
- **THEN** ve Artículos y no ve Familias

#### Scenario: Sin categories.view
- **WHEN** un usuario tiene `catalogue.view` pero no `categories.view`
- **THEN** ve Artículos y no ve Categorías

#### Scenario: Sin tags.view
- **WHEN** un usuario tiene `catalogue.view` pero no `tags.view`
- **THEN** ve Artículos y no ve Etiquetas

#### Scenario: Sin tariffs.view
- **WHEN** un usuario tiene `catalogue.view` pero no `tariffs.view`
- **THEN** ve Artículos y no ve Tarifas

#### Scenario: Sin profit-margins.view
- **WHEN** un usuario tiene `catalogue.view` pero no
  `profit-margins.view`
- **THEN** ve Artículos y no ve Márgenes de beneficio

#### Scenario: Sin product-patterns.view
- **WHEN** un usuario tiene `catalogue.view` pero no
  `product-patterns.view`
- **THEN** ve Artículos y no ve Artículos patrones

### Requirement: Module Inactive bloquea acceso
Si el Module `products` está Inactive en catálogo global, el sistema SHALL
bloquear rutas bajo `/products*` y ocultar el menú Catálogo, con
independencia de autorizaciones o `company_modules`.

#### Scenario: Module Inactive
- **WHEN** Module `products` está Inactive y un usuario autorizado intenta
  `/products`, `/products/families`, `/products/categories`,
  `/products/tags`, `/products/tariffs`, `/products/profit-margins` o
  `/products/patterns`
- **THEN** el acceso se deniega y el menú Catálogo no aparece
