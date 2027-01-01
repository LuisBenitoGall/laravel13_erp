# Glosario normativo ES ↔ EN

> Documento normativo. El código va **en inglés** con estas traducciones fijas: no se
> improvisan sinónimos (si un término no está, se añade aquí ANTES de usarlo en código).
> Columna "v1" = nombre en el proyecto viejo, para orientar la migración de datos y la
> lectura del código de referencia.

## Documentos y ciclo de venta/compra

| Español (negocio/UI) | Código v2 | v1 | Notas |
|---|---|---|---|
| Presupuesto | `Budget` | Order (`is_budget`) | Rol del modelo `Order` unificado |
| Pedido (venta) | `SalesOrder` (scope) | Order (`is_order`) | Scope `salesOrders()` sobre `Order` |
| Pedido de compra | `PurchaseOrder` (scope) | Order (`purchase_num`) | Scope `purchaseOrders()` |
| Agrupación (de pedidos) | `OrderGroup` | Order (`is_group`) | |
| Albarán | `DeliveryNote` | Delivery | |
| Recepción (de compra) | `Receiving` | Receiving | |
| Factura | `Invoice` | Invoice | |
| Factura agrupada | `GroupedInvoice` | GroupedInvoice | |
| Abono | `Refund` | refund | Se mantiene el término v1 |
| Factura rectificativa | `CorrectiveInvoice` | rectificativa | |
| Ticket de caja | `CashTicket` | Cash | |
| Arqueo de caja | `CashBalance` | CashBalance | |
| Línea (de documento) | `Item` / `<Doc>Line` | Item | `Item` en Order (continuidad v1); `InvoiceLine` etc. en el resto |
| Serie (de factura) | `InvoiceSeries` | InvoiceSerie | Corrige el singular/plural de v1 |
| Patrón de numeración | `NumberingPattern` | *Pattern | JSON, nunca serialize (R-BD-04) |
| Previsión (facturación) | `Forecast` | OrderPrevisions | |

## Tesorería y contabilidad

| Español | Código v2 | v1 | Notas |
|---|---|---|---|
| Efecto (vencimiento) | `Effect` | Effect | Se conserva el término v1 (establecido) |
| Remesa | `Remittance` | Remittance | |
| Impagado | `UnpaidEffect` / estado `Unpaid` | impagado | R-codes SEPA |
| Mandato (SEPA) | `Mandate` | mandato | FRST/RCUR |
| Asiento contable | `Seat` | Seat | Se conserva (todo el diseño ledger de v1 gira en torno a él) |
| Apunte (línea de asiento) | `SeatLine` | — | |
| Cuenta (SaaS / plantilla) | `Account` | Account | Catálogo global Admin (sin `company_id`); Functionality `accounts`; ≠ Module `cuenta`, ≠ AccountingAccount |
| Cuenta de empresa (SaaS) | `CompanyAccount` | company_accounts | Vínculo tenant↔Account; ≤1 Active; BelongsToCompany; renovación en Mi cuenta |
| Cuenta contable | `AccountingAccount` | AccountingAccount | |
| Plan contable | `ChartOfAccounts` | — | |
| Amortización | `Amortization` | Amortization | |
| Pagas y señales | `Deposit` | pagas y señales | Anticipos descontados del efecto |
| Diario (contable) | `Journal` | diario (DG…) | |

## Terceros, catálogo y stock

| Español | Código v2 | v1 | Notas |
|---|---|---|---|
| Empresa | `Company` | Company | Tenant Y tercero a la vez (vision §4.5); jerarquía opcional `parent_id` (Admin) |
| Delegación | `Company` con `parent_id` ≠ null (Functionality `delegations`) | — | Company hija de la matriz de sesión (sociedad con NIF); alta propia sin `company_accounts`, ≥1 `Workplace` de la matriz asociado (pivote), creador en `user_companies`; **no** es CurrentCompany ni sale en el switcher (solo matrices); ≠ dueña de sedes ni jerarquía genérica de Mis empresas |
| Extracto (empresa) | `excerpt` | — | Texto breve multi-idioma (JSON Spatie); ≤1000/locale; Edit Info |
| Descripción (empresa) | `description` | — | HTML rico multi-idioma (JSON Spatie + Wysiwyg); ≤20000/locale; Edit Info |
| Directorio | `company-directory` | Directorio | Descubrimiento de companies Active+NIF+≥1 sector (Module `empresas`); ≠ Mis empresas |
| Cliente / Proveedor | `Customer` / `Provider` | customer/provider | Roles de la relación `CustomerProvider`. **Clientes** (`customers`) = filas con `provider_id` = sesión (yo vendo); **Proveedores** (`providers`, menú tras Clientes) = filas con `customer_id` = sesión (yo compro) |
| Relación cliente-proveedor | `CustomerProvider` | CustomerProviders | Singular en v2; FKs `provider_id` (vendedor / ancla BelongsToCompany) + `customer_id` (comprador); ≠ `company_id` genérico. Flags `b2b`/`b2c` (booleanos, referidos al cliente de la fila; circuito empresa–empresa: `b2b=true`, `b2c=false`). Soft delete del vínculo |
| Código de cliente / de proveedor (vínculo) | `CustomerProvider.customer_code` / `provider_code` | código CP | Códigos **bilaterales** del vínculo: `customer_code` = cómo el proveedor de la fila identifica a su cliente; `provider_code` = cómo el cliente identifica a su proveedor. Por lado: emisión por patrón **XOR** legado (o ninguno); sin código manual suelto. Emitido (`*_numbering_pattern_id` no null) = RO con reset `clear_own_code`. Únicos por Company emisora, incluidas filas soft-deleted. Efectivo: código ?? legado ?? id de la Company del polo. Se editan en tab **General** del circuito propio (nunca en Create; nunca la mitad ajena en el mismo form) |
| Código legado (vínculo) | `legacy_customer_code` / `legacy_provider_code` | legacy | Código heredado (import, v1, contabilidad externa) por lado; excluyente con la emisión por patrón del mismo lado; se gestiona solo desde la ficha del circuito de ese lado |
| Patrones de clientes / de proveedores | Functionalities `customer-patterns` / `provider-patterns` | customer-patterns / provider-patterns | CRUD de `NumberingPattern` con `doc_type=customer` / `provider` bajo Module `companies`; rutas `/admin/companies/customer-patterns*` / `provider-patterns*`; menú Empresas tras Clientes / tras Proveedores. Solo la Company de sesión emite con sus patrones Active su mitad del vínculo |
| Company tutelada | `Company.tutored_by_company_id` | tutela | Company creada desde Create cliente/proveedor **sin** cuenta SaaS propia (`company_accounts`), con tutor = company de sesión (`tutored_by_company_id`). **≠** Delegación (`parent_id`, grupo societario). Operable como contraparte de `CustomerProvider`; no entra en switcher ni `CurrentCompany`. Alta vía `CreateTutoredCompany` (≠ `CreateCompany`) |
| Precio pactado | `CustomerProductPrice` | precio pactado | Importe fijo producto × cliente comercial × centro de coste (`Worksite`) opcional (Fase 3); ≠ `ProductPrice` (PVP/histórico); sin moneda propia ni `provider_id` en fila |
| Precio de partida | `ResolveStartingSalePrice` | precio de partida | Importe calculado (Fase 4): pactado → ficha → PVP; el cliente ve solo el resuelto; el desglose es interno/proveedor |
| Favorito (vista) | `Preference` | Favorito | Acceso rápido a un path del ERP (name+url); scope user+company de sesión; tope 20; CTA dashboard con color Module; ≠ favoritos de producto |
| Nota interna | `Note` | Note | Post-it personal del user (`title`+`note`); **sin** `company_id`; tope 50/user; modal topbar + dashboard; ≠ Albarán (`DeliveryNote`) |
| Contenido | `Content` | Content | Pieza CMS ligera Admin; kinds Help (UI «Información») y Article (UI «Contenido»); ancla `code`; `company_id` nullable (alta = null); ≠ `Note` ni WordPress |
| Información (contenido) | `ContentKind::Help` | type=1 | Tip/ancla HelpTip; Create elige este tipo |
| Contenido (kind) | `ContentKind::Article` | type=2 | Pieza editorial; Edit real = change futuro |
| Ancla (contenido) | `code` | code | Identificador estable HelpTip. **Campo:** `{helpScope}.{fieldKey}` (ej. `companies.nif`, `users.is_public`). **Cabecera de vista:** `{functionality}.{index\|create\|edit}` (ej. `tariffs.index`; slug de functionality en inglés, no i18n `tarifas`). Create Help: code **explícito** (sin slugify del nombre; segmentos `a-z0-9_` unidos por `.` o `-`); Create Article: auto-slug desde nombre; inmutable en Edit; `helpCode` en Field o en `PageBreadcrumb` = override del derive |
| Configuración de la empresa | hub `company-settings` | Company settings | Hub/onboarding de la company en sesión (Functionality bajo `empresas`); readiness = nif+logo+≥1 workplace Active; ≠ Configuración SA |
| Centro de trabajo | `Workplace` | Workplace | Sede/dirección operativa; en el grupo societario `company_id` = **matriz** (`BelongsToCompany`); se asocia a Delegaciones solo vía mapa sede–delegación; ≠ Centro de coste (`Worksite`) ni `Workspace` |
| Principal (centro) | `featured` | — | Flag `Workplace.featured`; UI «Principal»; ≤1/company; dirección default facturación/pedidos (consumo = changes futuros) |
| Mapa sede–delegación | pivote `workplace_delegation` (`Workplace::delegations()` / `Company::workplacesViaMap()`) | — | Única relación N:N entre `Workplace` de la matriz y Delegaciones hijas; se gestiona en Edit Workplace con `workplaces.update`; `company_id` del pivote = delegación (sin `BelongsToCompany` en el pivote) |
| Delegación preferida (de sede) | `workplace_delegation.is_preferred` | — | ≤1 por `Workplace` entre las vinculadas; opcional (0 es válido); UI «Delegación preferida»; default de sociedad por sede (consumo = changes futuros, p. ej. pedidos); eje distinto de sede preferida por Delegación |
| Sede preferida (de Delegación) | `workplace_delegation.is_preferred_seat` | — | ≤1 por Delegación (`company_id` del pivote) entre sus sedes vinculadas; opcional (0 es válido); UI «Sede preferida»; editable en Edit Delegación; **no** reutiliza ni altera `is_preferred` |
| Centro de coste (antes «Obra») | `Worksite` | Obra | Decisión de naming 2026-07-14 (código `Worksite` / `worksites`); **label UI = «Centros de coste»** (menú, títulos, CTAs; Luis 2026-12-08); ≠ Centro de trabajo (`Workplace`); centro de coste **perteneciente a una Company** (`company_id`, `BelongsToCompany`); usable por muchos clientes comerciales de esa company (no es hijo de `CustomerProvider`); sin tarifas en ficha; `billing_center` = marca de centro de facturación |
| Dirección de centro de coste | `WorksiteLocation` | — | Dirección (N por `Worksite`, tabla `worksite_locations`); `company_id` denormalizado del Worksite padre (`BelongsToCompany`); `address`/`cp`/`town_id`; `featured` (UI «Principal») ≤1 por Worksite entre no eliminadas = dirección por defecto del CC (consumo = changes futuros); se gestiona solo en el tab Direcciones del Edit con permisos `worksites.*`; ≠ dirección embebida 1:1 de `Workplace` |
| UTE | `JointVenture` | UTE | UI muestra "UTE" |
| Contacto | `Contact` | Contact | |
| Teléfono | `Phone` | Phone | Tabla polimórfica `phones` (`phoneable`); UI ficha User en tab contactos |
| Galería (activo) | `MediaAsset` | Galería | Imagen reutilizable por URL; `media_assets`; `company_id` nullable; Functionality `gallery`; ≠ `UserImage` ni thumbs WP |
| Selector de Galería | `MediaPicker` | — | `Form/MediaPicker`; diálogo reutilizable (búsqueda + scroll infinito vía `admin.gallery.picker`); UI «Elegir imagen…»; ≠ Index Galería |
| Imagen de usuario | `UserImage` | — | `user_images`; `featured` = avatar; `public` solo con `User.is_public` |
| Documento de usuario | `UserDoc` | — | `user_docs`; personal del User (no company); disco privado; share = change futuro |
| Vínculo user–empresa | `UserCompany` / `user_companies` | — | Membresía/acceso ERP; `position`/`department` nullable en pivot; ≠ Empleo |
| Empleo / periodo laboral | `Employee` | Employee | Periodo laboral RRHH (`employees`); `BelongsToCompany`; ≠ `UserCompany`; historial = N filas; ≤1 `active` por user+company |
| Tipo de contrato laboral | `ContractType` | — | Catálogo por company (`contract_types`); duration en días; ≠ periodo `Employee` |
| Tipo de jornada | `DayType` | DayTypes | Catálogo por company (`day_types`); color + `is_working`; dominio Calendar; ≠ tipo de contrato |
| Calendario laboral | `WorkCalendar` | WorkCalendar | 1:1 por `Workplace` (`work_calendars`); `company_id` = matriz; dominio Calendar |
| Día de calendario laboral | `WorkCalendarDay` | — | Fecha + nombre + `DayType` en un `WorkCalendar` (`work_calendar_days`) |
| Dominio Calendar | `App\Domains\Calendar` | — | Capa Extensiones; consumido por Module `rrhh` (menú/permisos); no vive solo en HR |
| Apellidos | `surname` | surname | Campo de `User`; UI «Apellidos»; obligatorio en registro (columna nullable en BD) |
| Perfil público | `is_public` | — | Flag de `User`; visible en directorio «Todos los usuarios» solo si true; default true en Create company-users |
| NIF (histórico) | `CompanyIdentifier` + `NifResolver` | ídem | Se porta tal cual |
| Producto / Artículo | `Product` | Product | UI: "artículo"; dominio Catalog; Module SaaS `products`; Functionality `catalogue` (menú Artículos) |
| Referencia (producto) | `ref` | ref | Código/referencia generada por `NumberingPattern` + `NumberingService`; única por company; se asigna solo en Edit si vacía; inmutable después |
| Referencia manual (producto) | `manual_ref` | manual_ref | Texto libre opcional (p. ej. ref. proveedor); no altera `ref` ni el contador |
| Artículos patrones | Functionality `product-patterns` | product-patterns | CRUD de `NumberingPattern` con `doc_type=product`; menú Catálogo → Artículos patrones; rutas `/admin/products/patterns*` |
| Imagen de producto | `ProductImage` | — | `product_images`; disco privado; `featured` = portada; `public` + Product Active = elegible fuera de Edit; ≠ `UserImage` / `MediaAsset` |
| Documento de producto | `ProductDoc` | — | `product_docs`; disco privado; sin featured; `public` + Product Active = elegible fuera de Edit; ≠ `UserDoc` / `MediaAsset` |
| Producto físico | `ProductType::Physical` | — | Valor `physical`; inmutable tras alta |
| Servicio (producto) | `ProductType::Service` | — | Valor `service`; inmutable tras alta; ≠ Service de dominio |
| Module (SaaS) | `Module` slug inglés | — | `name`+`slug` EN; ruta `/{slug}/…`; `{slug}.access` |
| Module Products | Module slug `products` | — | Optional; menú grupo **Catálogo** → Artículos `/products` + Familias `/products/families` + Categorías `/products/categories` + Etiquetas `/products/tags` + Artículos patrones `/products/patterns` |
| Module Companies | Module slug `companies` | — | Basic; antes `empresas` |
| Module Users | Module slug `users` | — | Basic; antes `usuarios` |
| Module Account | Module slug `account` | — | Basic; antes `cuenta` |
| Module Settings | Module slug `settings` | — | AdminOnly; antes `configuracion` |
| Module HR | Module slug `rrhh` | — | Optional; ruta `/rrhh` |
| Margen de beneficio | `ProfitMargin` | Profit margin | Maestro `profit_margins` (margen % nombrado); asignación N+default a CP vía `CustomerProviderProfitMargin` y a CC×provider vía `WorksiteProviderProfitMargin`; ≠ margen de pedido |
| Tarifa | `Tariff` | Tariff | Maestro `tariffs` (descuento % sobre PVP); asignación N+default a CP vía `CustomerProviderTariff` (Edit cliente) y a CC×provider vía `WorksiteProviderTariff`; ≠ `ExchangeRate` |
| Asignación tarifa cliente | `CustomerProviderTariff` | Customer provider tariff | Pivote `customer_provider_tariffs` (CP × Tariff + `is_default`); % desde maestro salvo Producto Premium de esa tarifa×producto; sin `discount_rates` libres en CP |
| Asignación margen cliente | `CustomerProviderProfitMargin` | Customer provider profit margin | Pivote `customer_provider_profit_margins` (CP × ProfitMargin + `is_default`); % desde maestro salvo Producto Premium de ese margen×producto; sin `margin_rate` libre en CP |
| Asignación tarifa centro de coste | `WorksiteProviderTariff` | Worksite provider tariff | Pivote `worksite_provider_tariffs` (Worksite × provider × Tariff + `is_default`); `provider_id` = sesión en mutaciones; cascada resolve CC→CP→PVP; % Premium de esa tarifa×producto si existe; sin rates en fila `worksites` |
| Asignación margen centro de coste | `WorksiteProviderProfitMargin` | Worksite provider profit margin | Pivote `worksite_provider_profit_margins` (Worksite × provider × ProfitMargin + `is_default`); cascada margin CC→CP→PVP; % Premium de ese margen×producto si existe; modal desde Acciones tab CC Edit cliente |
| Producto Premium (tarifa) | `TariffProductExclusion` | Premium tariff product | % descuento propio de un producto en una tarifa (`tariff_product_exclusions`); UI «Productos Premium»; interno exclusión; ≠ checkbox PVP global |
| Producto Premium (margen) | `ProfitMarginProductExclusion` | Premium margin product | % margen propio de un producto en un margen (`profit_margin_product_exclusions`); UI «Productos Premium» |
| Precio (histórico) | `ProductPrice` | ProductPrices | Singular en v2 |
| Familia | `Family` | Family | Dominio Catalog; tabla `families`; Functionality `families`; vínculo Product 0..1 vía `products.family_id` |
| Categoría (producto) | `Category` | Category | Dominio Catalog; tabla `categories`; árbol N (`parent_id`); Functionality `categories`; pivote `category_product` (Product 0..N); Family↔Category pendiente |
| Etiqueta (catálogo) | `Tag` | Tag | Dominio Catalog; tabla `tags`; Functionality `tags`; plano; ≠ CSV v1; pivote `product_tag` (Product 0..N); quick-create Active desde ficha Product |
| Almacén | `Store` | Store | Continuidad v1 (no `Warehouse`). Dominio Inventory; tabla `stores`; Functionality `stores`; Module `stocks` |
| Tipo de almacén | `StoreType` | type `r`/`i`/`c` | Enum PHP: `regular` / `incident` / `internal_consumption` |
| Principal (almacén) | `featured` | featured | ≤1 por company **y** tipología; manual; puede haber cero |
| Mapa (almacén) | `has_map` | — | Bool en `stores`; default `false`; opt-in; sin mapa el almacén es un saco |
| Zona (almacén) | `StoreZone` | — | Dominio Inventory; tabla `store_zones`; código único por almacén; plantilla propia; ≠ `WorksiteLocation` |
| Celda (almacén) | `StoreBin` | Bin | UI ES Celda, CA Cel·la, EN Bin. Interno `StoreBin` / `store_bins`; `code` = ruta completa; único por almacén; `status` Active/Inactive; no `Location` |
| Tipo de movimiento de stock | `StockMovement` | StockMovements | Catálogo global Admin (sin `company_id`); Functionality `stock-movements`; Configuración; signos `s`/`r`/`x`/`y` |
| Kardex / movimiento stock | `Stock` (movimiento) | Stock | Histórico inmutable, sin soft delete; línea con `store_id` y `lot_id`; saldo `result` por producto+almacén+lote; `operation` efectiva `s`/`r` (traspaso: origen `r`, destino `s`). UI de consulta: histórico del producto en Inventario. UI de alta: puesto de movimientos en Inventario (layout v1: búsqueda y últimos 5 a la izquierda) |
| Stock consolidado | `StockTotal` | StockTotal | Grano producto × almacén; `total` = suma de `result` vigentes de los lotes; unique por company+producto+almacén; sin pantalla en el alta |
| Reserva de stock | `StockReserve` | StockReserve | |
| Rotura de stock | `StockOut` | rotura | |
| Gestión de stock (producto) | `stock_management` | stock_management | Bool en `products`; default `false`; solo `physical`; Edit General |
| Gestión de lotes (producto) | `batch_management` | batch | Bool en `products`; default `false`; solo si `stock_management`; ≠ CRUD `Lot` |
| Lote | `Lot` | Batch (v1) | Dominio Inventory; tabla `lots`; unique `(company_id, product_id, code)`; lotes nombrados pueden nacer vacíos; código de arranque reservado `1`; sin saldo propio (sale del kardex); Functionality `lots` |
| Lotes | Functionality `lots` | lots | CRUD de `Lot` bajo Module `stocks`; menú Stocks → Lotes tras Inventario; rutas `/admin/stocks/lots*` |
| Filas anidadas (ServerTable) | `nestedRows` | `row.child()` DataTables | Opción opt-in de `ServerTable`; Nested Tables de Tabulator (`rowFormatter` + Tabulator hija); ≠ Data Tree; ≠ segundo ServerTable paginado |
| Nº de serie | `SerialNumber` | ídem | |
| Catálogo de proveedor | `ProductProvider` | ProductProviders | |

## Fiscal, plataforma y otros

| Español | Código v2 | v1 | Notas |
|---|---|---|---|
| IVA | `Vat` / `VatType` | IVA | `vat_rate`, `vat_amount` |
| Recargo de equivalencia | `EquivalenceSurcharge` | — | |
| IRPF (retención) | `IrpfWithholding` | IRPF | Término legal español, se conserva IRPF |
| Ámbito (fiscal) | `TaxScope` | ámbito | nacional/intracom./extracom. |
| SII | `Sii*` (`SiiCredential`…) | ídem | Nombre oficial AEAT |
| VERI*FACTU | `Verifactu*` | — | Nuevo en v2 |
| Módulo (activable) | `Module` | Module | Planes SaaS = módulos. Catálogo global (sin `company_id`); gate de plan vía `CompanyModules` |
| Funcionalidad | `Functionality` | Functionality | **No confundir con `Module`**: es la unidad de permiso y de entrada de submenú dentro de un módulo (R-AUT-07). Catálogo global también |
| Permiso (Spatie) | `Permission` (Spatie; name `{functionalitySlug}.{acción}`) | Permission | Catálogo global guard `web`; canónicos 5+`{module}.access` vía CreateFunctionality; custom vía Admin Permissions; vínculo a Functionality por prefijo, sin FK |
| País | `Country` | País | Catálogo global geografía (Admin); sin `company_id` |
| Banco | `Bank` | Banco | Catálogo global Admin (sin `company_id`); Functionality `banks` bajo menú Configuración |
| Unidad | `Unit` | Unidad | Catálogo global Admin (sin `company_id`); name único; symbol max 4; Functionality `units`; Catalog consume a futuro |
| Sector | `Sector` | Sector | Catálogo global Admin (sin `company_id`); name traducible JSON; Functionality `sectors`; N:N Company↔Sector |
| Método de pago | `PaymentMethod` | Método de pago | Catálogo global Admin (sin `company_id`); name traducible JSON; Functionality `payment-methods`; selección por empresa más adelante |
| Tipo de IVA | `VatType` | Tipo de IVA | Catálogo global Admin por `Country` (sin `company_id`); `rate` + RE nullable; Functionality `vat-types`; Tax consume a futuro |
| Grupo contable | `AccountingAccountType` | Grupo contable | Catálogo jerárquico PGC Admin (sin `company_id`/status); `autoreference`/`code`/`name`/`mode`; Functionality `accounting-account-types`; Accounting consume a futuro |
| Moneda | `Currency` | Moneda | Catálogo global Admin (sin `company_id`); `code` ISO 4217 y `number` inmutables tras el alta; Functionality `currencies` |
| Monedas de uso | `company_currencies` (pivote) | monedas de uso | Pivote Company↔Currency + `is_default`; N permitidas y ≤1 default ∈ set; sin Functionality propia (sync vía update company/delegación / company-settings) |
| Cotización / tipo de cambio | `ExchangeRate` | Conversión monedas | Catálogo global Admin (sin `company_id`); par dirigido `from`→`to`, `rate` 6 dec; par unordered único (sin historial por fecha); vigente = rate actual; snapshot en operación (aplazado); Functionality `exchange-rates` |
| Provincia | `Province` | Provincia | Hija de `Country`; catálogo global |
| Población | `Town` | Población | Hija de `Province`; código `Town` como v1 (no Municipality) |
| Rol manager (empresa) | `manager` (Spatie Role + `company_id`) | `{id}/manager` | Máximo dentro de la empresa; UI «Manager»; plantilla universal `company_id` NULL |
| Rol guest / invitado (empresa) | `guest` (Spatie Role + `company_id`) | `{id}/basico` | Nace sin permisos; UI «Invitado»; plantilla universal `company_id` NULL |
| Rol custom (empresa) | Spatie Role `company_id` = company, `universal=false`, nombre ≠ manager\|guest | — | Creado por el manager del tenant; matriz acotada a módulos autorizados∩activos |
| Rol universal | Spatie Role `universal=true`, `company_id` NULL | `universal` | Plantilla para tenants; se materializa por company al alta |
| Rol de plataforma (genérico) | Spatie Role `universal=false`, `company_id` NULL | — | Solo plataforma; no usable por tenants |
| Super Admin | `Super Admin` (`company_id` NULL) | Super Admin | Rol plataforma inmutable; bypass Gate::before |
| Plan (suscripción) | `Plan` | — | Platform |
| Tenant / suscriptor | `Tenant` | — | Empresa que contrata el SaaS |
| Empleado (periodo) / Fichaje | `Employee` / `TimeEntry` | Employee/fichaje | Ver fila Empleo; fichaje = oleadas posteriores |
| Orden de trabajo | `WorkOrder` | OT | |
| Incidencia | `Issue` | incidencia | |
| Tarea | `Task` | Task | |
| Importe en letras | `MoneyToWordsEs` | ídem | Se porta tal cual |

## Reglas del glosario

1. **El código nunca mezcla**: si el glosario dice `Worksite`, no existe ningún `Obra` en
   código v2 (ni variables, ni rutas, ni clase `Obra`). Las **claves i18n** son índices UI
   en **castellano snake_case** (`centros_de_coste`, `efecto`, `nombre`), no el schema
   jerárquico inglés (`admin.worksites.*`); genéricos reutilizables; familias con prefijo
   `_`. El código del maestro sigue siendo `Worksite` / `worksites`.
2. La **UI siempre en español** (y ca/en) vía i18n: el usuario ve "Centros de coste",
   "Efecto", "Remesa" — nunca los identificadores ingleses del dominio (`Worksite`).
3. Términos legales españoles sin traducción útil se conservan como identificador
   (`Irpf`, `Sii`, `Verifactu`, `Nif`): traducirlos crearía más confusión que valor.
4. Continuidad v1 deliberada en términos ya asentados (`Effect`, `Seat`, `Store`, `Item`):
   facilita leer el código de referencia y la migración de datos. No se "corrigen" a
   inglés más puro (`JournalEntry`, `Warehouse`) — decisión cerrada 2026-07-14.
