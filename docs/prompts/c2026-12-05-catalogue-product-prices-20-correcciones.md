Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-05-catalogue-product-prices
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (+ LOW). No reabran diseño.
Contrato: `openspec/changes/c2026-12-05-catalogue-product-prices/`
(design D2 / Risks: ≤1 `current`; mitigación race incompleta).
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Contexto

Capa 0 OK: `product_prices`, `RecordProductPrice`, tab Precios,
decimales bcadd, R-TEN-05, `ProductPricesTest` 9/9.

Queda un MEDIUM: en concurrencia, dos `PUT …/prices` pueden dejar
**dos** filas `current`. Hoy:

```php
DB::transaction(function () use (...) {
    $product->prices()
        ->where('status', ProductPriceStatus::Current)
        ->update(['status' => ProductPriceStatus::Superseded->value]);

    return $product->prices()->create([/* current */]);
});
```

Sin bloquear filas/`product_id`, el `update`+`create` de dos
transacciones puede insertar dos `current` (risk del design no queda
cerrado solo con la transacción).

LOW: `docs/standards/module-map.md` sigue con precios/tarifas
**pendientes** y `ProductPrices` pendiente pese a Capa 0 en
`Catalog.md`.

## Qué hacer (MEDIUM)

### 1. Serializar el supersede+create

En `app/Domains/Catalog/Actions/RecordProductPrice.php`, dentro de la
transacción, **antes** del supersede:

Patrón preferido (elige el mínimo robusto):

**A (preferido):** bloquear las filas `current` del producto:

```php
$product->prices()
    ->where('status', ProductPriceStatus::Current)
    ->lockForUpdate()
    ->get();

$product->prices()
    ->where('status', ProductPriceStatus::Current)
    ->update(['status' => ProductPriceStatus::Superseded->value]);
```

**B (aceptable):** `Product::query()->whereKey($product->id)->lockForUpdate()->first()`
(o `$product->newQuery()->whereKey(...)->lockForUpdate()->first()`)
al inicio de la transacción, luego supersede+create — serializa por
producto sin depender de que exista ya una `current` (primera versión).

- Mantener `bcadd` / normalización decimal (R-BD-02).
- No editar in-place la vigente.
- No añadir columnas `sale_rate_*` ni `pricing_mode`.

### 2. Test de regresión (mínimo)

En `tests/Feature/Catalog/ProductPricesTest.php` (o Unit del Action):

- Tras dos `handle`/`PUT` secuenciales: sigue habiendo exactamente 1
  `current` (ya cubierto; no lo rompas).
- Opcional endurecer: invocar el Action dos veces en la misma request
  suite y assert `where status=current` count === 1 (secuencial basta
  como smoke; no hace falta test de threads reales en Pest).

Si el repo ya tiene patrón de test concurrente (raro en Pest), úsalo;
si no, **no** inventes harness de paralelismo — el fix de locking +
assert ≤1 current en el camino feliz es suficiente.

## Qué hacer (LOW)

### 3. Actualizar `module-map.md`

Fila **Catalog**:

- Indicar que el **cimiento** `ProductPrice` / `product_prices`
  (Capa 0: coste ref. + venta base + histórico) está hecho.
- Dejar **pendientes** explícitos: `pricing_mode` (Capa 1), motores de
  tarifa / Rate / proveedor (Capa 2).
- En la columna de entidades: `ProductPrice` (hecho) separado de
  Rate/ProductProviders (pendiente).

No reescribas el mapa entero; un ajuste local de la celda Catalog.

## Verificación

```text
php artisan test --compact tests/Feature/Catalog/ProductPricesTest.php
```

Pint dirty PHP. PHPStan en tocados.

## Fuera de alcance

- `pricing_mode`, listas A/B/C, overrides, resolver en pedidos.
- Costes automáticos desde compras.
- Unique parcial en BD (solo si A/B no bastan; no migrar de más).
- Archive / reabrir design.
- E2E 40.

## Gate de salida

- [ ] `RecordProductPrice` serializa supersede+create (lockForUpdate A
      o lock del Product B).
- [ ] Sigue ≤1 `current` en Feature; suite verde.
- [ ] `module-map.md` distingue Capa 0 hecha vs tarifas pendientes.
- [ ] Pint/PHPStan OK.
- [ ] Volver a **25-architecture-review** (re-auditoría MEDIUM/LOW).
