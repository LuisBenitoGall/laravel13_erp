Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-06-pricing-customer-defaults
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (+ LOW opcional). No reabran diseño.
Contrato: `openspec/changes/c2026-12-06-pricing-customer-defaults/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Contexto

Fase 1 OK: `customer_providers`, enum `CustomerPricingMode`, Actions
Create/Update, FormRequests, Policy, UI Index/Create/Edit, V-07/08/20,
R-TEN-05, docs roadmap, `CustomerProviderTest` 7/7.

Quedan observaciones de 25:

1. **MEDIUM** — N+1 en `GET …/customers/table`: el controller ya hace
   join `companies.name as customer_company_name`, pero
   `CustomerProviderResource` lee `$this->customerCompany?->name` →
   lazy load por fila.
2. **MEDIUM (deuda)** — normalización `%` / clean de modalidad duplicada
   en `CreateCustomerProvider` y `UpdateCustomerProvider`.
3. **LOW (no bloquear)** — unique físico vs softDeletes; validación de
   lista vacía solo en FormRequest.

## Qué hacer (MEDIUM)

### 1. Eliminar N+1 del ServerTable

Archivos:

- `app/Domains/Admin/Http/Controllers/CustomerProviderController.php`
  (`table`)
- `app/Domains/Admin/Http/Resources/CustomerProviderResource.php`

Mantener el join (hace falta para search/sort por nombre). En el
Resource, **preferir el atributo del join** y solo caer a la relación
si no viene (Edit carga `customerCompany`):

```php
'customer_company_name' => $this->resource->getAttribute('customer_company_name')
    ?? $this->customerCompany?->name,
```

Alternativa aceptable (si el atributo choca con casts/relación): en
`table`, además del join, `->with('customerCompany:id,name')` y en
Resource usar solo la relación **si** está eager-loaded (`whenLoaded`)
sin lazy. No dejes lazy por fila en el path table.

No cambies columnas de Index ni el contrato del Resource hacia el front
(`customer_company_name` string|null).

### 2. Extraer normalización compartida (deuda)

Sacar el `match` de modalidad + `normalizeRates` / `normalizeMargin` /
`normalizePercent` (`bcadd` scale 4) a un helper/concern/support mínimo
del dominio Admin (p. ej. `NormalizeCustomerPricing` o trait privado
usado por Create y Update).

- Misma semántica D3/D4/D5: discount → rates + `margin_rate` null;
  margin → `discount_rates` `[]` + margen; none → `[]` + null.
- Sin float; sin cambiar API pública de las Actions.
- No inventes validación nueva en el helper (sigue en FormRequest).

## Qué hacer (LOW — opcional, solo si cabe sin ampliar alcance)

### 3. (Opcional) Documentar o no tocar unique+softDeletes

No migrar unique parcial ahora (Fase 1 sin destroy). Si tocas docs, una
línea en `Admin.md` fila CustomerProvider: «unique par ignora
soft-deleted a nivel app; recreate tras soft-delete = change futuro».
Si no cabe limpio, **omitir**.

### 4. (Opcional) No endurecer Actions

No dupliques las reglas de lista ≥1 / margen obligatorio en Actions
salvo que ya exista patrón idéntico en el dominio. Fuera de alcance
preferido.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CustomerProviderTest.php
```

Añade/ajusta un assert mínimo si hace falta (p. ej. table JSON con
`customer_company_name` poblado). No hace falta test de conteo de
queries si no hay helper de assertQueries en el repo; el fix de
atributo/`whenLoaded` basta.

Pint dirty PHP. PHPStan en tocados.

## Fuera de alcance

- Worksite / Fase 2–5, pactados, motor de precio, cambios a ProductPrice.
- Ruta `destroy` / UI delete.
- Reabrir design (guest view, unique parcial BD).
- Archive / E2E 40.
- Cambios de UI/i18n no relacionados con el N+1.

## Gate de salida

- [ ] `CustomerProviderResource` no dispara N+1 en el path `table`
      (atributo join o eager `whenLoaded`).
- [ ] Create/Update comparten normalización sin cambiar semántica.
- [ ] `CustomerProviderTest` verde; Pint + PHPStan OK.
- [ ] Sin tocar artefactos OpenSpec ni archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
observaciones) → 30-testing.
