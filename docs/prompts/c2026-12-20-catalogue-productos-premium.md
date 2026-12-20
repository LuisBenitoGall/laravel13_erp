<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-20-catalogue-productos-premium
Rule: 10-architecture
Summary: Productos Premium = % propio de un producto en UNA tarifa
  o UN margen (como v1 `tariff_products_excluded`). No es un
  checkbox global ni «siempre PVP». UI en Edit tarifa/margen (tabs)
  y en tab Precios del producto. El motor usa el % Premium de la
  tarifa/margen efectiva; el pactado sigue ganando.
Goals:
- Modelo por tarifa×producto y por margen×producto: un % propio
  (descuento en tarifa; margen en margen). Nombres de tabla/modelo:
  10 valida contra glosario. Internamente «productos excluidos»;
  UI siempre «Productos Premium».
- El % Premium SHALL estar en `[0, 100]` (0 permitido).
- Si el % guardado coincide con el % del maestro (tarifa o
  margen), SHALL NOT quedar fila Premium (igual que v1: deja de
  ser exclusión).
- Solo productos/servicios de la company de sesión **con precio
  vigente** (`ProductPrice` current). Sin PVP: no se puede alta
  Premium.
- Solo venta. El comprador no fija estas condiciones.
- **Edit tarifa** (`/admin/products/tariffs/{id}/edit`): pasar a
  tabs. Tab General = ficha actual. Segundo tab = Productos
  Premium de **esa** tarifa: listado (producto + %), acción añadir
  producto (como v1), editar % y quitar.
- **Edit margen** (`/admin/products/profit-margins/{id}/edit`):
  mismo patrón de tabs + Productos Premium de **ese** margen.
- **Edit producto → tab Precios**: además de coste/PVP/histórico,
  sección **Tarifas** y sección **Márgenes** (espejo v1 / foto):
  cada maestro de la company con campo %; si hay Premium, el campo
  muestra el % propio y se resalta en amarillo; Guardar de esa
  sección. Si el % iguala al maestro, se elimina Premium.
- Motor `ResolveStartingSalePrice` / ficha: tras elegir la
  tarifa o margen efectiva (cascada CC→CP ya existente), si ese
  producto es Premium **en esa** tarifa/margen, aplicar **el %
  Premium**, no el % del maestro. Si no hay fila Premium, el %
  del maestro.
- **Pactado prevalece** sobre Premium y sobre tarifa/margen.
- Sin PVP: el motor sigue en `missing_pvp` (sin cambio de ese
  contrato).
- R-URL-01: URIs nuevas bajo `/admin/...`.
- Docs Catalog/Admin/glossary: Premium hecho; retirar backlog
  «productos excluidos = futuro».
NonGoals (prohibido; no implementar «por si acaso»):
- Checkbox global en producto («excluido de toda tarifa/margen →
  siempre PVP»). Esa idea quedó **descartada**.
- Tratar Premium como «este producto nunca lleva tarifa/margen».
- Replicar Productos Premium a otras tarifas o márgenes (v1 lo
  tenía; **omitido ahora**).
- Pedidos, snapshot, override de precio en línea (cuando exista
  pedido).
- Compras / precios que el proveedor nos aplica.
- Asignar tarifas o márgenes a «Mis» centros de coste
  (`/admin/companies/worksites/{id}/edit`). Esa puerta ya se
  retiró; **no reabrirla**.
- Cambiar pools CP, radio de modalidad, Acciones CC de cliente
  tutelado, ni cascada CC→CP salvo el lookup del % Premium de la
  tarifa/margen **ya elegida**.
- UI CRUD de pactados (F3).
- Versionar el % Premium dentro de `product_prices`.
- Functionality nueva si 10 puede reutilizar `tariffs.*` /
  `profit-margins.*` / `catalogue.update`; no inventar menú.
Skills:
- openspec-propose
- tenancy-rbac
- v1-reference
- (Tariff / ProfitMargin / Product / ResolveStartingSalePrice — 10)
Notes:
- Origen: `/opsx-explore`. Idea inicial (checkbox PVP global)
  **anulada**. Luis corrigió: como v1, por tarifa; también por
  margen. Pactado gana. % 0 permitido. Sin precio vigente no hay
  Premium. Label UI Productos Premium. Foto v1: tab Precios lista
  tarifas con %; amarillo si ≠ maestro.
- v1: `tariff_products_excluded` (tariff_id, product_id, discount);
  Edit tarifa tab Productos premium; Edit producto tab Precios
  sección Tarifas. v2 añade el espejo en márgenes (v1 no tenía
  maestro ProfitMargin).
- Cascada: si la obra aporta tarifa/margen A, el Premium que
  cuenta es el de A (su % propio si existe). No «saltar» a PVP
  por ser Premium.
- Anti-desvío (Luis): no reabrir pricing de venta en Mis CC; no
  inventar puertas UI no listadas aquí.
- Referencia v1 solo lectura: `C:\laragon\www\laravel8_erp_viudavila`.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Premium por tarifa y producto
El sistema SHALL persistir, por tarifa y producto de la misma
company, un % de descuento propio. Ese % SHALL sustituir al
`discount_rate` de la tarifa **solo para ese producto**. SHALL
aceptar 0. SHALL rechazar producto sin precio de venta vigente.
SHALL NOT persistir Premium si el % es igual al de la tarifa.

#### Scenario: Alta Premium en tarifa
- **WHEN** un actor autorizado añade un producto con PVP a una
  tarifa con un % distinto al de la tarifa
- **THEN** existe la fila Premium y el listado de esa tarifa la
  muestra

#### Scenario: % igual al maestro
- **WHEN** el % indicado es el mismo que el `discount_rate` de la
  tarifa
- **THEN** no queda fila Premium para ese par tarifa×producto

#### Scenario: Sin PVP rechazado
- **WHEN** se intenta añadir a Premium un producto sin precio
  vigente
- **THEN** la operación se rechaza

#### Scenario: % cero
- **WHEN** se guarda Premium con % 0 y la tarifa no es 0
- **THEN** la fila Premium queda con 0

### Requirement: Premium por margen y producto
El sistema SHALL persistir, por margen de beneficio y producto de
la misma company, un % de margen propio, con las mismas reglas
que Premium de tarifa (sustituye `margin_rate` solo para ese
producto; 0 permitido; exige PVP; % igual al maestro ⇒ sin fila).

#### Scenario: Alta Premium en margen
- **WHEN** un actor autorizado añade un producto con PVP a un
  margen con un % distinto al del margen
- **THEN** existe la fila Premium de ese margen×producto

#### Scenario: Tenant
- **WHEN** se muta Premium
- **THEN** tarifa/margen y producto pertenecen a la company de
  sesión (R-TEN-05)

### Requirement: Tabs Productos Premium en Edit tarifa y margen
El Edit de tarifa y el Edit de margen SHALL exponer tabs: General
y Productos Premium. El segundo SHALL listar los Premium de **ese**
maestro, permitir añadir producto, cambiar % y quitar. Textos UI
SHALL usar «Productos Premium». SHALL NOT ofrecer replicar a otros
maestros.

#### Scenario: Tab en tarifa
- **WHEN** un actor abre Edit de una tarifa
- **THEN** ve tab Productos Premium de esa tarifa y puede añadir
  un producto

#### Scenario: Tab en margen
- **WHEN** un actor abre Edit de un margen
- **THEN** ve tab Productos Premium de ese margen y puede añadir
  un producto

### Requirement: Tarifas y márgenes en tab Precios del producto
El tab Precios del Edit producto SHALL mostrar, si el producto
tiene precio vigente, una sección Tarifas y una sección Márgenes:
cada maestro de la company con campo %. Si hay Premium, el campo
SHALL mostrar el % Premium y resaltarse en amarillo. Guardar esa
sección SHALL persistir o borrar Premium según la regla «% igual
al maestro ⇒ sin fila».

#### Scenario: Amarillo si % distinto
- **WHEN** el producto tiene Premium en una tarifa con % distinto
  al de la tarifa
- **THEN** en Precios el campo de esa tarifa muestra el % Premium
  y está resaltado en amarillo

#### Scenario: Márgenes en Precios
- **WHEN** un actor abre Precios de un producto con PVP
- **THEN** ve también la sección Márgenes con el mismo patrón de %

### Requirement: Motor usa % Premium de la tarifa o margen efectiva
Al resolver precio de partida, si no hay pactado y la ficha usa
una tarifa o margen, el sistema SHALL aplicar el % Premium de
**esa** tarifa/margen y ese producto si existe fila; si no, el %
del maestro. El pactado SHALL seguir ganando. Premium SHALL NOT
forzar PVP por sí solo.

#### Scenario: Premium sustituye % de tarifa
- **WHEN** no hay pactado, la tarifa efectiva es 20% y el producto
  es Premium en esa tarifa al 10%
- **THEN** el descuento aplicado es 10%

#### Scenario: Premium de obra
- **WHEN** la cascada elige la tarifa de la obra y el producto es
  Premium en esa tarifa
- **THEN** se aplica el % Premium de esa tarifa

#### Scenario: Pactado gana a Premium
- **WHEN** existe pactado aplicable y el producto es Premium
- **THEN** `resolved_price` es el pactado


## MODIFIED Requirements

### Requirement: Sin asignación ni exclusiones
(spec `catalogue-tariffs`) Este change SÍ gestiona Productos
Premium de la tarifa. Sigue sin asignar la tarifa a CP ni a CC
(eso vive en commercial-link). SHALL NOT reabrir UI de tarifas en
Edit de Mis centros de coste.

#### Scenario: Sin pivotes de asignación
- **WHEN** se revisan rutas y UI de este change
- **THEN** hay Premium tarifa×producto; no hay UI de tarifas en
  `/admin/companies/worksites/{id}/edit`

### Requirement: Resolver precio de partida calculado
(spec `sale-price-resolution`) El orden sigue siendo pactado →
ficha → PVP. En ficha discount/margin, el % SHALL ser el Premium
de la tarifa/margen efectiva si existe; si no, el del maestro.
El escenario Worksite del spec vigente SHALL alinearse con la
cascada CC→CP ya implementada más este lookup Premium (10
reescribe el escenario sin contradecir el código actual de
cascada).

#### Scenario: Pactado gana
- **WHEN** existe pactado aplicable para ese producto/cliente/obra
- **THEN** `resolved_price` es el importe pactado y no se aplican
  descuentos ni margen de ficha ni % Premium

#### Scenario: Ficha discount en cascada
- **WHEN** no hay pactado, hay tarifa efectiva y PVP, y el
  producto no es Premium en esa tarifa
- **THEN** se aplica el % de la tarifa

#### Scenario: Ficha margin calcula
- **WHEN** no hay pactado, hay margen efectivo y PVP, y el
  producto no es Premium en ese margen
- **THEN** se aplica el % del margen

#### Scenario: Ficha none
- **WHEN** no hay pactado y el CustomerProvider está en `none` y
  hay PVP
- **THEN** `resolved_price` es el PVP vigente (Premium no aplica)

#### Scenario: Producto sin PVP
- **WHEN** el producto no tiene `ProductPrice` vigente
- **THEN** `resolved_price` es null y el resultado indica aviso
  `missing_pvp`

### Requirement: Sin asignación ni bridge pricing
(spec `catalogue-profit-margins`) Este change SÍ gestiona
Productos Premium del margen. Sigue sin asignar el margen a CP
ni a CC en este capability.

#### Scenario: Sin pivotes ni cambios F1–F4
- **WHEN** se revisan rutas y UI de margen de este change
- **THEN** hay Premium margen×producto; no se reabre pricing en
  Mis centros de coste
