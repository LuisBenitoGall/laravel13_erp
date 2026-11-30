Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-11-30-catalogue-product-units-ux
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (+ LOW opcional). No reabran diseño.
Contrato: `openspec/changes/c2026-11-30-catalogue-product-units-ux/`
(spec empty state / vaciar conjunto: fallback a Unit global
`is_default=true`; design D3 usa UoM resuelta — el hueco es el
**draft vacío** vs props de servidor).
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Contexto

CTA + modal draft + panel solo adoptadas OK
(`ProductUnitsSyncTest` / `ProductSaleQuantitiesTest` verdes; sin
endpoint nuevo; `form.put` solo en Guardar del tab).

Queda un MEDIUM: con **0 adoptadas en el form** (empty state), el
banner usa `resolvedSaleUnit` de las props del Edit. Esa prop viene de
`ProductSaleUnit::resolve($product)` en servidor:

1. preferida del pivote si existe;
2. si no → Unit global `is_default`.

Si el producto **aún tiene** unidades persistidas y el usuario **vacía**
el conjunto en el modal sin Guardar, el draft queda en 0 adoptadas
pero `resolved_sale_unit` sigue siendo la **preferida antigua**. El
copy `unidades_producto_empty_fallback` dice «unidad por defecto del
sistema» → mensaje engañoso frente al spec «empty state con el default
global».

Tras Guardar vacío + reload el hint sería correcto; el fallo es el
estado draft intermedio (escenario «Vaciar conjunto» del change).

Hoy en `ProductUnitsPanel.tsx` (empty state):

```tsx
{resolvedSaleUnit
  ? t('unidades_producto_empty_fallback', { unit: labelFor(resolvedSaleUnit) })
  : t('unidades_producto_empty_sin_default')}
```

## Qué hacer (MEDIUM)

### 1. Empty state = Unit global default (no preferida stale)

Cuando `form.data.unit_ids.length === 0`, el banner del empty state
SHALL mostrar la Unit global `is_default` (o mensaje sin default),
**no** la preferida persistida del producto.

Patrón preferido (elige el mínimo que cumpla el spec):

**A (preferido):** exponer en Edit / `ProductUnitInertiaData` una prop
aparte, p. ej. `global_default_unit` (`{ id, name, symbol } | null`) =
`Unit::query()->where('is_default', true)->first()` (mismas shape que
`resolved_sale_unit`). En el empty state del panel usar **esa** prop
para el interpolate. Mantener `resolved_sale_unit` para el hint de la
columna cantidades (UoM de venta **actual** del producto en servidor /
post-reload).

**B (aceptable):** si no quieres prop nueva, en el empty state usar
copy genérico sin interpolar una Unit concreta cuando
`unit_ids.length === 0` **y** el producto aún trae adoptadas en props
servidor — peor UX; solo si A complica de más. Preferir A.

- No cambies la semántica de `ProductSaleUnit::resolve` (preferida →
  global) ni el sync `PUT …/units`.
- No inventes Unit si no hay `is_default` (sigue
  `unidades_producto_empty_sin_default` / equivalente).
- No toques pivote, MOQ/incremento, ni Admin CRUD del flag.

### 2. Wire FE

- `Edit.tsx` + `ProductUnitsPanel`: pasar/consumir la prop del
  fallback global en el empty state (`data-testid="product-units-empty-state"`).
- Columna cantidades: puede seguir con `resolved_sale_unit` (hint de
  venta resuelta del producto cargado). Opcional: si
  `unit_ids.length === 0` en draft, alinear el hint de cantidades al
  mismo fallback global para no contradecir el banner — **recomendado**
  si el coste es bajo.

### 3. LOW opcional (mismo PR)

- Reducir duplicidad empty: banner +
  `unidades_producto_sin_adoptadas` bajo «Unidades adoptadas». Dejar
  uno de los dos o acortar el segundo a una línea mínima.

### 4. Tests

En `tests/Feature/Catalog/ProductUnitsSyncTest.php` (o
`ProductSaleQuantitiesTest` / extensión):

- Source: empty state usa la prop/global default (p. ej. contiene
  `global_default_unit` o el nombre de prop elegido; empty state no
  depende solo de `resolvedSaleUnit` para el fallback «sistema»).
- Feature Edit: con producto **con** preferida persistida, Inertia
  expone `global_default_unit` (id de Unit `is_default`) distinto de
  la preferida si aplica; y `resolved_sale_unit` sigue siendo la
  preferida.
- Mantener asserts CTA/modal/`not max-h-80`.

No hace falta Pest browser del draft (source + props bastan).

## Verificación

```text
php artisan test --compact tests/Feature/Catalog/ProductUnitsSyncTest.php tests/Feature/Catalog/ProductSaleQuantitiesTest.php
```

Pint dirty PHP si tocaste PHP. PHPStan en tocados si aplica.

## Fuera de alcance

- Cambiar `SyncProductUnits` / reglas pivote / `ProductSaleUnit::resolve`.
- CRUD Admin `is_default`.
- Endpoint nuevo de adopción.
- Archive / reabrir design.
- E2E 40.

## Gate de salida

- [ ] Empty state (0 adoptadas en form) muestra Unit global default
      (o sin-default), no preferida stale del servidor.
- [ ] `resolved_sale_unit` / resolve de venta intactos para producto
      con preferida.
- [ ] Feature/source asserts actualizados; suite filtrada verde.
- [ ] Pint/PHPStan OK si aplica.
- [ ] Volver a **25-architecture-review** (re-auditoría del MEDIUM).
