# Metodología de agentes (roles 10/20/25/30 + 40)

El desarrollo se organiza en **cinco roles diferenciados** alineados con el ciclo OpenSpec.
Cada rol tiene su ficha canónica en esta carpeta — **agnóstica de herramienta**: vale igual
para Claude Code, Cursor o Codex. Cada herramienta la carga con un adaptador fino
(`.cursor/rules/*.mdc`, `.claude/agents/*.md`, `AGENTS.md`), que nunca duplica contenido.

Además existe un especialista de toolchain fuera del ciclo OpenSpec:
[agent-setup.md](agent-setup.md) (`Agent Setup & Settings`, comando `/setup`).

| Rol | Ficha | Comando OpenSpec | Fase del playbook | Modelo recomendado |
|---|---|---|---|---|
| 10-architecture | [10-architecture.md](10-architecture.md) | propose | §1–2 (ficha + propuesta) | Tier potente; en Cursor, Grok 4.7 alto (obligatorio) |
| 20-implementation | [20-implementation.md](20-implementation.md) | apply | §3–6 (datos/backend/frontend/vinculaciones) | Tier medio (Sonnet o equivalente) |
| 25-architecture-review | [25-architecture-review.md](25-architecture-review.md) | — (sin comando propio) | Auditoría de solo lectura tras apply | Tier potente; en Cursor, Grok 4.7 alto (obligatorio) |
| 40-e2e | [40-e2e.md](40-e2e.md) | — (sin comando propio) | E2E de flujos críticos (`tests/Browser`) | Tier medio |
| 30-testing | [30-testing.md](30-testing.md) | archive (tras verificar) | §7–9 (tests + DoD + archivado) | Tier medio; potente para revisar diffs de dominios críticos |
| Setup & Settings *(no OpenSpec)* | [agent-setup.md](agent-setup.md) | `/setup` | Toolchain / deps / DX | Tier medio |

25 audita el diff tras apply y no toca el repo: si bloquea, devuelve a 20; si no, el
change sigue a 40 (cuando hay tasks E2E) o a 30. No sustituye a 30: no escribe tests,
no aplica fixes y no archiva.

40 no propone ni archiva: escribe los Pest browser tests que 10 dejó en `tasks.md`
cuando el change toca un flujo de [e2e.md](../standards/e2e.md) §4. 20 no los
escribe; 30 no los redacta — los verifica y solo entonces archiva.

Nomenclatura de comandos: en Claude Code son `/opsx:propose`, `/opsx:apply`, `/opsx:archive`,
`/opsx:sync`; en Cursor/Codex, `/opsx-propose`, `/opsx-apply`, etc. Son las mismas skills.

## Sesiones y orden de lanzamiento

Una sesión de Cursor y una de OpenCode por change. Dentro de ellas, cada fase corre
como subagente nuevo, con contexto limpio. Luis lanza cada paso a mano. Reglas:
`AGENTS.md` § "Una sesión por change" y § "Gates de test".

| # | Dónde | Qué se lanza | Qué deja escrito |
|---|---|---|---|
| 1 | Cursor, sesión principal | `/opsx-explore` | `docs/prompts/<Change>.md` |
| 2 | Cursor | `/10-architecture` + brief | `openspec/changes/<Change>/` |
| 3 | OpenCode | `/gate-a` | `docs/audits/<Change>-gate-a.md` |
| 4 | OpenCode | `/test-design` | `docs/tests/<Change>.md` |
| 5 | Cursor | `/20-implementation` + change | Código, tests y `tasks.md` |
| 6 | OpenCode | `/test-hardening` (Gate B) | Tests y registro Gate B en la matriz |
| 7 | Cursor | `/25-architecture-review` + change | `docs/audits/<Change>-25.md` (lo guarda la sesión principal) |
| 8 | Cursor | `/40-playwright` + change, si hay tasks E2E | `tests/Browser/` |
| 9 | OpenCode | `/gate-c` | `docs/audits/<Change>-review.md` |
| 10 | Cursor | `/30-testing` + change | Acta `docs/audits/<Change>-30.md` y archive |

La sesión se renombra con el id del change al existir el brief, y se archiva tras el
merge. Si un Gate o 25 pide correcciones, se reanuda el subagente 10 o 20 con la ruta
del informe y se repite esa revisión.

## Agent Setup & Settings (fuera del ciclo OpenSpec)

Especialista de **toolchain**: instalar/configurar dependencias del canon, calidad
(Pint/PHPStan/ESLint/CI), shadcn, MCP, Pest browser, DX de editor. Ficha:
[agent-setup.md](agent-setup.md). Comando: `/setup`. Skill: `agent-setup`.

No propone módulos ni implementa dominio. Si hace falta un paquete nuevo →
10-architecture lo añade a `libraries.md` en el mismo PR.

## `/opsx:explore` no es un rol

`explore` es una **skill/postura de pensamiento**, no un rol con ficha ni gate propio:
no tiene alcance de herramientas distinto, ni modelo fijo, ni Definition of Ready/Done.
Por eso no se crea un `.claude/agents/05-explore.md` ni equivalente en otras herramientas.

- **Nunca implementa código.** Puede crear/actualizar artefactos OpenSpec si se le pide
  (eso es capturar pensamiento, no implementar) — el resto es solo lectura del repo.
- **Norma fija (2026-07-14): siempre delegado, nunca en el mismo hilo.** El flujo estándar
  para CUALQUIER change es debate en `explore` → brief con
  [`template_prompt.md`](../prompts/template_prompt.md) (protocolo estricto más abajo) →
  ejecución con el agente `10-architecture` **como subagente nuevo**, no continuando la
  conversación de explore bajo ese rol. Razón: un subagente nuevo arranca sin memoria de la
  conversación (el brief es precisamente lo que lo compensa) y ese brief queda como
  artefacto auditable — seguir "en caliente" en el mismo hilo no deja ese rastro y hace más
  fácil que se cuelen decisiones no escritas. El modelo del subagente se puede ajustar
  puntualmente con el override de esa llamada sin crear un agente nuevo.
  - Excepción: tareas triviales fuera del ciclo de un change (una duda puntual, un fix de
    una línea) pueden resolverse en el mismo hilo sin este circuito — pero eso no es
    "avanzar un módulo", es una consulta aislada.
  - El brief se persiste **siempre** como fichero en `docs/prompts/` (nunca solo en el
    chat); quien decide cuándo y cómo lanzar el subagente `10-architecture` es el usuario,
    no explore.
- **Dónde encaja respecto a 10/20/30:**
  - Antes de `10-architecture`, cuando el problema aún no está maduro para una ficha de
    módulo o una propuesta (comparar opciones, investigar v1, dejar que la forma del
    problema emerja).
  - Como destino del *handoff* cuando `20-implementation` o `30-testing` topan con una
    ambigüedad real: su protocolo ya dice "anótala y devuelve a 10-architecture" — el
    "pensarla" ocurre en una sesión de explore (de 10-architecture), no dentro de 20/30.
- **`20-implementation` y `30-testing` no entran en modo explore por su cuenta.** Si
  detectan que necesitan pensar en vez de ejecutar/verificar, es señal de escalar, no de
  improvisar una decisión de diseño bajo su propio rol.

### Redactar el brief de handoff (regla estricta)

Cuando, dentro de una sesión de `explore`, se pida explícitamente **"redacta/prepara el
prompt"** para pasarlo a `10-architecture`, se aplican estas reglas sin excepción:

1. **Formato**: usar SIEMPRE la plantilla
   [`docs/prompts/template_prompt.md`](../prompts/template_prompt.md) tal cual — no
   inventar una estructura distinta ni omitir secciones.
2. **Fidelidad estricta a lo debatido**: cada campo (Summary, Goals, NonGoals, Notes,
   Requirements/Scenarios...) sale ÚNICAMENTE de lo hablado en la conversación. Prohibido
   añadir objetivos, alcance, reglas de negocio o decisiones no mencionadas explícitamente
   — ni por completar, ni por generalizar, ni por "lo lógico sería".
3. **Duda → preguntar, no inferir**: si falta información para rellenar un campo, o el
   debate dejó algo ambiguo, se PREGUNTA al usuario — cuantas veces sea necesario, sin
   límite de rondas. Nunca se rellena un hueco por inferencia o suposición razonable; esa
   decisión le corresponde a `10-architecture`, no a este paso.
4. **No ejecuta nada del change**: redactar el brief es escribir un fichero, no actuar
   sobre el proyecto. Mientras dura esta tarea, prohibido crear el change de OpenSpec
   (`openspec new change`), invocar `/opsx:propose`, escribir código o tocar cualquier
   otro fichero del repo.
5. **Entrega**: el brief se guarda **siempre** como fichero en `docs/prompts/<Change>.md`
   (mismo slug que el campo `Change:` del propio brief) — nunca basta con mostrarlo solo en
   el chat. Explore **no invoca** al subagente `10-architecture`: eso lo hace el usuario,
   cuando decida, pegando el fichero como primer mensaje de un subagente/sesión nuevo.

## El contrato de handoff son los artefactos, no la conversación

Todo el estado vive en el repo: `openspec/changes/<change>/` (proposal, design, specs,
`tasks.md` con checkboxes) + `docs/modules/<módulo>.md` (ficha). El identificador del
change es **siempre** `cYYYY-MM-DD-<slug-corto>` (prefijo `c` + fecha ISO; el CLI OpenSpec
exige empezar por letra; mismo slug que el campo `Change:` del brief y que
`docs/prompts/<Change>.md`). Al archivar, no anteponer otra fecha si el change ya la
lleva. Consecuencias:

1. **Se puede cambiar de herramienta o de modelo a mitad de un change sin pérdida**: el
   siguiente agente lee los artefactos y continúa. Por eso conviene degradar a modelos
   baratos en implementación: heredan un plan cerrado, no una conversación.
2. Si hay conflicto entre lo hablado y los artefactos, **mandan los artefactos**.
3. Un rol no invade al siguiente: cada uno termina actualizando los artefactos, que son
   la única entrada del siguiente. Excepción: 25-architecture-review no escribe; su
   salida es el informe (APPROVED, APPROVED WITH OBSERVATIONS o RETURN TO IMPLEMENTATION).

## Regla de oro compartida: no inventar requisitos

Si una decisión de negocio no está en spec/design/tasks ni en `docs/vision-v2.md`:
**no se inventa**. Se plantean opciones (A/B con consecuencias), se anota en el artefacto
correspondiente y decide 10-architecture (o Luis, si es de negocio). Esta regla obliga a
todos los roles.

## Jerarquía normativa (recordatorio)

`docs/standards/kernel.md` + el resto de `docs/standards/` obligan a todos los roles
([README](../standards/README.md)). Las
excepciones solo existen si el design del change las declara por escrito. Si un estándar
está mal: se corrige el estándar primero, después se sigue.
