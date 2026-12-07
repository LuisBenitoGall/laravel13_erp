# Arquitectura backend — reglas normativas

> Documento normativo. Todo código backend del proyecto DEBE cumplir estas reglas.
> Las excepciones se justifican por escrito en la propuesta OpenSpec del cambio que las introduce.
> Contexto y razones de negocio: [../vision-v2.md](../vision-v2.md).

## 1. Monolito modular: estructura de carpetas

Todo el código de negocio vive en `app/Domains/<Dominio>/`, con esta estructura fija:

```
app/
  Domains/
    <Dominio>/                  # p. ej. Catalog, Sales, Treasury (ver module-map.md)
      Models/                   # Eloquent models del dominio
      Enums/                    # enums PHP 8 (estados, tipos) con transiciones
      Actions/                  # un caso de uso mutador = una Action invocable
      Services/                 # lógica de consulta/cálculo compartida DENTRO del dominio
      Events/                   # eventos de dominio (públicos: otros dominios los escuchan)
      Listeners/                # listeners de eventos de OTROS dominios
      Http/
        Controllers/            # controllers delgados
        Requests/               # FormRequests (Store*/Update* + TableRequest si aplica)
        Resources/              # transformación modelo → props Inertia / JSON de tabla
      Policies/                 # una Policy por modelo
      Jobs/                     # jobs de cola (siempre con company_id explícito)
      Notifications/
      Exceptions/
  Support/                      # helpers SIN dominio (formato, dinero, fechas, IBAN...)
  Http/Middleware/              # middleware transversal (CurrentCompany, module_active...)
database/
  migrations/                   # todas las migraciones juntas (orden cronológico global)
  factories/ · seeders/
routes/
  web.php                       # auth, legal, select/switch (SIN /admin); redirects legacy
  domains/<dominio>.php         # Functionalities + dashboard; bootstrap prefix admin
```

Reglas:

- **R-ARQ-01** Ningún modelo, controller ni service fuera de `app/Domains/*` o `app/Support`
  (excepto lo que el framework exige en `app/` raíz: Providers, Console, Middleware transversal).
- **R-ARQ-02** `app/Support` no conoce ningún dominio: prohibido importar `App\Domains\*`
  desde `App\Support`.
- **R-ARQ-03** Las migraciones NO se reparten por dominio: viven todas en
  `database/migrations` para preservar el orden cronológico global.
- **R-URL-01** Prefijo `/admin` obligatorio para toda Functionality (admin-sole-domain),
  **incluido** el shell `dashboard` → `/admin/dashboard`. `bootstrap/app.php` agrupa
  `routes/domains/{admin,catalog,hr}.php` con `->prefix('admin')`. Hrefs/endpoints/tests
  bajo `/admin/...`. Excepciones explícitas solo en `web.php` (guest, legal, locale,
  logout, onboarding, `companies/select|switch`). Canónico: `kernel.md` §6.
  Regresión: `tests/Architecture/AdminUriPrefixTest.php`.

## 2. Comunicación entre dominios

Es un monolito con **una sola base de datos**: las relaciones Eloquent cruzan dominios con
normalidad (un `Order` de Sales pertenece a una `Company` de Admin). Lo que se regula es
la **escritura** y el **acoplamiento de lógica**:

- **R-DOM-01 Lectura libre**: cualquier dominio puede leer modelos de otro vía relaciones o
  queries (siempre tenant-scoped, ver §3).
- **R-DOM-02 Escritura solo del propietario**: un dominio NUNCA muta datos de otro
  directamente (ni `update()` sobre su modelo ni queries de escritura). Para provocar un
  cambio en otro dominio hay dos vías, por orden de preferencia:
  1. **Evento de dominio** (asíncrono conceptualmente): `InvoiceRegistered` → listener de
     Accounting genera el asiento. Es la vía por defecto para efectos colaterales.
  2. **Action pública del dominio propietario** (síncrono): cuando el llamante necesita el
     resultado en la misma transacción (p. ej. Sales llama a `ReserveStock` de Inventory y
     necesita saber si hay stock). Solo Actions, nunca Services internos de otro dominio.
- **R-DOM-03** Los `Services/` de un dominio son **privados** del dominio: prohibido
  importarlos desde otro dominio. La superficie pública de un dominio son sus Models
  (lectura), Actions y Events.
- **R-DOM-04** Los eventos de dominio se nombran en pasado (`OrderConfirmed`,
  `ReceivingCompleted`) y transportan IDs + datos inmutables, no modelos vivos.
- **R-DOM-05** Cadenas de efectos (venta → stock → contabilidad) se documentan en la matriz
  de vinculaciones de [module-map.md](module-map.md) ANTES de implementarse.

## 3. Multi-tenancy (SaaS, BD única)

Decisión de vision-v2 §4.5: BD única compartida, scoping estricto por `company_id`, sin
empresa preferente.

- **R-TEN-01** Toda tabla de datos de negocio lleva `company_id` (FK a `companies`) y todo
  índice útil empieza por `company_id` (índices compuestos `(company_id, ...)`).
  Excepciones (catálogos globales: países, provincias, tipos de IVA base, divisas,
  entidades bancarias, `Module`/`Functionality`...) se generan con el flag `--global` del
  generador ([tooling.md](tooling.md) §1) y se listan explícitamente en la ficha del
  módulo. No aplica a relaciones N:M reales entre empresa y otra entidad (p. ej.
  `users`↔`companies` vía `user_companies`): eso es una forma relacional distinta, no una
  ausencia de tenancy.
- **R-TEN-02** Todo modelo de negocio usa el trait `BelongsToCompany`, que aplica un global
  scope por la empresa activa y rellena la columna de ancla en `creating`. Por defecto la
  columna es `company_id`; excepciones documentadas: `CustomerProvider` / `Worksite`
  anclan en `provider_id` vía `companyIdColumn()`; `CustomerProductPrice` **no** lleva
  columna de ancla propia (tenant vía `customer_providers.provider_id` + scope; R-TEN-05
  obligatorio; ver glosario).
- **R-TEN-03** La empresa activa se resuelve UNA vez por request en el middleware
  `SetCurrentCompany` y se accede vía el servicio inyectable `CurrentCompany`.
  **Prohibido** `session('currentCompany')` en queries, modelos o vistas (error capital de v1).
- **R-TEN-04** Jobs, comandos y listeners de cola reciben `company_id` explícito en el
  constructor y lo restauran en `CurrentCompany` al ejecutarse. Nada que corra fuera del
  ciclo request puede depender de sesión.
- **R-TEN-05** Cross-tenant = bug de seguridad en **CRUD y listados** scoped al
  tenant. Cada entidad incluye el **test de aislamiento obligatorio**: usuario
  de empresa A no ve/edita/borra registros de empresa B vía esos flujos (ver
  template de test). Sin ese test la entidad no se considera terminada. No
  prohíbe las proyecciones de lectura documentadas en R-TEN-10.
- **R-TEN-06** Nada de empresa "preferente" hardcodeada: ni IDs de empresa, ni semántica
  fija de series (09/00/06/04 de v1 pasa a ser seed de ejemplo), ni menús condicionados a
  una empresa concreta.
- **R-TEN-07** Los `exists`/`unique` de validación siempre acotados al tenant:
  `Rule::exists('obras','id')->where('company_id', $currentCompanyId)`.
- **R-TEN-08** Un `User` puede existir sin empresa; **no entra al ERP** sin ≥1
  `Company` activa vinculada (`user_companies`). Post-login: 1 empresa → sesión
  automática; N empresas → selección bloqueante. Soft delete en `companies`; no
  en `user_companies`. Company (Admin) **es** el tenant: no usa
  `BelongsToCompany`.
- **R-TEN-09** Super Admin (`Gate::before`, R-AUT-03) no amplía el perímetro de
  datos: solo companies a las que el usuario está vinculado. Prohibido un atajo
  “ver todas”.
- **R-TEN-10** Lecturas **solo lectura** ancladas a un User (u otro hub
  explícito en el change/spec) pueden proyectar filas de varias companies del
  **sujeto** (`withoutGlobalScope('company')` + filtro al hub) cuando el
  change/spec lo declare. No autoriza mutación cross-tenant ni “SA ve todas”
  (R-TEN-09). Ver kernel §2.
- **R-TEN-11** Grupo societario: una **Delegación** (`parent_id` = matriz) **no**
  es empresa de sesión vía switcher ni `CurrentCompany` por ese dropdown; el
  gate SaaS / `company_accounts` / middleware de cuenta se ancla a la **matriz
  de sesión**. Matriz = `parent_id` null (sí sesión + alta con
  `company_accounts`). Workplace del grupo: `company_id` = matriz; asociación
  a Delegaciones solo vía pivote N:N (+ preferida). Constitución: kernel §2
  «Grupo societario». Invariantes de sociedad en documentos comerciales:
  aplazadas en el mismo §2; no autorizan implementar pedidos en un change de
  docs/UI de grupo.

## 4. Autorización

- **R-AUT-01** Una **Policy por modelo**, registrada, con `viewAny/view/create/update/delete`
  (+ `restore/forceDelete` si soft delete, + habilidades específicas: `confirm`, `invoice`...).
  La Policy comprueba (a) pertenencia al tenant y (b) permiso Spatie.
- **R-AUT-02** Permisos Spatie con naming `<entidad>.<acción>` (`invoices.create`,
  `orders.change-date`). **Importante**: el segmento no es el `Module` SaaS-activable
  (Ventas, Contabilidad...) sino el slug de la entidad/pantalla concreta — en el catálogo
  de Admin, el de su `Functionality` (R-AUT-07). Cada entidad declara sus permisos en el
  seeder de permisos de su dominio, o los auto-provisiona el generador
  ([tooling.md](tooling.md) §1); nunca se crean permisos "sueltos".
- **R-AUT-03** Roles por empresa (patrón v1 `company_id/rol`); Super Admin de plataforma
  con bypass de permisos/módulos/funcionalidades vía `Gate::before`. El bypass **no**
  incluye el perímetro de datos (R-TEN-09).
- **R-AUT-04** **Prohibidos los middleware ad-hoc de autorización** por módulo (los ~100
  pares `*Get/*Post` de v1). Autorización = Policy (+ `authorize()` del FormRequest).
- **R-AUT-05** El middleware `EnsureModuleIsActive:<módulo>` protege las rutas de cada
  módulo activable. Exige las condiciones de R-AUT-08 según `ModuleLevel` (Optional:
  Active + autorizado + encendido; Basic: Active + autorizado; AdminOnly + SA:
  excepción menú SA), no solo un permiso Spatie.
- **R-AUT-06** El permiso que protege una ruta/acción coincide con el módulo real de la
  entidad (en v1 había facturas protegidas con `orders.edit`: prohibido).
- **R-AUT-07** Catálogo `Module` / `Functionality` (Admin; excepción global de R-TEN-01, sin
  `company_id`): `Module` es la unidad SaaS-activable (tres capas, R-AUT-08:
  catálogo + `company_module_authorizations` + `company_modules` solo Optional, gate
  `EnsureModuleIsActive`); `Functionality` es la unidad de permiso/menú dentro de un módulo
  (slug **inmutable** tras crearse — lo usan los nombres de permiso y las asignaciones de
  rol —, `label` editable, `status` activo/inactivo, reasignable de `module_id`). Al crear
  una `Functionality` se auto-provisionan sus 5 permisos `viewAny/view/create/update/delete`
  (nunca los 7 de v1 `index/create/show/search/edit/update/destroy`: `search` se absorbe en
  `viewAny`, `edit`+`update` se funden en `update`).
- **R-AUT-08** Tres capas + un único mecanismo de menú (prohibido replicar
  `basic-menu.json` / `secondary-menu.json` de v1). Canónico detallado: `kernel.md` §5.
  1. **Catálogo global** (`modules.status` Active/Inactive). Inactive ⇒ invisible y
     bloqueo total de sus Functionalities en todas las empresas.
  2. **Elegibilidad** (`company_module_authorizations`): Module Active ≠ la empresa
     puede usarlo / encenderlo. Solo Super Admin marca autorizado sí/no. Encender un
     Optional no autorizado debe fallar. `ModuleLevel`: `Basic` se autoriza por defecto
     al crear company activa y al activar un Module Basic; `Optional` y `AdminOnly`
     requieren autorización explícita (no auto-autorizar). No inventar restricciones
     extra de AdminOnly.
  3. **Activación** (`company_modules`): **solo Modules Optional**. Mis módulos lista
     únicamente Optional + Active global; Encender/Apagar (permiso `company-modules.*`
     o Super Admin) rechaza Basic y AdminOnly y **no** altera los permisos del rol.
     Basic Active y autorizados están **siempre disponibles** sin fila en
     `company_modules` ni toggle. AdminOnly **no** se gestiona en Mis módulos.
  - Menú / acceso: Optional = Active **y** autorizado **y** encendido; Basic = Active
    **y** autorizado; AdminOnly + Super Admin = excepción SA. Después, comodín
    `<module-slug>.access` **y** `{functionality}.view` (Spatie). Policy Laravel:
    método `viewAny()` → Spatie `.view`; método `view()` → Spatie `.viewAny`
    (detalle). Module hoja (sin Functionalities): basta el comodín. El comodín **no
    implica** todas las Functionalities.
  - Excepción menú SA: Module `AdminOnly` Active puede mostrarse a Super Admin sin
    authorize/enable en company (perímetro de datos intacto).

## 5. Capas y responsabilidades

- **R-CAP-01 Controllers delgados**: máximo orquestar (authorize → validated → Action →
  respuesta Inertia/redirect). Sin queries de escritura, sin reglas de negocio, sin
  transacciones. Objetivo: ningún controller > 200 líneas (los de v1 llegaban a 5.300).
- **R-CAP-02 Una Action por caso de uso mutador** (`CreateBudget`, `ConfirmOrder`,
  `RegisterInvoice`), método único `handle()`, transaccional (`DB::transaction`), dispara
  los eventos de dominio al final. Las Actions son la unidad natural de test.
- **R-CAP-03 Modelos finos**: relaciones, casts, scopes nombrados, accessors puros. La
  lógica de negocio vive en Actions/Services (los modelos de v1 de 2.000 líneas: prohibido).
- **R-CAP-04 FormRequest siempre** para toda entrada de escritura; `authorize()` delega en
  la Policy; los mensajes usan traducciones.
- **R-CAP-05 Resources para salida**: las props Inertia y las respuestas de tabla se
  construyen con Resources/arrays explícitos. Nunca pasar modelos crudos con todos sus
  atributos al frontend (fugas de columnas + acoplamiento).
- **R-CAP-06** Estados de documento = **enum PHP** con método `canTransitionTo()`; las
  transiciones inválidas lanzan excepción de dominio. Prohibidas las constantes numéricas en
  config (patrón v1).

## 6. Base de datos y datos

- **R-BD-01 MySQL strict mode ON** (`config/database.php` por defecto). Prohibido
  desactivarlo; los GROUP BY se escriben completos.
- **R-BD-02 Decimales**: dinero y cantidades con `decimal` (nunca float). Convención v1 que
  se mantiene: **3 decimales** en proceso de venta, **4** en costes de compra, **2** en
  contabilidad y totales de documento. Casts `decimal:N` en el modelo y columnas a juego.
- **R-BD-03 Soft deletes por defecto** en entidades de negocio + columnas de auditoría
  `created_by`/`updated_by` (trait `Auditable`). Excepción documentada: kardex de stock
  (histórico inmutable, sin soft delete, patrón v1).
- **R-BD-04** Prohibido `serialize()` PHP en columnas (patrones de numeración de v1):
  estructuras → columnas JSON con cast `array`/`AsCollection` o castables dedicados.
- **R-BD-05 Numeración de documentos** exclusivamente vía `NumberingService` (dominio
  Shared/Admin): patrón JSON por empresa y tipo de documento, `yearly_reset`, y obtención
  del siguiente número con bloqueo (`SELECT ... FOR UPDATE`) dentro de la transacción de la
  Action. Prohibido calcular números "a mano".
- **R-BD-06** Toda FK con índice; `onDelete` explícito y meditado (restrict por defecto en
  documentos; cascade solo en detalle propio, p. ej. `items` de un `order`).
- **R-BD-07** Migraciones inmutables una vez mergeadas: los cambios de esquema son nuevas
  migraciones.
- **R-BD-08** Datos traducibles por registro: `spatie/laravel-translatable` (columna JSON),
  no tablas espejo.
- **R-BD-09** **Prohibido el tipo de columna `ENUM` de MySQL** (`$table->enum()`): ata los
  valores al esquema y cada cambio exige un ALTER TABLE. Los estados se almacenan como
  `string(32)` con cast a enum PHP (R-CAP-06) — añadir/quitar estados es solo código.
  Estados configurables por el usuario/tenant (p. ej. columnas de un kanban) no son enums:
  van a tabla propia.

## 7. Ledger contable (portado de v1 — intocable en espíritu)

- **R-LED-01** La contabilidad se genera SIEMPRE por la cadena
  `LedgerGenerator (idempotente) → SeatBuilder → Seat::saveSeat()` transaccional con cuadre
  debe=haber (tolerancia 0,01). Ningún módulo escribe asientos por otra vía.
- **R-LED-02** Todo módulo que genere efectos contables lo hace escuchando eventos de
  dominio (factura registrada, efecto cobrado, remesa liquidada, arqueo...) — nunca inline
  en la Action de origen.
- **R-LED-03** Precondiciones contables (`AccountingPreconditionsService`) se validan antes
  de operaciones que exigen configuración contable, con errores accionables para el usuario.

## 8. Convenciones de naming

Código **en inglés**; términos de negocio según el [glosario normativo](glossary.md)
(Obra→`Worksite`, Remesa→`Remittance`, Efecto→`Effect`, Asiento→`Seat`...). La UI siempre en
español (y demás idiomas) vía i18n; el usuario nunca ve identificadores.

| Elemento | Convención | Ejemplo |
|---|---|---|
| Modelo | singular StudlyCase | `DeliveryNote`, `Worksite` |
| Tabla | plural snake_case | `delivery_notes`, `worksites` |
| Pivote | singular_singular alfabético | `customer_provider`, `effect_invoice` |
| Action | verbo + objeto | `ConfirmOrder`, `GenerateRemittanceXml` |
| Evento | objeto + participio | `OrderConfirmed`, `EffectPaid` |
| Policy / Factory / Seeder | `<Modelo>Policy` / `<Modelo>Factory` / `<Modelo>Seeder` | `InvoicePolicy` |
| FormRequest | `Store<Modelo>Request` / `Update<Modelo>Request` | `StoreProductRequest` |
| Ruta (nombre) | `<módulo>.<entidad>.<acción>` | `sales.budgets.store` |
| Ruta (URI) | kebab-case plural | `/sales/delivery-notes` |
| Permiso | `<functionality>.<acción>` kebab | `invoices.create`, `orders.change-date` |
| Columna estado | `status` (enum cast) | `OrderStatus::Confirmed` |
| Página React | `Pages/<Dominio>/<Entidad>/{Index,Create,Edit,Show}.tsx` | `Pages/Sales/Budgets/Index.tsx` |

## 9. Otros transversales

- **R-TRV-01 Colas reales desde el día 1**: `QUEUE_CONNECTION=database` mínimo; emails,
  PDF pesados y notificaciones SIEMPRE por cola (v1 tenía el envío real comentado: prohibido
  el patrón "lo activamos ya en producción").
- **R-TRV-02 Auditoría transversal** con `spatie/laravel-activitylog` en entidades de
  negocio relevantes (documentos, maestros, configuración), además de `created_by/updated_by`.
- **R-TRV-03 Secretos** solo en `.env`/config: nada de claves en código o vistas (app key de
  Pusher en Blade de v1: prohibido). Certificados (SII) cifrados en storage con password en
  vault/env.
- **R-TRV-04 Scheduler**: tareas programadas con `company_id` explícito iterando tenants;
  prohibidos endpoints-cron por token salvo integración externa justificada.
- **R-TRV-05 i18n**: claves JSON de Laravel (`lang/es.json`, `en`, `ca`) + i18n en React.
  Índices en castellano snake_case reutilizables (R-FE-05); ningún literal de UI
  hardcodeado ni en PHP ni en TSX.
- **R-TRV-06 Fechas** en BD siempre UTC/`datetime`; formateo local (es-ES) solo en
  presentación (helpers de `Support`/`lib`).
- **R-TRV-07** Calidad en CI obligatoria: Pest (tests), PHPStan (nivel acordado en
  [tooling.md](tooling.md)), Pint. Un PR no se mergea en rojo.

## 10. Anti-patrones v1 expresamente prohibidos (resumen)

1. `session('currentCompany')` disperso → `CurrentCompany` (R-TEN-03). La clave
   `current_company_id` solo en el middleware `SetCurrentCompany`.
2. Middleware `*Get/*Post` de autorización → Policies (R-AUT-04).
3. Controllers/modelos de miles de líneas → Actions/Services (R-CAP-01/03).
4. `serialize()` PHP en BD → JSON (R-BD-04).
5. MySQL sin strict mode → strict ON (R-BD-01).
6. Constantes de estado en config → enums con transiciones (R-CAP-06).
7. Permisos incoherentes con el módulo → R-AUT-06.
8. Empresa preferente hardcodeada → R-TEN-06.
9. Numeración manual → `NumberingService` (R-BD-05).
10. Colas en sync / envíos comentados → R-TRV-01.
11. Menú duplicado básico/secundario con lógica de visibilidad distinta → mecanismo único
    `Module`/`Functionality` (R-AUT-08).
12. Visibilidad de Functionality solo con `.view` sin comodín del Module (o solo
    comodín sin `.view`) → modelo AND: ambos obligatorios; Module hoja solo comodín
    (R-AUT-08).
