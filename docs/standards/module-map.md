# Mapa de dominios y matriz de vinculaciones

> Documento normativo **vivo**: se actualiza en el mismo PR que introduce o cambia una
> dependencia entre dominios (playbook §8). Origen funcional: [../vision-v2.md](../vision-v2.md) §2 y §4.2.
>
> **Fase 0 (change `c2026-11-12-admin-sole-domain`):** el ERP funcional vive en un único
> dominio PHP **Admin**. Company y Bank son entidades de Admin. Futuras entidades de
> negocio nacen en Admin hasta que un change OpenSpec reabra dominios separados.

## 1. Dominios y capas

Los dominios se organizan en 4 capas. Regla general: **se depende hacia abajo** (una capa
usa las inferiores); las dependencias hacia arriba u horizontales van SIEMPRE por eventos
(R-DOM-02).

```
Capa 4 — Extensiones     Portal · Projects · HR · Calendar · Platform
Capa 3 — Financiera      Invoicing · Treasury · Accounting · Tax
Capa 2 — Operaciones     Sales · Purchasing · Inventory
Capa 1 — Maestros        Admin (+ Support sin dominio)
```

| Dominio | Propósito | Entidades núcleo (v1 de referencia) | Fase |
|---|---|---|---|
| **Admin** | Único dominio funcional Fase 0: usuarios, RBAC, módulos, menú, catálogos globales, **Company** (tenant; pivote `company_currencies` ↔ Currency), **Bank**, **Workplace**, **CustomerProvider** (Clientes + Proveedores; `b2b`/`b2c`) + pool **CustomerProviderTariff** / **CustomerProviderProfitMargin** + pools CC×provider **WorksiteProviderTariff** / **WorksiteProviderProfitMargin** (cascada discount/margin CC→CP→PVP) + **Company tutelada** (`tutored_by_company_id`, `CreateTutoredCompany`) + **Worksite** (+ **WorksiteLocation**) + **CustomerProductPrice** + motor `ResolveStartingSalePrice` (pricing Fases 1–4), **Content** (Help/Article), shell | User, UserCompany, UserEmail, UserImage, UserDoc, Phone, Role, Module, Functionality, CompanyModules, Company, CompanyAccount, Workplace, CustomerProvider, CustomerProviderTariff, CustomerProviderProfitMargin, WorksiteProviderTariff, WorksiteProviderProfitMargin, Worksite, WorksiteLocation, CustomerProductPrice, Preference, Note, Content, Bank, Country, Currency, ExchangeRate, Unit, StockMovement, Account, Sector, PaymentMethod, VatType, AccountingAccountType, `*Pattern`, InvoiceSerie | 0–1 |
| **Platform** | Consola del operador SaaS: tenants, planes, uso, soporte, onboarding | Tenant/Subscription, Plan | 0 |
| **Catalog** | Productos + imágenes + documentos + maestros Family/Category/Tag/**Tariff**/**ProfitMargin** (CRUD); clasificación Edit/General (Family 0..1, Categories/Tags 0..N); **flags** `stock_management` / `batch_management` en Product (solo physical; Edit General; sin kardex); **unidades de producto** (pivote `product_unit` ↔ `Unit` Admin, tab Unidades); **precios Capa 0** (`ProductPrice`); **Productos Premium** (`TariffProductExclusion` / `ProfitMarginProductExclusion`); pricing Fases 1–4 en Admin (ficha/obra/pactado/motor; lookup Premium); Fase 5 (pedido) **pendiente** (Family↔Category N:N **abandonado**). Catalog → Admin = D (sin dependencia nueva) | Product (`family_id`, `stock_management`, `batch_management`), ProductImage, ProductDoc, ProductPrice, Family, Category, Tag, Tariff, ProfitMargin, TariffProductExclusion, ProfitMarginProductExclusion; pivotes `category_product` / `product_tag` / `product_unit` | 1 |
| **Inventory** | Multi-almacén, kardex, consolidado, reservas, lotes, nº serie, inventario. Store (`c2026-12-22-stocks-stores`). Contrato mapa (`c2026-12-22-inventory-store-map-contract`). Zonas UI (`c2026-12-23-inventory-store-zones`). Huecos a mano (`c2026-12-23-inventory-store-bins`); generador (`c2026-12-23-inventory-store-bin-generator`); ampliar (`c2026-12-23-inventory-store-bin-expand`); kardex persistible (`c2026-12-23-inventory-stock-kardex`); existencias (`c2026-12-24-inventory-stock-inventory`); alta + StockTotal (`c2026-12-24-inventory-stock-entry`); histórico (`c2026-12-25-inventory-stock-history`); puesto de movimientos (`c2026-12-26-inventory-stock-movements`); layout del puesto (`c2026-12-26-inventory-movements-layout`); lotes maestro+kardex (`c2026-12-29-inventory-lots`); CRUD Lotes + selector (`c2026-12-30-inventory-lots-crud`); sublíneas anidadas (`c2027-01-01-inventory-lots-nested-rows`) | Store (`StoreType`, featured, `has_map`); StoreZone; StoreBin (`status`); Stock (`operation`, `lot_id`); StockTotal; Lot (`code`); StockReserve, SerialNumber (posteriores) | 1–2 |
| **Sales** | Presupuesto → pedido → albarán (modelo `Order` unificado, lado venta), previsiones, equipos comerciales | Order, Item, OrderVersion, ItemRevision, DeliveryNote, OrderPrevisions | 2 |
| **Purchasing** | Pedido de compra, recepciones, costes reales/portes, compra desde venta | Order (lado compra), Receiving, ReceivingLine | 3 |
| **Invoicing** | Facturas venta/compra, agrupadas, abonos, rectificativas, tickets de caja | Invoice, InvoiceLine, Cash, CashBalance | 2–3 |
| **Treasury** | Efectos, remesas SEPA (pain.008/001), impagados, caja | Effect, Remittance, Mandate | 4 |
| **Accounting** | Plan contable, ledger→asientos, amortizaciones, balances, extractos (maestro `AccountingAccountType` vive en Admin; Accounting lo **lee**) | AccountingAccount, Seat, SeatLine, Amortization | 4 |
| **Tax** | Ámbitos fiscales, SII, VERI*FACTU, credenciales por tenant (maestro `VatType` vive en Admin; Tax lo **lee**) | SiiCredential, SiiReport | 4 |
| **Portal** | Tienda B2B, carrito, presupuestos/pedidos de cliente, roles cliente, chat por obra | Cart, roles cliente, ChatRoom | 5 |
| **Projects** | Proyectos, órdenes de trabajo, producción, SAT, tareas/incidencias | Project, WorkOrder, SatTicket, Task | 6 |
| **HR** | Empleados, tipos de contrato, fichajes, planning, vehículos (calendarios vía Calendar) | Employee, ContractType, TimeEntry | 6 |
| **Calendar** | Tipos de jornada y calendarios laborales 1:1 por sede; rejilla anual | DayType, WorkCalendar, WorkCalendarDay | 6 |

`Support/` (sin dominio): formato es-ES, dinero/decimales, importe en letras
(`MoneyToWordsEs`), IBAN/BIC, fechas. `Shared` conceptual: `NumberingService`,
`NumberingPattern` (patrones JSON por company + `doc_type`) y branding de
documentos viven en **Admin** (configuración por empresa). Catalog (y docs
futuros) consumen el motor; el CRUD de patrones de producto se expone bajo
Module `products` / Functionality `product-patterns`, y los de códigos del
vínculo comercial (`doc_type` `customer` / `provider`) bajo Module `companies` /
Functionalities `customer-patterns` / `provider-patterns`.

`Module` y `Functionality` (Admin) son la primera excepción real a R-TEN-01: catálogo
**global**, sin `company_id`. `Module` es la unidad SaaS-activable (tres capas:
catálogo Active/Inactive + elegibilidad `company_module_authorizations` +
activación `company_modules`). `Functionality` es la unidad de permiso y de
entrada de menú. **Company** (Admin) es el tenant. Detalle: [kernel.md](kernel.md)
y [architecture.md](architecture.md) R-AUT-07/R-AUT-08.

> Absorbed: `Partners` y `Banks` como dominios PHP separados — código y fichas en Admin
> (`c2026-11-12-admin-sole-domain`).

## 2. Matriz de dependencias (quién usa a quién)

`D` = dependencia directa permitida (lectura/Actions). `E` = solo por eventos.
Fila = dominio que depende; columna = dominio del que depende.

| ↓ usa → | Admin | Catalog | Inventory | Sales | Purchasing | Invoicing | Treasury | Accounting | Tax | HR | Calendar |
|---|---|---|---|---|---|---|---|---|---|---|---|
| **Admin** | — | D | | | | | | | | D⁵ | |
| **Catalog** | D | — | | | | | | | | | |
| **Inventory** | D | D | — | | | | | | | | |
| **Sales** | D | D | D | — | | | | | | | |
| **Purchasing** | D | D | D | D¹ | — | | | | | | |
| **Invoicing** | D | D | E² | D | D | — | | | | | |
| **Treasury** | D | | | | | D | — | | | | |
| **Accounting** | D | | | E³ | E³ | E³ | E³ | — | | | |
| **Tax** | D | | | | | D | | | — | | |
| **Portal** | D | D | D | D⁴ | | D | | | | | |
| **Projects** | D | D | D | D | D | D | | | | | |
| **HR** | D | | | | | | | | | — | D⁶ |
| **Calendar** | D | | | | | | | | | | — |
| **Platform** | D | | | | | | | | | | |

1. Compra desde venta (envío directo de fábrica) — comparte el modelo `Order`.
2. Facturar albarán ajusta stock SOLO vía eventos/Actions de Inventory.
3. **Toda la contabilidad se alimenta por eventos** (R-LED-02): ningún dominio llama a
   Accounting directamente para escribir; Accounting escucha.
4. El portal desemboca en el motor estándar de pedidos de Sales (borrador + notificación).
5. Admin → HR = D: lectura RO de periodos `Employee` en la ficha Edit de User
   (tab Empleos, R-TEN-10); sin mutaciones desde Admin.
6. HR → Calendar = D: Module `rrhh` expone menú/permisos y UI `/admin/rrhh/*` sobre
   modelos del dominio Calendar (DayType, WorkCalendar); HR no posee el núcleo.
7. Inventory → Catalog = D. Store y el mapa no leen Product. El
   kardex (`c2026-12-23-inventory-stock-kardex`), las existencias
   (`c2026-12-24-inventory-stock-inventory`) y el alta
   (`c2026-12-24-inventory-stock-entry`) y el histórico
   (`c2026-12-25-inventory-stock-history`) leen Product
   (`stock_management`, unidad, nombre).

Una dependencia que no esté en esta matriz **no se puede introducir** sin actualizar este
documento en el mismo PR y validar que no crea ciclos.

## 3. Cadenas de eventos canónicas (vinculaciones)

Las cadenas de efectos entre dominios, con su evento y quién escucha. Todo módulo nuevo que
participe en una cadena añade aquí su fila (playbook §6).

| Evento (emisor) | Listeners (dominio → efecto) |
|---|---|
| `OrderConfirmed` (Sales) | Inventory → reservar stock · Sales → numerar pedido (ya en Action) · Notifications |
| `DeliveryNoteIssued` (Sales) | Inventory → salida de kardex · Portal → notificar cliente |
| `ReceivingCompleted` (Purchasing) | Inventory → entrada kardex · Catalog → recalcular coste real/comercial (portes) |
| `InvoiceRegistered` (Invoicing) | Accounting → LedgerGenerator (asiento venta/compra) · Treasury → `Effect::generateForInvoice` (plazos, días de pago, meses exentos) · Tax → encolar SII/VERI*FACTU |
| `InvoiceRectified` (Invoicing) | Accounting → asiento rectificativo · Inventory → reintegro stock · Tax → SII |
| `CashTicketClosed` (Invoicing) | Accounting → CashSeatService |
| `EffectPaid` / `EffectUnpaid` (Treasury) | Accounting → EffectSeatService (diario DG) · Notifications |
| `RemittanceSettled` (Treasury) | Accounting → RemittanceSeatService · Treasury → estados de efectos |
| `TenantProvisioned` (Platform) | Admin → seeds de series/patrones/roles · Accounting → plan contable base · Inventory → almacén por defecto |
| `ModuleToggled` (Platform/Admin) | Admin → recomputar menú/permisos efectivos |

## 4. Reglas de crecimiento del mapa

1. Dominio nuevo → fila+columna en la matriz, capa asignada, ficha en `docs/modules/`.
2. Prohibidos los ciclos de dependencia directa (`D`); si aparecen, uno de los sentidos se
   convierte en evento (`E`).
3. Si dos dominios se llaman constantemente entre sí, es señal de que la frontera está mal
   trazada: proponer fusión o re-partición vía OpenSpec, no parchear.
4. Los tests de arquitectura ([tooling.md](tooling.md)) verifican mecánicamente lo que
   pueden (imports entre dominios); esta matriz es la fuente de verdad que configuran.
