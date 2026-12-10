Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-10-commercial-link-customer-tariffs
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (R-TEN-07: `exists` de `tariff_id` acotado al
  tenant + Active). No reabran diseño.
Contrato: `openspec/changes/c2026-12-10-commercial-link-customer-tariffs/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D2: Tariff asignable = `company_id` = CP.`provider_id` = sesión,
status Active; reject ajena/Inactive).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Pool CP×Tariff OK: pivote `customer_provider_tariffs`, Actions
assign/setDefault/detach, drop `discount_rates`, resolve desde tarifa
default, tab Tarifas solo en `Customers/Edit`, docs, suite assignment
+ pricing en verde. El 25 **aprobó con observaciones**.

Único hallazgo:

1. **MEDIUM (obligatorio)** — R-TEN-07.
   `StoreCustomerProviderTariffRequest` valida
   `tariff_id` con `exists:tariffs,id` **sin** acotar al
   `provider_id` del CP ni a status Active. El Action
   `AssignCustomerProviderTariff` sí rechaza ajena/Inactive (tests
   OK), pero `docs/standards/architecture.md` R-TEN-07 exige el
   acote en la capa FormRequest.

## Qué hacer

### 1. Acotar `exists` de `tariff_id` (MEDIUM — obligatorio)

Archivo:
`app/Domains/Admin/Http/Requests/StoreCustomerProviderTariffRequest.php`

- Sustituir `exists:tariffs,id` por `Rule::exists('tariffs', 'id')`
  acotado a:
  - `company_id` = `$customerProvider->provider_id` (route
    `customerProvider`);
  - `status` = `TariffStatus::Active` (valor string del enum);
  - filas no soft-deleted (`whereNull('deleted_at')` si la tabla
    `tariffs` usa SoftDeletes — alineado al resto de Requests del
    repo).
- Mantener `required` + `integer`.
- Patrón de referencia: otros FormRequests Admin/Catalog con
  `Rule::exists(...)->where(...)` (p. ej. códigos, products).
- **No** eliminar las validaciones del Action (siguen siendo la
  defensa de dominio: duplicado, mensajes i18n, sync mode). El
  Request filtra IDs inválidos/ajenos/Inactive **antes**; el Action
  sigue rechazando duplicados y aplicando D2/D8.

### 2. Tests (obligatorio, mínimo)

En `tests/Feature/Admin/CustomerProviderTariffTest.php` (o el caso
ya existente «rechaza tarifa de otra company o Inactive»):

- Confirmar que foreign / Inactive siguen fallando con error de
  sesión en `tariff_id` (pueden fallar ya en FormRequest; el assert
  `assertSessionHasErrors('tariff_id')` debe seguir verde).
- No hace falta duplicar la matriz entera si el caso actual cubre
  ambos.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CustomerProviderTariffTest.php
```

Pint dirty (`vendor/bin/pint --dirty --format agent`) + PHPStan en
PHP tocado.

## Fuera de alcance (de este apply R-TEN-07)

- Resolve, drop `discount_rates`, Providers/Edit, CC×tariff,
  márgenes, override pedido.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.
- Quitar validaciones del Action «porque ya están en el Request».

## Gate de salida (R-TEN-07)

- [ ] `StoreCustomerProviderTariffRequest`: `Rule::exists` con
      `company_id` = `provider_id` del CP + Active (+ soft delete
      si aplica).
- [ ] Pest: foreign/Inactive → `assertSessionHasErrors('tariff_id')`
      verde; suite `CustomerProviderTariffTest` verde.
- [ ] Pint (+ PHPStan si toca PHP); OpenSpec sin reescritura; sin
      archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.

---

## Pendiente — siguiente apply (UI tab Tarifas)

Anotado en explore 2026-12-10 (Luis): el tab Tarifas en Edit cliente
(`CustomerTariffsPanel`) no sigue el patrón de acciones del ERP.

Incluir en el **próximo** apply de este change (o micro-change de
pulido si ya se archivó):

1. **Sin texto en acciones de fila.** No `Quitar` / `Marcar por
   defecto` como botones con label.
2. **Eliminar** = icono `Trash2` (`Button` ghost `icon-sm`) +
   `ConfirmDialog` (como `CommercialLinkCodesForm`,
   `ProductImagesPanel`, etc.).
3. **Por defecto** = icono `Star` (relleno ámbar si ya es default;
   ghost para marcar) — espejo featured de imágenes producto.
4. El alta (Select + Asignar) puede seguir con texto; es submit de
   formulario, no acción de fila.

Referencia visual / código: `ProductImagesPanel` (Star + Trash2 +
ConfirmDialog).
