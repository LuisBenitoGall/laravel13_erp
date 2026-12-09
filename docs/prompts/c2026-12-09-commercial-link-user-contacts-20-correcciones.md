Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-09-commercial-link-user-contacts
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (Pest update/mark-primary + feedback fetch show)
  + **LOW** opcional (smoke providers). No reabran diseño.
Contrato: `openspec/changes/c2026-12-09-commercial-link-user-contacts/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D3/D4: tutora + circuito.update; nested emails/phones incl.
update y mark-primary; show ligero al editar).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Modal edit comercial OK: `ContactsEmailsPanel`, create sin panel, email
principal RO, nested R-URL-01, authz tutora, Admin.md, suite
`CommercialLinkUserContactsTest` 2/2 (show/store/destroy + 403).

Hallazgos del 25:

1. **LOW (obligatorio)** — Tutela/D4: editar teléfono y marcar
   primario. Falta happy-path Pest de `PUT …/phones/{id}` y
   `POST …/phones/{id}/mark-primary` (update solo aparece como 403
   no-tutor).
2. **LOW (obligatorio)** — `CommercialLinkUserDialog` `loadContacts`:
   `catch` vacío → panel de contactos vacío sin feedback si el show
   falla.
3. **LOW (opcional)** — Solo circuito clientes en Feature; providers
   simétrico sin smoke.

## Qué hacer

### 1. Pest update + mark-primary tutor (LOW — obligatorio)

En `tests/Feature/Admin/CommercialLinkUserContactsTest.php` (ampliar
el caso tutora o añadir uno):

- Tutor: `PUT …/phones/{id}` con e164/tipo válidos → redirect/OK y
  datos persistidos.
- Tutor: `POST …/phones/{id}/mark-primary` → redirect/OK y
  `is_primary` en ese phone (y el anterior deja de serlo si había
  otro).
- Mantener 403 no-tutor / cuenta propia intactos.

### 2. Feedback si falla el show de contactos (LOW — obligatorio)

Archivo: `resources/js/Pages/Admin/Customers/components/CommercialLinkUserDialog.tsx`

- En `loadContacts`, si `getJson` falla: toast de error (p. ej.
  `toast.error(t('…'))` con clave existente o una mínima nueva en
  es/en/ca) **o** mensaje visible en el bloque contactos.
- No vaciar en silencio sin aviso. Vaciar emails/phones tras el error
  sigue OK si hay feedback.
- No cambiar authz ni el contrato del show.

### 3. Smoke providers (LOW — opcional)

Si es trivial: un assert de show u store email vía
`admin.providers.users.*` con tutora. Si no: **omitir** y nota en el
gate.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkUserContactsTest.php
```

Pint dirty + PHPStan en tocados PHP (si los hay).

## Fuera de alcance

- Contactos en modal create; cambiar listado ServerTable.
- Users/Edit, profile, roles ERP / company-users.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Pest: tutor update phone + mark-primary OK; 403 no-tutor
      intactos.
- [ ] Dialog: fallo de show de contactos con feedback visible (toast
      o mensaje); sin catch silencioso.
- [ ] (Opcional) smoke providers — o nota de omisión.
- [ ] Suite CommercialLinkUserContacts verde; OpenSpec sin
      reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
