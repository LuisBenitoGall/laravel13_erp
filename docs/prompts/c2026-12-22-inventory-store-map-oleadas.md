# Plan de oleadas — mapa de ubicaciones de almacén

> Debate `/opsx-explore` 2026-12-22. No es un brief de 10-architecture.
> Cada oleada = un change OpenSpec propio, con brief y sesión nueva.
> Prioridad de Luis: sistema estable y fiable; sin prisa.

## Norte

Guardar stock en un hueco. Para ello los huecos deben estar nombrados
con nomenclatura sistemática, mantenible, lógica y sin ubicaciones
repetidas.

Hoy: CRUD de `Store`, flags `stock_management` / `batch_management`.
No hay kardex ni mapa. v1 tampoco tenía ubicaciones internas: el
kardex apuntaba a `store_id`.

## Invariantes (no deberían moverse entre oleadas)

- El mapa es opt-in por almacén. Sin mapa, el almacén sigue siendo un
  saco (como v1). Con mapa, el stock (cuando exista) apunta al hueco.
- El almacén tiene zonas. Cada zona tiene su propia plantilla: una
  puede ser fina (picking) y otra gruesa (campa a suelo).
- Identidad del hueco = ruta completa, no el último tramo.
  Ejemplo debatido: `PCK-A-03-02-B`.
- Unicidad del código completo **dentro del almacén**. Dos almacenes
  de la misma company pueden repetir el mismo código de hueco.
- El código nombra el sitio. No lleva producto, lote ni ocupación.
- Crecer por el borde (`A-09`, zona nueva). No recodificar lo
  existente.
- Código usado o con histórico: inactivar, no reciclar.
- El almacén es editable y ampliable.
- Asistente y canvas, si llegan, **rellenan** el mismo mapa. No son
  la fuente de verdad.
- Canvas, si llega: solo el espacio del almacén, no el edificio.
  Se colocan contenedores ya nombrados; los huecos no se pintan uno
  a uno.
- No llamar al hueco `Location` a secas: `WorksiteLocation` ya es la
  dirección de una obra. Nombres de trabajo del debate: `StoreZone` /
  `StoreBin`. El glosario aún no los tiene; 10 los valida al proponer.

## Orden

Nombrar → generar → mantener → contar → mover → dibujar → optimizar.

```
FASE MAPA                         FASE STOCK                      FASE ESPACIO / WMS
1 contrato del mapa               6 kardex nace con store+bin     10 atributos del hueco
2 zonas y plantillas              7 saldo por hueco               11 traspaso interno
3 huecos a mano                   8 entrada/salida/traspaso       12 recuento por hueco
4 generador por rangos              con hueco obligatorio         13 plano del espacio
5 ciclo de vida / ampliar           si hay mapa                   14 rutas de picking
```

Si una oleada se hincha, se parte. No se adelanta la siguiente.

---

## Oleada 1 — Contrato del mapa

Cerrar vocabulario, opt-in del almacén, alcance de unicidad, y que un
almacén sin mapa no gana el mapa “por si acaso”.
Sale: modelo persistible mínimo, factories, aislamiento R-TEN-05.
No sale: asistente, generador masivo, CRUD de negocio del mapa, stock,
canvas.

Brief: `docs/prompts/c2026-12-22-inventory-store-map-contract.md`

## Oleada 2 — Zonas y plantillas

Alta/edición de zonas: código de zona único en el almacén, nombre,
plantilla (profundidad y máscara). Dos zonas del mismo almacén pueden
tener plantillas distintas.
No se cambia la plantilla de una zona que ya tiene huecos.

## Oleada 3 — Huecos a mano

CRUD de huecos dentro de una zona, código según plantilla, unicidad,
listado/árbol, Active/Inactive. ServerTable + ficha.
Si un hueco no se puede crear, ver y desactivar a mano, el generador
solo multiplicaría el error.

## Oleada 4 — Generador por rangos

Desde la plantilla: p. ej. pasillos A–C, módulos 01–08, niveles 1–4
→ N huecos. Previsualizar. Rechazar si algún código ya existe. No
pisar. El alta manual de la oleada 3 sigue para excepciones.
Asistente conversacional vs formulario de rangos: la 4 puede ser
formulario; el wizard es piel.

## Oleada 5 — Ciclo de vida y ampliación

Añadir zona, alargar pasillo, inactivar hueco vacío, impedir
borrar/reciclar si hay histórico. Relanzar generación en modo ampliar.
Cierra: el almacén es editable y crece sin romper nomenclatura.
Hasta aquí aún no hay stock. El mapa ya es maestro usable.

## Oleada 6 — Kardex nacido con almacén y hueco

Movimientos, signo, saldo, histórico inmutable. `store_id` siempre.
Hueco nullable desde el día 1: vacío si el almacén no tiene mapa;
informado si lo tiene.
Producto sin `stock_management` no mueve stock.
No hacer un kardex “solo almacén” para luego añadir columna.

## Oleada 7 — Saldo por hueco

Ver existencias por almacén, zona y hueco.

## Oleada 8 — Entrar, salir, traspasar

Alta, baja y traspaso. Si el almacén tiene mapa, el hueco es
obligatorio. Traspaso interno mínimo puede partirse a la oleada 11.
Consolidado `StockTotal` al ritmo del kardex, no antes.

## Oleada 9 — Lotes / series en el hueco

Cuando toque `batch_management`. No mezclar con la oleada 8.

## Oleada 10 — Atributos del hueco

Calibre (pequeño/mediano/grande), capacidad, rol picking/reserva,
mezcla sí/no. El código no cambia.

## Oleada 11 — Traspaso interno y bloqueos

Mover entre huecos del mismo almacén. Bloquear hueco. Impedir
movimientos a inactivo.

## Oleada 12 — Recuento por hueco

Contar el mapa, no solo el saco del almacén.

## Oleada 13 — Plano del espacio

Canvas sin edificio. Colocar zonas y estanterías ya nombradas.
El dibujo lee el mapa; no es la fuente de verdad.
Puede no hacerse nunca si árbol y saldo bastan.

## Oleada 14 — Rutas de picking

Orden de recorrido y secuencia de huecos.

---

## Puede cambiar sin tirar el plan

- Functionality propia frente a ir dentro de Almacenes: no cerrado
  en el debate.
- Asistente vs formulario de rangos.
- Traspaso interno en la 8 o en la 11.
- Prefijo corto de almacén en etiqueta: cuando haya impresión/pistola.
  v2 hoy no tiene `code` de almacén (aplazado); el `slug` es largo e
  inmutable.
- Canvas: oleada 13 o nunca.
- Nombres finales de zona/hueco: 10 + glosario.

## No conviene cambiar a mitad

Zona con plantilla propia. Código único y estable. Almacén sin mapa
válido. Stock apuntando a hueco cuando hay mapa.

## Arranque

Oleada 1. Siguiente paso: sesión **nueva** 10-architecture con
`docs/prompts/c2026-12-22-inventory-store-map-contract.md`.
