Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-11-commercial-link-customer-profit-margins
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (copy radio Ninguno/Tarifa/Margen + bullet
  Catalog.md). No reabran diseño.
Contrato: `openspec/changes/c2026-12-11-commercial-link-customer-profit-margins/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(spec: radio «Ninguno / Tarifa / Margen de beneficio»; docs: pool
márgenes CP hecho; CC×margen = futuro).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Pool CP×ProfitMargin OK: pivote, drop `margin_rate`, R-TEN-07,
resolve, radio + tabs condicionados, panel Star/Trash2, solo Edit
cliente, suites verdes. El 25 **aprobó con observaciones**.

Hallazgos LOW:

1. **Copy del radio** — Spec/brief: Ninguno / **Tarifa** / **Margen
   de beneficio**. i18n ES: Ninguno / **Descuento** / **Margen**.
   La ayuda ya habla de «Tarifa»; el label del option no.
2. **Catalog.md** — Fase 1 dice pool márgenes CP hecho, pero el
   bullet «Productos excluidos / márgenes assignment = futuro»
   contradice (debe acotar a CC×margen / excluidos, no al pool CP).

## Qué hacer

### 1. Alinear labels del radio (LOW — obligatorio)

En `lang/es.json`, `lang/en.json`, `lang/ca.json`:

- `cliente_modalidad_discount` → label alineado a **Tarifa**
  (es: «Tarifa»; en: «Tariff»; ca: «Tarifa»). No «Descuento» /
  «Discount» como texto del radio.
- `cliente_modalidad_margin` → **Margen de beneficio** (es);
  equivalente en en/ca («Profit margin» / «Marge de benefici» o la
  forma ya usada en glosario/menú).
- Revisar que `cliente_modalidad_precio_ayuda` siga coherente (ya
  menciona Tarifa/Margen; no hace falta reinventarla si encaja).
- No tocar valores del radio (`none` | `discount` | `margin`) ni la
  lógica de persistencia/tabs.

Verificar en UI (o grep i18n): opciones = Ninguno / Tarifa / Margen
de beneficio (o traducciones equivalentes).

### 2. Corregir bullet Catalog.md (LOW — obligatorio)

Archivo: `docs/modules/Catalog.md` (bloque backlog precios / Fase 1).

- Sustituir o acotar «márgenes assignment = futuro» para que quede
  explícito:
  - pool márgenes **CP** = hecho (`customer_provider_profit_margins`);
  - **CC×margen** = futuro;
  - productos excluidos = futuro (si ese bullet los agrupa).
- No borrar el resto del roadmap ni reabrir F2–F5.

Opcional coherencia: si Admin.md/glossary ya están claros, no hace
falta tocarlos.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CustomerProviderProfitMarginTest.php
```

(Sin cambios PHP esperados; suite smoke.) No Pint obligatorio si
solo i18n/docs.

## Fuera de alcance

- BD, pivotes, resolve, authz, tabs conditioning.
- CC×margen; UI proveedores; override pedido.
- Reabrir design/specs; archive; E2E 40.
- `migrate:fresh` / wipe BD local.

## Gate de salida

- [ ] i18n es/en/ca: radio Ninguno / Tarifa / Margen de beneficio
      (traducciones equivalentes); valores `discount`/`margin`
      intactos.
- [ ] Catalog.md: pool márgenes CP = hecho; futuro = CC×margen
      (y/o excluidos), sin contradicción.
- [ ] OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
