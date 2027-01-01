# ERP v2 (SaaS) — instrucciones para agentes

> Puente multi-herramienta. **No duplica** normativa ni guidelines Boost.
> Canon: `CLAUDE.md` (proyecto + bloque Boost) · Cursor: `.cursor/rules/` ·
> Standards: `docs/standards/` · Roles: `docs/agents/`.

## Lecturas (on-demand, en este orden)

1. `CLAUDE.md` — resumen + **única** copia de `<laravel-boost-guidelines>`.
2. `docs/standards/kernel.md` — invariantes (si tocas tenancy/RBAC/menú).
3. `docs/agents/README.md` — roles y brief explore→10.
4. Solo lo del change: `openspec/changes/<change>/` + specs citadas (no el
   catálogo entero de `openspec/specs/`).

## Roles

| Si vas a… | Ficha | Comando |
|---|---|---|
| Proponer / diseñar | `docs/agents/10-architecture.md` | `/opsx-propose` |
| Implementar tasks | `docs/agents/20-implementation.md` | `/opsx-apply` |
| Auditar apply (solo lectura) | `docs/agents/25-architecture-review.md` | — |
| E2E Pest browser | `docs/agents/40-e2e.md` | — |
| DoD + archive | `docs/agents/30-testing.md` | `/opsx-archive` |
| Toolchain / MCP / deps | `docs/agents/agent-setup.md` | `/setup` |

Explore no implementa ni ejecuta OpenSpec. Flujo: debate → brief
`docs/prompts/<Change>.md` → **subagente nuevo** 10-architecture.

## Una sesión por change

Una sesión de Cursor y una de OpenCode por change, en la misma carpeta y rama,
nunca trabajando a la vez. Orden completo: `docs/agents/README.md`
§ "Sesiones y orden de lanzamiento".

- Explore se debate en la sesión principal. Los roles 10/20/25/40/30 los lanza
  Luis a mano, cada uno como **subagente nuevo**. Donde una norma diga «sesión
  nueva», vale un subagente nuevo: lo que exige es contexto limpio.
- Al lanzar un rol, la sesión principal le pasa solo el id del change y las rutas
  de entrada. **No resume la conversación**: lo no escrito en ficheros no existe.
- Correcciones: se reanuda el subagente 10 o 20 que hizo el trabajo, con la ruta
  del informe. 25 siempre es nuevo.
- 25 es de solo lectura: la sesión principal guarda su informe **literal** en
  `docs/audits/<Change>-25.md`.

## Modelos en Cursor (norma obligatoria)

| Agente | Modelo |
|---|---|
| `10-architecture`, `25-architecture-review` | **Grok 4.7, esfuerzo alto** |
| Sesión principal, 20, 30, 40, `agent-setup` | Auto (los agentes heredan el de la sesión) |

- El modelo de 10 y 25 está fijado en su fichero de `.cursor/agents/`. Al lanzarlos
  **no se indica modelo**: indicarlo anula el fijado.
- Única excepción: que Luis pida otro modelo en el mensaje de lanzamiento. Vale solo
  para esa ejecución.
- Si 10 o 25 corre con otro modelo sin que Luis lo haya pedido, se avisa a Luis y su
  resultado no se da por válido hasta que él decida.
- Los Gates de OpenCode usan un modelo que no sea Grok, para que la revisión sea
  independiente.

## Rama por change (git)

Cada change se trabaja **siempre** en su propia rama, nunca en `main`.

1. **`/opsx-explore`**: no se crea rama ni se escribe código. El único fichero que puede escribirse es el brief `docs/prompts/<Change>.md`. El brief no se commitea en `main`.
2. **Al arrancar `/opsx-propose`**, justo antes de generar `proposal`/`design`/`specs`/`tasks`:
   - Toma el campo `Change:` del brief `docs/prompts/<Change>.md`; ese id (`cYYYY-MM-DD-<slug>`) es el nombre exacto de la rama.
   - Comprueba que estás en `main` actualizado (pull si hay remoto) y que el único cambio pendiente es el brief. Si hay otros ficheros modificados o sin trackear, **para y avisa a Luis**; no los commitees, no los muevas de rama ni hagas stash.
   - Crea y cambia a la rama `git switch -c <Change>` (el brief pendiente viaja con el checkout). Si la rama ya existe, reutilízala; no crees otra.
   - Continúa con `/opsx-propose` en esa rama.
3. **Ciclo completo en la rama**: `propose`, `apply`, revisiones, E2E y `archive` se hacen en esa rama. No se cambia a `main` ni se commitea en `main` a mitad del change.
4. **Cierre**: con tests y calidad en verde y el `archive` hecho, haz en la rama el commit final de todo el change (código, tests, docs y artefactos OpenSpec) con el id del change en el mensaje. Después la rama se integra en `main` (lo hace Luis o lo autoriza expresamente) y se elimina; el siguiente `/opsx-explore` parte siempre de `main` actualizado. El agente no hace merge ni push por su cuenta.
5. **Prohibido**: crear la rama antes de existir el brief, escribir artefactos o código del change en `main`, mezclar dos changes en una rama o commitear cambios ajenos al change.

## Gates de test (Test Architecture)

Además de 10/20/25/30/40, Test Architecture actúa como revisor independiente.
Las órdenes se lanzan **a mano** por Luis; no se invocan solas entre agentes.
Son comandos de OpenCode (`.opencode/command/`); sin argumento toman el único
change abierto.

1. **Gate A / `gate-a`** — tras 10 `/opsx-propose` y antes de 20 `/opsx-apply`.
   En solo lectura revisa brief, `proposal`, `design` (D1–Dn), `specs`, `tasks` y
   código real; ejecuta `openspec validate`. Dictamina **OK** o **correcciones
   antes de apply** (testabilidad, tenancy, V-21, R-TEN-05, R-URL-01, UI,
   i18n, MySQL vs SQLite, impacto en tests existentes). Deja informe en
   `docs/audits/<Change>-gate-a.md`, su única escritura. Si hay correcciones,
   10 las aplica en la rama y se repite Gate A.
2. **`test-design`** — con Gate A OK, escribe la matriz `docs/tests/<Change>.md`
   (desde `docs/tests/_template.md`) y deja las piezas de proceso. 20 **no**
   empieza sin matriz.
3. **Gate B / `test-hardening`** — tras 20 completar tasks y suite en verde.
   Ejecuta suite, hace gap-analysis contra la matriz y specs, y endurece/añade
   tests. No cambia reglas de negocio ni amplía alcance; devuelve fallos reales
   a 20/25/10. Actualiza el registro Gate B de la matriz.
4. **Gate C / `gate-c`** — tras 25 y 40 (si aplica) y antes de 30 `/opsx-archive`.
   Verifica informe de 25 (`docs/audits/<Change>-25.md`), E2E, DoD y matriz cubierta; deja informe en
   `docs/audits/<Change>-review.md`. 30 no archiva sin Gate C OK.

## Modern Web Guidance (DX frontend)

- Skill: `modern-web-guidance` (`.agents/skills/` · `.claude/skills/`). Instala /
  actualiza: Agent Setup (`/setup`) con
  `npx skills add GoogleChrome/modern-web-guidance -y -s modern-web-guidance -a cursor -a claude-code --copy`.
- **Baseline target:** Baseline Widely available.
- MWG informa patrones de plataforma (HTML/CSS/JS cliente, a11y, CWV). **No
  prevalece** sobre `docs/standards/frontend.md`, shadcn/ui ni `<ServerTable>`
  (Tabulator). No sustituye el design system ni se eleva a `docs/standards/`.
- Consumo típico: 20-implementation (UI); a veces 40-e2e. No backend/tenancy/OpenSpec.

## BD local — reset prohibido

**PROHIBIDO** sin autorización expresa de Luis en el mensaje actual:
`migrate:fresh` / `migrate:refresh` / `migrate:reset` / `db:wipe` / `TRUNCATE` o
`DROP` masivo sobre la BD de desarrollo. Los tests aíslan con `RefreshDatabase`
en su conexión de test; nunca vaciar `laravel13_erp` “para comprobar algo”.
Ante duda: preguntar. Seeders idempotentes (`db:seed --class=…`) sí están
permitidos.

## Anti-patrones de contexto (coste)

- No pegar ni “leer todas” las specs / standards en un hilo.
- No re-inyectar aquí el bloque Boost: si `boost:update` lo vuelve a escribir
  en este fichero, **bórralo** y deja solo el de `CLAUDE.md`.
- Skills y CodeGraph on-demand; always-on Cursor = `00-project` + `01-kernel` +
  `laravel-boost` + `codegraph`.
