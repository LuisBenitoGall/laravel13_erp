Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-09-commercial-link-codes
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (comentarios A2 obsoletos). No reabran diseño.
Contrato: `openspec/changes/c2026-12-09-commercial-link-codes/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Implementación del change OK: columnas bilaterales en CP, XOR,
emisión NumberingService en Edit General, `clear_own_code`, circuitos
aislados, CRUD `customer-patterns` / `provider-patterns`, menú D5,
suite `CommercialLinkCodesTest` + `CommercialPatternTest` verde (29/29).

Queda una observación LOW del 25 (no bloquea; no inventar alcance):

1. **Comentarios residuales de A2** — el design/Non-Goals y la API
   prohíben mutar/mostrar la mitad ajena en el form del circuito
   (`prohibited` + form solo `ownSide`). Aun así, comentarios en código
   hablan de «A2» / mitad ajena informable, lo que contradice D3 y puede
   confundir un apply futuro.

## Qué hacer (LOW)

### 1. Alinear comentarios con D3 (solo lado propio)

Archivos:

1. `routes/domains/admin.php`
   - Comentario de `customers.codes.update`: quitar «A2 provider_*».
     Dejar claro: mitad propia `customer_*`; llave `customers.update`;
     mitad ajena prohibida.
   - Comentario de `providers.codes.update`: ídem con `provider_*` /
     `providers.update`.

2. `app/Domains/Admin/Enums/CommercialLinkCodeSide.php`
   - PHPDoc de la enum: eliminar la frase de que «la otra parte solo
     puede informarla manual/legacy (A2)». Sustituir por que la mitad
     ajena se gestiona en la ficha del otro circuito (no desde este
     Action/API).

No cambiar reglas, FormRequests, Action, UI ni tests. Solo comentarios.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkCodesTest.php tests/Feature/Admin/CommercialPatternTest.php
```

Sin cambios de comportamiento. Pint dirty solo si tocáis PHP (PHPDoc).

## Fuera de alcance

- Habilitar A2 / edición de la mitad ajena.
- Regenerar código emitido; códigos en `companies`; sync fila inversa.
- Flag contable «sufijo = código CP».
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Comentarios de rutas `*.codes.update` sin mención a A2; describen
      solo lado propio + authz.
- [ ] PHPDoc `CommercialLinkCodeSide` alineado con D3 (sin A2).
- [ ] Suites CommercialLinkCodes + CommercialPattern verdes; OpenSpec sin
      reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
rápida) → 30-testing.
