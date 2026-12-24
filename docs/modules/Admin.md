# Módulo Admin — catálogo, RBAC, shell, Company y Bank

> Ficha playbook §1. Incluye platform-roles, company-custom-roles, company-role-assignment,
> form-kit, platform-console-mvp, shell-navigation, `c2026-10-28-shell-topbar` y
> **`c2026-11-12-admin-sole-domain`** (absorbe Partners/Banks: único dominio PHP Admin,
> Functionalities bajo `/admin`).

## Propósito y alcance

**Entra:** catálogo global `Module` / `Functionality`; Spatie Teams; Super Admin;
elegibilidad + activación; menú R-AUT-08; roles de empresa `manager`/`guest`; sync de
permisos del manager; CRUD roles de plataforma y custom tenant; asignación User↔rol
local; kit Form MVP; consola plataforma MVP (tenants perímetro); **shell**: Dashboard
fijo, logos ERP+company, bloque Configuración SA (AdminOnly sin exigir
authorized∩enabled), bypass `EnsureModuleIsActive` solo AdminOnly+SA (perímetro de
datos intacto); **Company** (tenant / Mis Empresas); **Bank** (catálogo global).

**No entra:** facturación SaaS (Cashier/Stripe/cuotas); ver todas las companies sin
vínculo; invitar miembros no vinculados; engorde completo CustomerProvider
(riesgo/pagos/SII…); engorde adicional del CC (contactos, portal; **no** las
direcciones N ya cubiertas por `WorksiteLocation` ni el pool
`worksite_provider_tariffs`); pedido/snapshot de precios (F5);
Wysiwyg/Dropzone; menú/Index/CRUD genérico de Funcionalidades; soft delete de módulos
shell (`configuracion` (+ Basics `dashboard`/`cuenta`/`usuarios`/`empresas`));
`BankAccount` / sync SWIFT automático.

## Entidades / infra RBAC

| Pieza | Notas |
|---|---|
| `Module` / `Functionality` | Catálogo global |
| `CompanyModuleAuthorization` / `CompanyModule` | Capas 3 y 2 |
| `Company::forUser` | Scope perímetro `user_companies` (SA inclusive) |
| Modules Basic `dashboard`/`cuenta`/`usuarios`/`empresas` | Menú PDF mínimo |
| Roles Spatie `manager` / `guest` | Plantilla universal + copia local |
| Roles plataforma / custom | Admin CRUD / company CRUD |
| Index roles plataforma | ServerTable (name, description, universal, Acciones Edit + Delete confirm si `can_delete`); Super Admin fuera; CTA Crear → `/settings/roles/create`; Create = solo metadatos (name, description, universal; `permissions` prohibited); Edit ancho completo estilo v1 (anclas Module + cards Functionality; plegar/desplegar todos; `ScrollToTop`); matriz = canónicos + custom (`{functionality}.*`, sin `*.access`); permisos por toggle async (`patchJson`) + auto `{module}.access`; Guardar = solo descripción; CTA Copiar (≥2 companies Active, no universales; destinos perímetro sin sesión; permisos = intersección origen ∩ catálogo tenant destino; versionado nombre); plantillas `manager`/`guest` no borrables pero matriz editable; materialización locales siempre `universal=false`; manager local sigue por sync |
| `AssignCompanyRole` | Cualquier rol local; un rol por company |
| Functionality `roles` / `company-roles` | Plataforma / Module `usuarios` |
| Create roles empresa | Metadatos name+description (`RoleMetadataFields` sin universal); sin matriz; authz `company-roles.create`; POST → `company_id` sesión + `universal=false` → redirect Edit; CTA Index → `/users/company-roles/create` |
| Edit roles empresa | Espejo Edit plataforma: layout anclas/cards; name readonly; Guardar = solo descripción; matriz = catálogo autorizados∩activos∩¬AdminOnly (canónicos+custom); toggles async `patchJson` + `{module}.access`; `manager` local `permissions_readonly`; Index con `company-roles.view` (sin exigir manager; delete sí); sin copy tenant; `can_edit=!universal`; universales bloqueados en edit/toggle; Actions refuerzan perímetro CurrentCompany |
| Consola plataforma | Companies Index (CTA) + authorizations scoped |
| Shell navegación | Dashboard + Configuración SA; seed ACME; post-login → dashboard |
| Menú pilares | Empresas (Mis empresas → `/companies`; **Delegaciones** → `/companies/delegations`, Functionality `delegations`; **Directorio** → `/companies/company-directory` grid+aside sectores OR, Active+NIF+≥1 sector, `company-directory.view`; excepción ServerTable; **Centros de trabajo** → `/companies/workplaces` ServerTable, Functionality `workplaces`; **Clientes** → `/companies/customers` ServerTable, Functionality `customers`; **Patrones de clientes** → `/admin/companies/customer-patterns`, Functionality `customer-patterns`, tras Clientes; **Proveedores** → `/admin/companies/providers` ServerTable (`customer_id` = sesión), Functionality `providers`, tras Patrones de clientes; **Patrones de proveedores** → `/admin/companies/provider-patterns`, Functionality `provider-patterns`, tras Proveedores; **Configuración de la empresa** → `/companies/company-settings` hub onboarding, Functionality `company-settings`), Usuarios (Usuarios empresa→`/users/company-users` ServerTable `user_companies`×sesión; Todos los usuarios→`/users/all-users` directorio `is_public=true` + máscara notificación; `company-users.*` / `all-users.view` (Index; `.viewAny` = detalle); Members legacy sigue para asignación de rol), Configuración SA (Módulos/Roles/Permisos/Países/Monedas/**Conversión monedas**/Bancos/Unidades/**Tipos de movimiento**/Sectores/Métodos de pago/Tipos de IVA/Grupos contables/**Contenidos**/**Galería**/**Cuentas**; sin ítem genérico Funcionalidades). Bancos: entidad Admin |
| Contenidos (Content) | Kinds Help\|Article; Create: name+kind; **Help exige `code` explícito** `{scope}.{field}` (sin slugify); Article → auto-slug; Inactive; Edit real (`RecordSummary`+form; kind/code inmutables; Eliminar); `company_id` null; soft delete; **sin** BelongsToCompany; `contents.*`; Index toggle→Edit→Delete; HelpTip + `FormHelpScope`/`Field` auto `{scope}.{field}` (NIF `companies.nif`); **Fase 2:** Wysiwyg Article inserta `<img>` desde Galería (`enableGalleryInsert`; no Help); **video opcional** en update (Help y Article; `[]` válido); fixture+seeder+`contents:export-help`; published_* = futuros. V-07/V-08 sí; R-TEN-05 N/A; E2E N/A |
| Galería (MediaAsset) | Functionality `gallery` bajo `configuracion` (tras Contenidos); `/settings/gallery`; grid 6 cols (excepción ServerTable); Index carga completa (sin paginar; revisable); UI gated `can.create/update/delete`; multi-upload + name+alt+URL; crop/resize cliente (`react-easy-crop`, pan+zoom; ayuda + ratios) → **copia**; **Fase 2/2b/3:** `GET admin/gallery/picker` JSON (`q`/`page`/`per_page`, `{assets,meta}`) + `Form/MediaPicker` reutilizable; único consumidor actual = Wysiwyg Article (`enableGalleryInsert`); `company_id` nullable (altas/copias plataforma null; upload empresa bloqueado); soft delete (+ borra fichero); **sin** BelongsToCompany; `gallery.*`; ≠ UserImage. V-07/V-08/V-21 sí; R-TEN-05 sí (no-null); E2E N/A |
| Cuenta vs ficha user | Module `cuenta`: Mi cuenta (slug Functionality `profile`) → `/account` histórico + CTA renovar/mejorar (no ficha User); renovación `/account-renew` + `AccountCatalogGrid`; Mis módulos → company-modules. Ficha self `/account/profile*` solo desde avatar topbar; AsideNav sin highlight en `/account/profile*`; menú lateral sin href `/account/profile` |
| CompanyAccount | Vínculo SaaS Company↔Account; `BelongsToCompany`; status Pending/Active/Expired/Cancelled; ≤1 Active; alta vía `CreateCompany`→`AssignDefaultCompanyAccount`; renovación `RenewCompanyAccount` (`profile.update`); job `company-accounts:expire` diario; middleware gate 403+CTA → `admin.account.renew`; whitelist histórico/renew/select/logout; `admin.accounts.renewal` → redirect `admin.account.renew`. V-16/V-18/V-20/V-21; R-TEN-05 sí; E2E N/A |
| Company (Mis Empresas) | Tenant sin `BelongsToCompany`. Index ServerTable; Create name/tradename/nif/status (sin jerarquía ni sectores ni excerpt/description ni monedas); slug auto; Edit tabs Info/Imágenes/**Jerarquía**/Sectores; tab Info = identidad + `excerpt`/`description` multi-idioma (`LangTabs`; Textarea ≤1000; `Form/Wysiwyg` TipTap; HTML allowlist al guardar) + **sección Monedas** (pivote `company_currencies`: N permitidas + 1 default; sync propio `PUT …/currencies`; `companies.update`; sin tab Monedas); tab Sectores = N:N Active (`company-sectors.view` ver / `.update` sync; sin menú lateral); `parent_id` nullable (1 padre o ninguno, N niveles, anti-ciclo; solo vínculo `user_companies`); logo POST `admin.companies.logo`; rutas `/companies`; al crear: roles manager/guest + vínculo creador + `company_accounts` Active. V-18/V-20 sí (readiness + Auditable sync); V-07/V-08 no (sin Functionality monedas); R-TEN-05 sí; E2E N/A |
| Delegaciones | Functionality `delegations` bajo Module Basic `empresas`; CRUD `/companies/delegations*` (Index ServerTable hijas de sesión; Create/Edit distintos de Mis empresas); Delegación = Company con `parent_id` = matriz de sesión; alta: NIF + ≥1 Workplace **de la matriz** vinculado (nuevo y/o existentes vía pivote; **sin** `company_id` = hija; **sin** monedas exigidas); Edit Info = identidad + **sección Monedas** propia; tab Centros = `<ServerTable>` sedes vinculadas (geo/fecha + **sede preferida** `is_preferred_seat` ≤1 opcional; sin columna `is_preferred`; Edit row → Workplace; vacío → copy de ayuda hacia Centros, sin CTA botón); **sin** `company_accounts`; switcher/select/login solo matrices; sesión no matriz → CRUD rechazado; V-07/V-08 no nuevos (sin Functionality sede); V-21 sí; R-TEN-05 perímetro matriz; E2E N/A |
| Directorio empresas | Functionality `company-directory` bajo `empresas`; Index `/companies/company-directory` (aside sectores Active OR + grid cards; sort name/recientes; paginación; **sin** ServerTable); Show informativo sin CTA contactar/cliente-proveedor; universo Active+NIF+≥1 sector; Policy `viewAnyCompanyDirectory` ≠ `forUser` Mis empresas |
| Workplace (Centros de trabajo) | `BelongsToCompany`; CRUD `/admin/companies/workplaces` ServerTable + Create/Edit = sedes de la **company de sesión** (grupo societario: matriz; Index no lista sedes de tuteladas). Dirección embebida `address`/`cp`/`town_id`; `featured` Principal ≤1/company; status Active/Inactive; Edit: mapeo N:N Delegaciones (solo matriz). **Change `c2026-12-09-commercial-link-workplaces`:** tab Centros de trabajo en Edit Cliente/Proveedor lista/gestiona sedes con `company_id` = **contraparte**; lectura circuito.view (`customers.view`/`providers.view`) + `workplaces.view`; mutación circuito.update + tutora (`isTutoredByCurrentCompany`) o sesión=contraparte + `workplaces.create\|update\|delete`; modal MVP sin Delegaciones; rutas nested `/admin/companies/customers\|providers/{}/workplaces*`. Functionality `workplaces`; ≠ Worksite; V-07/V-08 sí (maestro); tab CP sin Functionality nueva; R-TEN-05 Index; R-TEN-10 tab CP |
| CustomerProvider (Clientes comerciales) | Slice pricing: `BelongsToCompany` (`companyIdColumn` → `provider_id`) + Auditable; vínculo `provider_id` → `customer_id`; unique `(provider_id, customer_id)`; `pricing_mode` `none`\|`discount`\|`margin`; **sin** `margin_rate`/`discount_rates` libres; pools N+default `customer_provider_tariffs` + `customer_provider_profit_margins` (% desde maestros Catalog); CRUD `/companies/customers`; Functionality `customers` + `customers.*`; menú Clientes; V-07/V-08/V-20; R-TEN-05 por `provider_id`; Fases 1–4 hechas (motor `ResolveStartingSalePrice`); Fase 5 backlog. **Change `c2026-12-11-commercial-link-customer-profit-margins`:** radio modalidad en General cliente; tabs Tarifas/Márgenes condicionados; rutas `/admin/companies/customers/{cp}/profit-margins*`. **Change `c2026-12-10-commercial-link-customer-tariffs`:** tab **Tarifas** Edit cliente. **Change `c2026-12-10-commercial-link-worksite-tariffs`:** pool CC×provider + cascada. **Change `c2026-12-08-customers-providers-link`:** flags `b2b`/`b2c`; Create sin pricing; Edit = `RecordEditLayout`; **Proveedores** sin UI tarifas/márgenes; R-TEN-05; V-07/V-08/V-20 |
| Códigos del vínculo comercial | Change `c2026-12-09-commercial-link-codes`. 6 columnas nullable en `customer_providers`: `customer_code` / `customer_numbering_pattern_id` / `legacy_customer_code` (mitad del proveedor de la fila, `provider_id`) y `provider_code` / `provider_numbering_pattern_id` / `legacy_provider_code` (mitad del cliente, `customer_id`); FKs a `numbering_patterns` `nullOnDelete`. Unique compuestos por polo `(provider_id, customer_code)`, `(provider_id, legacy_customer_code)`, `(customer_id, provider_code)`, `(customer_id, legacy_provider_code)` (NULL no colisiona) + validación app con `withTrashed`. Por lado **XOR** patrón/código emitido ↔ legado (sin código manual suelto). Efectivo `effectiveCustomerCode()` / `effectiveProviderCode()` = código ?? legado ?? id de la Company del polo. UI solo en tab **General** del Edit (inicio del card; **sin** tab «Códigos»); Create no asigna. Circuito aislado: Mis clientes edita solo `customer_*`; Mis proveedores solo `provider_*` — la mitad ajena se gestiona en su ficha, no se mezcla. Emisión con patrón Active (`NumberingService` / `UpdateCommercialLinkCodes`); emitido = RO + reset `clear_own_code` (limpia código+FK). Rutas `PUT .../customers/{}/codes` y `PUT .../providers/{}/codes`; authz `customers.update` / `providers.update` (CP ajeno → 404). Patrones: Functionalities `customer-patterns` / `provider-patterns`; menú `customers → customer-patterns → providers → provider-patterns`. Fila dual = códigos independientes. V-07/V-08 sí; V-04 sí; E2E N/A |
| Company tutelada (tutela) | `companies.tutored_by_company_id` (FK nullable a Company tutora, `nullOnDelete`); **≠** `parent_id` (Delegación). Tutelada **operativa** ⇔ `Company::isTutored()` (tutor ≠ null **y** sin `company_accounts` Active); alta solo vía `CreateTutoredCompany` (name, tradename, nif, slug, status Active, tutor = sesión) — **sin** cuenta SaaS, roles tenant, `user_companies` ni autorización de módulos (≠ `CreateCompany`); operable como `customer_id`/`provider_id` de otro tenant; no entra en switcher ni `CurrentCompany`. Ideal SaaS Active ⇒ `tutored_by_company_id` null; **este change no limpia el FK** al activar cuenta (`isTutored()` ya trata Active como no tutelada); limpieza / claim / emancipación = backlog. Backlog: claim verificado, notificaciones al tutelado, listado `*`/tuteladas, edición de identidad en General, pricing en Edit, CC en ficha |
| Usuarios del vínculo comercial (tab Usuarios) | Change `c2026-12-08-commercial-link-users`. Tab **Usuarios** en Edit Cliente y Edit Proveedor (simétrico; componentes compartidos `CommercialLinkUsersPanel` / `CommercialLinkUserDialog`): ServerTable de los users con `user_companies` a la Company **contraparte** del vínculo (`customer_id` en clientes, `provider_id` en proveedores), no a la sesión; columnas nombre+apellidos, cargo (`user_companies.position`), email, teléfonos (todos los `phones` del User, principal primero, separados por coma; solo lectura). Acción **Enviar notificación** siempre visible = stub (toast máscara, sin envío). Rutas nested R-URL-01: `/admin/companies/customers/{customerProvider}/users` y `/admin/companies/providers/{provider}/users` (`table` GET, `store` POST, `{user}` PUT/DELETE); `{user}` solo si está vinculado a la contraparte (404 si no). **Authz (llave A):** `customers.update` / `providers.update` sobre el vínculo; **sin** exigir `company-users.*`; **R-TEN-10** declarado: lectura de contactos de otra Company anclada al vínculo CP del perímetro de sesión (CP ajeno → 404). **Gestión** (CTA «Nuevo usuario» en la barra de acciones con el tab activo, Editar en modal, Eliminar) solo si la contraparte `isTutoredByCurrentCompany()` (tutelada **y** tutor = sesión); comprobación fuera de Gate (Super Admin tampoco gestiona tuteladas ajenas); prop Edit `can.manage_users`. Contraparte con cuenta propia / tutelada por otra → solo listado + Notificar; mutaciones 403. Actions dedicadas (≠ `CreateOrLinkCompanyUser`): `CreateOrLinkTutoredCompanyContact` (email nuevo → User `password` null, `is_admin` false, `status`/`is_public` true; email existente → solo attach con cargo, sin tocar el User; ya vinculado o email soft-deleted → 422), `UpdateTutoredCompanyContact` (name/surname del User + cargo del pivote; email RO), `DetachTutoredCompanyContact` (quita `user_companies`, **no** borra el User). **Sin** roles ni permisos Spatie ni cuenta SaaS: el contacto no obtiene acceso ERP por esta vía. **Change `c2026-12-09-commercial-link-user-contacts`:** modal **edit** reutiliza `ContactsEmailsPanel` (emails adicionales + phones); create sin panel; email principal RO; show + nested `…/users/{user}/emails*` y `…/phones*` bajo CP (≠ `company-users/…`, que exige membresía CurrentCompany); authz = tutora + circuito.update; Actions UserEmail/Phone con company = contraparte. Sin Functionality nueva (V-07/V-08 no); E2E N/A |
| Worksite (UI «Centros de coste») | Maestro Company-owned (`c2026-12-08-worksites-master`); código `Worksite` / `worksites`, label UI «Centros de coste» (es/en/ca: Centros de coste / Cost centers / Centres de cost): `BelongsToCompany` (`company_id` = company de sesión/matriz) + Auditable + softDeletes; `name`, `slug` (`UniqueSlug` por company con `withTrashed`, regenera al renombrar como Workplace), `billing_center` bool default false (informativo; varios por company permitidos), status Active/Inactive; **sin** `customer_provider_id`/`provider_id`/`discount_rates`/`margin_rate`; cualquier CustomerProvider con `provider_id` = `company_id` puede referenciarla (pactados por centro de coste); CRUD `/admin/companies/worksites` (ServerTable + Create/Edit + toggle status + soft delete); Functionality `worksites` + `worksites.*` bajo `companies`; menú «Centros de coste» inmediatamente tras Centros de trabajo (`workplaces → worksites → customers`); ≠ Workplace; V-07/V-08/V-20; R-TEN-05. Edit: tab General + tab **Direcciones** (`WorksiteLocation`) y barra con «Añadir dirección» (siempre) + «Eliminar» CC (ConfirmDialog → soft delete → Index). **Change `c2026-12-09-commercial-link-worksites`:** tab Centros de coste en Edit Cliente/Proveedor lista CC con `company_id` = **contraparte**; lectura circuito.view + `worksites.view`; **create** circuito.update + `worksites.create` + perímetro (contraparte **tutelada** → cualquiera; cuenta propia → sesión=contraparte) y **status forzado Active**; **lifecycle** (edit/toggle/delete) solo tutora o sesión=contraparte + `worksites.update\|delete`; props `can.create_worksites` / `can.manage_worksites`; modal MVP (name + billing_center); rutas nested `/admin/companies/customers\|providers/{}/worksites*`; Index sesión **no** lista CC de tutelada (R-TEN-05); R-TEN-10 tab CP; tab sin Functionality nueva (V-07/V-08 no); E2E N/A. **Change `c2026-12-10-commercial-link-worksite-tariffs`:** pool `worksite_provider_tariffs`; modal Acciones tab CC Edit cliente. **Change `c2026-12-11-commercial-link-worksite-profit-margins`:** pool `worksite_provider_profit_margins`; modal márgenes Acciones CC si `pricing_mode=margin`; botón Acciones gated por modalidad (`none` oculto / `discount` tarifas / `margin` márgenes); cascada margin CC→CP→PVP. **Change `c2026-12-20-worksites-master-sin-pricing-venta`:** Edit maestro sin tab Tarifas/Márgenes ni props de pool; mutación/listado pool CC×provider solo commercial-link (sesión=proveedor, CC de contraparte); rutas nested `/admin/companies/worksites/{id}/tariffs*` y `.../profit-margins*` se mantienen para el modal. Backlog: engorde de obra |
| WorksiteLocation (Direcciones de centro de coste) | `c2026-12-08-worksite-locations`: N direcciones por Worksite (`worksite_locations`); `company_id` denormalizado del padre (`BelongsToCompany`) + `worksite_id` (FK cascade al forceDelete del padre) + Auditable + softDeletes; `address` (requerido), `cp`, `town_id` (cascada geo reutiliza `workplaces/geo/*`, abierta a `worksites.create` **o** `worksites.update`); `featured` UI **Principal** ≤1 por Worksite entre no eliminadas (primera = principal; marcar una desmarca la anterior; sin auto-promoción tras borrar); status Active/Inactive (sin columna en listado); CRUD en el tab Direcciones del Edit sesión: ServerTable (columnas Dirección, CP, Población, Provincia, País + fecha alta + principal; filtros string) + mass + modal; rutas `admin.worksites.locations.*` bajo `/admin/companies/worksites/{worksite}/locations`; **sin** Functionality ni menú propios (`worksites.*`); V-20; R-TEN-05. **Change `c2026-12-09-commercial-link-worksite-locations`:** drill-down Direcciones en tab CC de Edit Cliente/Proveedor (lista CC ↔ locations del CC; modal CC **sin** locations); rutas nested `/admin/companies/customers\|providers/{}/worksites/{worksite}/locations*`; lectura circuito.view + `worksites.view`; **create** abierto en tutelada (espejo CC) / cuenta propia = dueño; **lifecycle** (edit/toggle/delete/bulk) solo tutora\|propia; reusa Actions + `WorksiteLocationsPanel`/`Dialog` parametrizados; Edit sesión intacto; V-07/V-08 no; E2E N/A; R-TEN-10. Consumo de la principal en documentos = change futuro |
| CustomerProductPrice (Precio pactado) | Fase 3: importe fijo producto × `customer_provider_id` × `worksite_id` nullable (obra con `company_id` = `provider_id` del CP); **sin** `provider_id`/`currency_id` (tenant vía CP; moneda = `Product::currentPrice`); Auditable + softDeletes; unicidad de alcance en Action; helper `LookupCustomerProductPrice`; Actions Create/Update/Delete; **sin** UI/Functionality/rutas (V-07/V-08 no); R-TEN-05 vía scope `current_provider` |
| ResolveStartingSalePrice (precio de partida) | Fase 4: servicio `Admin\Support` que orquesta Lookup F3 + ficha efectiva (`ResolveEffectiveCustomerPricing(CP, ?Worksite)`: modos `discount` y `margin` → cascada default CC×provider → default CP → PVP; expone `tariff_id` / `profit_margin_id` del maestro efectivo, null si PVP; `source`/`sheet_source` `worksite`\|`customer`\|`pvp`) + PVP; si no hay pactado y hay maestro, `LookupPremiumProductRate` sustituye el % por el Producto Premium de ese maestro×producto; Worksite opcional para pactado y para ficha; resultado tipado (`resolved_price`, `currency_id`, `origin`, `warning`/`missing_pvp`, `breakdown` **solo proveedor**, % efectivamente aplicado); descuento/margen sobre PVP (decimal3); sin HTTP/UI; F5 enganche pedido pendiente |
| CustomerProviderTariff (pool tarifas cliente) | `customer_provider_tariffs`: N tarifas por CP + `is_default` ≤1; Auditable + softDeletes; sin copiar `discount_rate`; tenant vía CP.`provider_id`; Actions assign/setDefault/detach (sync `pricing_mode` none↔discount); rutas solo customers; V-20; R-TEN-05; E2E N/A |
| CustomerProviderProfitMargin (pool márgenes cliente) | `customer_provider_profit_margins`: N márgenes por CP + `is_default` ≤1; Auditable + softDeletes; sin copiar `margin_rate`; tenant vía CP.`provider_id`; Actions assign/setDefault/detach (sync `pricing_mode` none↔margin); rutas `/admin/companies/customers/{cp}/profit-margins*`; solo Edit cliente; V-20; R-TEN-05/07; E2E N/A |
| WorksiteProviderProfitMargin (pool márgenes CC×provider) | `worksite_provider_profit_margins`: N márgenes por (worksite, provider) + `is_default` ≤1; Auditable + softDeletes; sin copiar `margin_rate`; `provider_id` = CurrentCompany en mutaciones; Actions assign/setDefault/detach (**sin** sync `pricing_mode` CP); rutas `admin.worksites.profit-margins.*`; authz commercial-link manage (sesión=proveedor, CC de contraparte; no dueño del CC de sesión); UI modal desde Acciones tab CC Edit cliente si `pricing_mode=margin` (**sin** pestaña en Worksites/Edit); cascada resolve margin CC→CP→PVP; V-20; R-TEN-05/07; E2E N/A |
| WorksiteProviderTariff (pool tarifas CC×provider) | `worksite_provider_tariffs`: N tarifas por (worksite, provider) + `is_default` ≤1; Auditable + softDeletes; sin copiar `discount_rate`; `provider_id` = CurrentCompany en mutaciones; Actions assign/setDefault/detach (**sin** sync `pricing_mode` CP); rutas `admin.worksites.tariffs.*`; authz commercial-link manage (sesión=proveedor, CC de contraparte; no dueño del CC de sesión); UI modal Acciones tab CC Edit cliente si `pricing_mode=discount` (**sin** tab en Worksites/Edit); V-20; R-TEN-05/07; E2E N/A |
| Configuración de la empresa (hub) | Functionality `company-settings` bajo `empresas`; Index `/companies/company-settings` (progreso + tabs Identidad\|Sedes\|**Monedas**; `?wizard=1` asistente); readiness = nif+logo+≥1 workplace Active+**moneda por defecto** (`total_steps`=3); sync monedas `PUT company-settings/currencies` (sesión); post-`CreateCompany` (onboarding o Mis empresas) session `company_setup.show_modal` → modal CTA hub + «Ahora no» (dismiss→dashboard); banner shell mientras incomplete; soft-gates sin muro. V-07/V-08/V-18 sí; E2E N/A |
| Sectores (Sector) | Catálogo global plano (sin `company_id`); soft delete; status active/inactive; name JSON traducible (Spatie); Index ServerTable (name; sin columna Estado) + Acciones toggle→Edit→Delete; modales Create/Edit con LangTabs; Active-first+name; Functionality `sectors` + `sectors.*`; Configuración→Sectores; pivot `company_sector`; `SectorsSeeder` **19 secciones NACE A–S** (ES/EN/CA; sin T/U; upsert; no borra slugs legacy); Index no importa. V-07/V-08 sí; E2E N/A |
| Métodos de pago (PaymentMethod) | Catálogo global plano (sin `company_id`/code/`accounting_account_id`); soft delete; status active/inactive; name JSON traducible (Spatie); Index ServerTable (name; sin columna Estado) + Acciones toggle→Edit→Delete; modales Create/Edit con LangTabs; Active-first+name; Functionality `payment-methods` + `payment-methods.*`; Configuración→Métodos de pago; sin pivot empresa; `PaymentMethodsSeeder` **12 ids 1–12** (ES/EN/CA; Active; upsert por id; no borra ajenos; `php artisan db:seed --class=PaymentMethodsSeeder`; no en DatabaseSeeder; Index no importa). V-07/V-08 sí; E2E N/A |
| Bank | Catálogo global (sin `company_id`); softDeletes; Functionality `banks` + Spatie `banks.*`; Index Configuración→Bancos; SWIFT pad 11; `eu_code` unique |
| Index Usuarios empresa | ServerTable name/surname/email; toggle `users.status`; eliminar = detach `user_companies` (no borra User); CTA Crear → `/users/company-users/create`; fila Edit → ficha `Users/Edit`; vista rápida (ojo+nombre → Sheet + `UserProfileReadout`, Editar si `update`) |
| Create Usuarios empresa | Alta/vínculo `CreateOrLinkCompanyUser`; email required; `is_admin=true`; `is_public` (default true); password solo si «enviar credenciales»; rol = universales ∪ locales (Super Admin solo si actor SA); mails = máscara flash; POST → Edit; authz `company-users.create` |
| Edit User unificado | Misma página Inertia `Users/Edit` vía `/account/profile` (self, breadcrumb `perfil` ≠ menú Mi cuenta) y `/users/company-users/{user}/edit` (ajeno); `RecordEditLayout` + `RecordSummary` + tabs Perfil/Contraseña/Emails-tels/Imágenes/Documentos/Empresas/**Empleos** (RO multi-company si ≥1 periodo; R-TEN-10; sin `employees.view`); `UserProfileReadout` RO (avatar/nombre/email; emails+copiar sin observación; tels; empresas vinculadas si hay; sin NIF/fecha/activo/público); Contraseña solo self (ni SA); `is_public`/`status` vía `UserProfileAuthorization` (self o permiso TBD); authz ajeno `company-users.update` + perímetro |
| User companies (membership) | Tab Empresas: ServerTable de `UserCompany` (todas las companies del user); cols nombre/posición/departamento/fecha alta; edit modal posición/departamento; delete = detach vínculo (no borra User/Company); última company OK; self detach de sesión → otra company (menor id) o logout; sin CTA alta; Policy viewAny/update/delete = self o `updateCompanyUser`; rutas `admin.profile.companies.*` / `admin.company-users.companies.*`; ≠ Empleo |
| User emails adicionales | Tab contactos: col. emails (`UserEmail` N/user; cards + modal alta; mailto/copiar/eliminar; sin edit); `user_emails.email` unique global; ≠ principal; Policy create/delete = self o `updateCompanyUser`; Action + perímetro company; rutas `admin.profile.emails.*` / `admin.company-users.emails.*` |
| User phones | Tab contactos col. teléfonos: tabla polimórfica `phones` (`Phone` morph; UI/API solo User); cards + modal alta/edición; tel/copy/WhatsApp/primario/edit/delete; badge verificación solo informativo; `country_id` null; unique owner+e164; Policy create/update/delete/markPrimary = self o `updateCompanyUser`; Actions + perímetro; rutas `admin.profile.phones.*` / `admin.company-users.phones.*` |
| User images | Tab Imágenes (tras emails/tels): `UserImage` + disco `public` `users/{id}/images/…`; Dropzone kit + grid/lightbox; featured=avatar readout/topbar; toggle `public` (visible público solo si `user.is_public`); límites 20/1MB jpg|png|gif|webp; Policy upload/delete/featured/public = self o `updateCompanyUser`; soft delete borra fichero; rutas `admin.profile.images.*` / `admin.company-users.images.*` |
| User docs | Tab Documentos (tras Imágenes): `UserDoc` personal (no company) + disco `local` privado `users/{id}/docs/…`; Dropzone pdf/doc/docx/xls/xlsx 20 MB; máx 30/user; listado download authz + delete; Policy upload/download/delete = self o `updateCompanyUser`; soft delete borra fichero; sin share; rutas `admin.profile.docs.*` / `admin.company-users.docs.*`; ops PHP ≥20 MB |
| Index Todos los usuarios | ServerTable global filtrado `is_public=true`; sola acción máscara notificación; sin edit/toggle/delete; vista rápida RO (ojo+nombre → Sheet, sin Editar) |
| Unidades (Unit) | Catálogo global plano (sin `company_id`); soft delete; status active/inactive; `is_default` ≤1 (Action `SetDefaultUnit`; seed slug `unidad`); **delete de la default bloqueado**; Index ServerTable (name, symbol, columna Por defecto con Star; sin columna Estado) + Acciones toggle→Edit→Delete; CTA «Unidad por defecto» + modal Select Active (`PUT …/units/default`, `units.update`); modales Create/Edit (sin checkbox default); symbol max 4; name unique; Functionality `units` + `units.*`; Configuración→Unidades; `UnitsSeeder` datos v1 (IDs/status preservados; sin translations); Index no importa. V-07/V-08 sí; E2E N/A |
| Tipos de movimiento (`StockMovement`) | Catálogo global plano (sin `company_id`); soft delete; status Active/Inactive; acronym único, name, sign `s`/`r`/`x`/`y`; acronym y sign inmutables tras alta; Index ServerTable + Acciones toggle→Edit→Delete; modales Create/Edit; **no borrar** sembrados `EM`/`SM`/`TA`/`DI` ni tipos con líneas de kardex; Functionality `stock-movements` + `stock-movements.*`; Configuración→tipos; rutas `/admin/settings/stock-movements*`; seeder de 4 básicos (Index no siembra). Change `c2026-12-23-inventory-stock-kardex` (archivado). V-07/V-08/V-20/V-21 sí; R-TEN-05 N/A; E2E N/A |
| Cuentas SaaS (Account) | Catálogo global plano (sin `company_id`); soft delete; status active/inactive; name/slug/description/rate/duration/`is_default`; Index ServerTable (name, rate, duration, default; sin columna Estado) + Acciones toggle→Edit→Delete; modales Create/Edit; **una sola default**; delete de la default bloqueado; Functionality `accounts` + `accounts.*`; Configuración→Cuentas; `/settings/accounts/renewal` → redirect `/account-renew`; `AccountsSeeder` ≥1 Active default (`php artisan db:seed --class=AccountsSeeder`; no en DatabaseSeeder; Index no importa). ≠ Module `cuenta`, ≠ AccountingAccount. V-07/V-08/V-20/V-21 sí; R-TEN-05 N/A; E2E N/A |
| Tipos de IVA (VatType) | Catálogo global por Country (sin `company_id`); FK `country_id` required (selector todos los países); rate decimal(5,2); RE nullable; soft delete; Index plano con columna País+filtro, name, rate, RE; Acciones toggle→Edit→Delete; modales; Active-first+name; Functionality `vat-types` + `vat-types.*`; `VatTypesSeeder` → España id=66 (tras GeographySeeder); Index no importa. V-07/V-08 sí; E2E N/A |
| Grupos contables (AccountingAccountType) | Catálogo jerárquico PGC (sin `company_id`/status); autoreference/code/name/mode; soft delete; Index ServerTable (code, name, level); Create modal (raíz); Edit solo name (code inmutable); Delete bloqueado si hijos; Show árbol desde BD; Functionality `accounting-account-types`; `AccountingAccountTypesSeeder` + `lang/*/fiscal.php`; V-07/V-08 sí; E2E N/A |
| Geografía (Países) | Catálogo global Country→Province→Town (sin `company_id`); soft delete; status active/inactive; Index drill v1+ServerTable; Functionality `countries`; cascada JSON; seeder datos v1 con IDs preservados; `flag` nullable; Indexes sin columna Estado (toggle en Acciones); drill Map/MapPin ≠ Pencil |
| Monedas (Currency) | Catálogo global plano (sin `company_id`); soft delete; status active/inactive (enum `CurrencyStatus`); Index ServerTable (name, code, number, symbol; sin columna Estado) + Acciones toggle→Edit→Delete; modales Create (name, code, number, symbol, status) / Edit (solo name+symbol; `code`/`number` inmutables); symbol max 8; Functionality `currencies` + `currencies.*`; Configuración→Monedas (SA); `CurrenciesSeeder` datos v1 con IDs preservados (EUR=2, USD=5, GBP=67, CHF=95; Active solo EUR/USD/GBP/CHF); Index no importa (sin efecto lateral en GET). Vinculaciones: V-07 sí, V-08 sí, V-09 N/A; E2E N/A |
| Conversión monedas (ExchangeRate) | Catálogo global de cotizaciones (sin `company_id`); soft delete; sin status Active/Inactive; par dirigido `from`→`to` + `rate` decimal(18,6); **sin** `rate_date`; unique (from,to); un par unordered una sola vez; Index ServerTable (par, A→B, B→A) + Acciones Edit→Delete ambos sentidos; Create/Edit dual (CTA rellenar inverso editable); vigente = rate actual (`ResolveExchangeRate`); norma snapshot en docs futuros (aplazada); Functionality `exchange-rates` + `exchange-rates.*`; Configuración→Conversión monedas (tras Monedas); sin seeder/API. V-07/V-08/V-20/V-21 sí; R-TEN-05 N/A; E2E N/A. Changes `…-conversion-monedas` + `…-par-unico` |
| Catálogo Permisos | Index ServerTable (name, Functionality vía prefijo, Acciones Delete custom); Create modal (`{slug}.{sufijo}` único; reserved 5+access); canónicos + `*.access` no borrables; Functionality `permissions` + Policy; sin Edit ni asignación Roles/Users |
| Shell topbar | Bloque 1: collapse izq. / acciones der.; notificaciones/chat stub popover; **notas** = Dialog real `Note`; **favoritos** = popover real `Preference`; perfil+logout |
| Preferencias / favoritos | Modelo `Preference` (`BelongsToCompany` + `user_id`; url path sin host, **≤760** por índice unique utf8mb4 MySQL; solo prefijos `/admin` `/dashboard` `/account`; rechaza `//` protocol-relative; `module_id` nullable vía longest-prefix + `MenuFunctionalityHref`); POST/DELETE `/admin/preferences`; Dashboard CTAs color/icon Module + delete; tope 20/(user,company); sin Functionality menú. V-07 Policy sí / V-08 no; R-TEN-05; E2E N/A |
| Notas internas | Modelo `Note` (solo `user_id`; sin `company_id`/`status`); POST/DELETE `/admin/notes`; modal topbar + badge `notes_count`; post-its dashboard; tope 50/user; V-07 Policy sí / V-08 no; E2E N/A |
| Shell topbar polish | Mini-rail md+ (`erp.aside.collapsed`); móvil off-canvas; flyout B1; logos reducidos; notas=Dialog (excepción vs popover stub) |
| Shell breadcrumb | Bloque 2: `PageBreadcrumb` option (Link) + suboption; Index → `dashboard` |
| Shell action bar | Bloque 3: `ViewActionBar` (Volver con `backHref` fijo o origen, CTAs, delete+confirm); ≠ FormActions / Records/ActionBar |
| Listado Modules | Referencia `ServerTable`: name, color, icon (Lucide + `title`), level (i18n), created_at y Acciones (toggle solo `optional` → Edit → Delete confirm en no-shell; sin Delete en shell; sin columna Estado ni búsqueda avanzada). Inactive permitido también en shell vía UpdateModule. Export xlsx/pdf por el mismo `table` |
| Create Module | Alta con LangTabs (label+explanation; principal required), IconPicker, ColorPicker, Switch status default Active; slug solo servidor + `{slug}.access`; redirect Edit. Kit: `Form/LangTabs`, `ColorPicker`, `IconPicker` |
| Edit Module | Tabs Módulo \| Funcionalidades; form kit; slug inmutable/oculto; level readonly i18n; `backHref=/settings/modules`; RecordSummary; ActionBar Nueva funcionalidad + **Ordenar funcionalidades** (solo con `functionalities.update`) + Delete (no shell) |
| Soft delete Module | Index Acciones + Edit ActionBar; Spatie intacto; shell `configuracion` (+ Basics `dashboard`/`cuenta`/`usuarios`/`empresas`) → 403 |
| Functionalities anidadas | ServerTable (label, name, Acciones toggle→Edit→Delete; sin slug; `exportable=false`); modales Create (name+LangTabs label; slug auto) / Edit (solo label); soft delete sin purge Spatie; `defaultLocale` shared; sin CRUD genérico ni `ModuleForm` |
| Reordenar Functionalities | `c2026-12-08-module-functionalities-reorder`: CTA ActionBar «Ordenar funcionalidades» en Edit Module → modal con cards (label locale actual, fallback `name`) del set completo no eliminado, en orden de menú; DnD `@dnd-kit/core` (asa + teclado espacio/flechas/escape, anuncios i18n); Guardar → `PUT /admin/settings/modules/{module}/functionalities/reorder` JSON `{ordered_ids}` (permutación exacta; 422 si falta/sobra/ajena/duplicada/eliminada) → `ReorderModuleFunctionalities` asigna `sort=(i+1)*10` + `MenuCatalogCache::forget()`; sin full reload (refresca ServerTable + reload parcial `functionalities`/`menu`); authz `functionalities.update` (Policy `reorder`; SA bypass). **No** DnD dentro del ServerTable. **Realign:** `RealignMenuCatalog` solo rellena `sort` NULL desde `FUNCTIONALITY_MAP` (no pisa orden manual; resetear un módulo = poner `sort` a NULL y realinear) |

## Sync manager

Disparadores: autorizar / desautorizar / auto-Basic. **No** al encender/apagar.
AdminOnly nunca entra en el manager. CRUD company-roles no altera permisos del manager
local.

## Vinculaciones — platform-console-mvp

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | No | Sin permisos nuevos |
| V-08 | Sí | Menú grupo Plataforma (labels) |
| V-09 | No | Reutiliza módulo `configuracion` |
| Resto | No | Billing, stock, etc. fuera |
| E2E | N/A | `e2e.md` §4 |

## Vinculaciones — admin-permissions (catálogo Spatie)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | Sí | Reutiliza Functionality `permissions` + Spatie `permissions.*` (ya sembrable) |
| V-08 | Sí | Ítem Permisos → Index catálogo (deja temporal→Roles) |
| V-09 | No | módulo `configuracion` existente |
| R-TEN-05 | N/A | Permission global Spatie, sin `company_id` |
| E2E | N/A | `e2e.md` §4; feature tests del CRUD |

## Vinculaciones — admin-platform-roles-index

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | No | Reutiliza Functionality `roles` / `roles.*` |
| V-08 | No | Menú Roles ya apunta a Index |
| V-09 | No | módulo `configuracion` |
| R-TEN-05 | N/A | Roles plataforma `company_id` NULL |
| E2E | N/A | `e2e.md` §4; feature Index |

## Vinculaciones — admin-countries (geografía)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | Sí | Functionality `countries` + Spatie `countries.*` (cubre Province/Town) |
| V-08 | Sí | Configuración → Países |
| V-09 | No | Reutiliza módulo `configuracion` |
| R-TEN-05 | N/A | Catálogo global; test cross-company “mismo dato” |
| E2E | N/A | `e2e.md` §4; feature CRUD + cascada |

## Vinculaciones — contents-create (c2026-11-16-contents-create)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | Sí | Functionality `contents` + Spatie `contents.*` |
| V-08 | Sí | Configuración → Contenidos |
| V-09 | No | Module `configuracion` existente |
| R-TEN-05 | N/A | Alta `company_id` null; HelpTip no depende de company sesión |
| E2E | N/A | `e2e.md` §4; Features Create/Index/Edit/HelpTip |

## Vinculaciones — contents-video-optional (c2026-11-20-contents-video-optional)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-20 | No | Solo validación Update; sin menú/permisos/módulo |
| E2E | N/A | Feature HTTP |

## Vinculaciones — admin-gallery (c2026-11-20-admin-gallery)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | Sí | Functionality `gallery` + Spatie `gallery.*` |
| V-08 | Sí | Configuración → Galería (tras Contenidos) |
| V-09 | No | Module `configuracion` existente |
| V-21 | Sí | Rutas `/settings/gallery*` bajo configuracion |
| R-TEN-05 | Sí | Activos con `company_id` set; altas Fase 1 solo null |
| E2E | N/A | `e2e.md` §4; Feature HTTP |

## Vinculaciones — admin-gallery-wysiwyg (c2026-11-20-admin-gallery-wysiwyg)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-06 | No | Sin stock/ledger/numeración/doc |
| V-07/V-08 | No | Sin Functionality/menú nuevos (reusa `gallery.*` / `contents.*`) |
| V-09..V-20 | No | Sin módulo/seeder/policy nuevos |
| V-21 | No | Ruta picker bajo `gallery` ya existente |
| R-TEN-05 | Sí (picker JSON) | Aislamiento listado; Feature en GalleryTest |
| E2E | N/A | design D7; Feature + unit sanitizer |

## Vinculaciones — admin-gallery-picker-search (c2026-11-20-admin-gallery-picker-search)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-20 | No | Sin menú/permisos/módulo/seeder nuevos (Fase 2b) |
| R-TEN-05 | Sí (picker) | Perímetro sin cambio; Feature aislamiento + meta |
| E2E | N/A | design D6; Feature + assert fuente modal |

## Vinculaciones — admin-gallery-media-picker (c2026-11-21-admin-gallery-media-picker)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-01..V-20 | No | Solo extracción front `Form/MediaPicker` (Fase 3 A) |
| E2E | N/A | design D6; assert fuente + Features picker/Content |

## Vinculaciones — admin-accounts (c2026-11-21-admin-accounts)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | Sí | Functionality `accounts` + Spatie `accounts.*` |
| V-08 | Sí | Configuración → Cuentas (tras Galería) |
| V-09 | No | Reusa Module `configuracion` |
| V-12 | No | name/description string como Unit |
| V-15 | No | Seeder mínimo (no dump v1 masivo) |
| V-16 | No | Job caducidad = change siguiente |
| V-18 | Sí | CreateCompany → AssignDefaultCompanyAccount |
| V-20 | Sí | Auditable como Unit |
| V-21 | Sí | Rutas `/settings/accounts*` bajo `module:configuracion` |
| R-TEN-05 | N/A | Catálogo global; test visibilidad global |
| E2E | N/A | design D8; Feature basta |

## Vinculaciones — admin-company-accounts (c2026-11-21-admin-company-accounts)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | No | Reusa `profile.*` (GET view / POST renew update) |
| V-08 | No | Misma entrada Mi cuenta |
| V-16 | Sí | `company-accounts:expire` diario |
| V-18 | Sí | `CreateCompany` → `AssignDefaultCompanyAccount` |
| V-20 | Sí | Auditable CompanyAccount |
| V-21 | Sí | `/account*` bajo `module:cuenta` |
| R-TEN-05 | Sí | CompanyAccount tenant |
| E2E | N/A | design D10; Feature gate + renew |

## Vinculaciones — admin-account-renew (c2026-11-22-admin-account-renew)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07 | No | Reusa `profile.*` |
| V-08 | Sí | href Mi cuenta → `/account` |
| V-16/V-18/V-20 | No | Sin cambio |
| V-21 | Sí | Rutas bajo `module:cuenta` + prefijo admin |
| E2E | N/A | Feature MenuCuenta + CompanyAccount |

## Vinculaciones — module-functionalities-reorder (c2026-12-08-module-functionalities-reorder)

| Id | ¿Aplica? | Nota |
|---|---|---|
| V-07/V-08 | No | Reusa `functionalities.update`; sin Functionality ni ítem de menú nuevos |
| V-20 | Sí (existente) | `sort` se escribe vía Eloquent (`Auditable` de Functionality) |
| Resto V-01..V-20 | No | Sin entidad, módulo, seeder ni migración nuevos |
| R-TEN-05 | N/A | Catálogo global (Functionality sin `company_id`) |
| E2E | N/A | design D6; Feature reorder + menú + Realign |

## Dependencias

Sin dependencia a otros dominios PHP en Fase 0: Company y Bank viven en Admin.
Lecturas cross-domain futuras: ver `module-map.md`.


## Backlog: tutela y vínculo comercial

Fuera de `c2026-12-08-customers-providers-link` (documentado, sin implementar):

- Claim verificado / emancipación de una Company tutelada (hoy: sin backend claim; tampoco se fuerza a null `tutored_by_company_id` al activar cuenta SaaS — solo `isTutored()`).
- Notificaciones al tutelado y aviso al tutor (incluye el envío real de «Enviar notificación» del tab Usuarios, hoy stub).
- Listado `*` de tuteladas / huérfanas (tutor borrado → `tutored_by_company_id` null).
- Pricing (modalidad/descuentos/margen) en el tab General del Edit de cliente: hoy el `PUT admin.customers.update` F1 ya existe **sin** superficie UI en ese tab; reenganche UI = este backlog.
- Edición de la identidad de la Company tutelada desde General (hoy RO).
- engorde adicional del CC (contactos, portal; tab CC en ficha ya existe).
- b2c ecommerce (el flag `b2c` existe; sin circuito).

Fuera de `c2026-12-09-commercial-link-codes` (nota futura, sin implementar):

- Contabilidad: el sufijo de la cuenta contable del cliente/proveedor (p. ej. `430xxxx` / `400xxxx`) podrá derivarse del código efectivo del vínculo; hasta que exista ese flag, un sufijo heredado se informa como **código legado** (`legacy_customer_code` / `legacy_provider_code`).
- Regenerar o reasignar un código emitido con patrón; sincronizar códigos entre la fila directa y la inversa.

## Menú PDF (backlog)

Mapa MENU_ERP = referencia de trabajo ordenado (1 change ≥ Module; ≥1 por Functionality al abrirla). No sembrar Optional vacíos del PDF en este change.

## Pendiente: reformular company-module-authorizations

Explorado 2026-11-05 (depuración menú). Por ahora se deja la Functionality/ruta
bajo Configuración; **habrá que reformular** la UX/contrato.

Regla ya acordada (Luis), pendiente de change:

- En la UI de elegibilidad (`/settings/company-module-authorizations`) **no** deben
  aparecer Modules `Basic`: no se autorizan ni se revocan; están siempre a
  disposición de la empresa (por eso son Basic).
- Optional / AdminOnly: sí entran en authorize/revoke (circuito actual).

Entrada de menú vs solo enlace desde Mis empresas: también a reconsiderar en
ese change futuro (no cerrado en explore).

