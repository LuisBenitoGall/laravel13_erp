## Purpose

Modalidad y valores por defecto de precio de venta en la ficha
comercial del cliente (Fase 1 del motor de tarifas), sin centros de
coste ni resolución en pedidos.

## Requirements

### Requirement: Vínculo comercial cliente del tenant
El sistema SHALL persistir un vínculo `CustomerProvider` por tenant
vendedor (`provider_id`) hacia una Company en rol cliente
(`customer_id`), con como máximo una fila por par
`(provider_id, customer_id)`. El aislamiento de tenant SHALL filtrar por
`provider_id` (ancla BelongsToCompany con columna `provider_id`).

#### Scenario: Alta vínculo
- **WHEN** un actor autorizado crea un cliente comercial eligiendo una
  Company distinta de la de sesión
- **THEN** existe una fila con `provider_id` = company de sesión y ese
  `customer_id`

#### Scenario: Duplicado rechazado
- **WHEN** se intenta crear el mismo par provider–customer otra vez
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o edita clientes comerciales
- **THEN** solo se ven filas del `provider_id` de sesión

### Requirement: Excepción de ancla tenant en CustomerProvider
En `customer_providers`, el perímetro de tenant SHALL anclarse en
`provider_id` (Company vendedora / sesión al gestionar el vínculo), no
en una columna `company_id`. Ambas `provider_id` y `customer_id` SHALL
ser FK a `companies`.

#### Scenario: Aislamiento por provider
- **WHEN** la company de sesión es A
- **THEN** solo se listan/mutan filas con `provider_id` = A

#### Scenario: Vínculo bilateral
- **WHEN** existen filas (provider=ACME, customer=TRUFAX) y
  (provider=TRUFAX, customer=ACME)
- **THEN** cada sesión ve y edita solo su fila como provider

### Requirement: Modalidad de precio por defecto en cliente
Cada vínculo cliente SHALL tener `pricing_mode` exactamente uno de:
`none`, `discount`, `margin`. El default al crear SHALL ser `none`.
SHALL NOT permitir descuento y margen activos a la vez.

#### Scenario: Default ninguno
- **WHEN** se crea un cliente comercial sin elegir modalidad
- **THEN** `pricing_mode` es `none`

#### Scenario: Elegir descuento
- **WHEN** un actor autorizado guarda modalidad `discount` con lista
  válida
- **THEN** el cliente queda en modo descuento

#### Scenario: Elegir margen
- **WHEN** un actor autorizado guarda modalidad `margin` con un %
  válido
- **THEN** el cliente queda en modo margen

#### Scenario: Cambio de modalidad limpia el otro valor
- **WHEN** se cambia de `discount` a `margin` (o a `none`) y se guarda
- **THEN** la lista de descuentos queda vacía; simétrico al pasar a
  `discount` (margen null); y los Worksites del cliente quedan unset

### Requirement: Cambio de modalidad resetea pricing de Worksites
Al cambiar y guardar `pricing_mode` de un `CustomerProvider`, el
sistema SHALL dejar unset los valores de pricing (`discount_rates`,
`margin_rate`) de todos sus Worksites, además de limpiar los campos
del modo anterior en el propio cliente. Los documentos/pedidos ya
existentes SHALL NOT recalcularse (aún no hay pedidos; invariante).

#### Scenario: Reset worksites al cambiar discount a margin
- **WHEN** un cliente pasa de `discount` a `margin` y guarda
- **THEN** sus Worksites quedan sin overrides de pricing (unset)

#### Scenario: Reset worksites al pasar a none
- **WHEN** un cliente pasa a `none` y guarda
- **THEN** sus Worksites quedan unset respecto a tarifas

### Requirement: Lista de descuentos por defecto en cliente
En modalidad `discount`, el cliente SHALL persistir una lista ordenada
de uno o más porcentajes en `[0, 100]`. SHALL rechazar lista vacía o
valores fuera de rango en ese modo.

#### Scenario: Varios descuentos
- **WHEN** se guardan 10, 5 y 2 en ese orden en modo descuento
- **THEN** la lista queda persistida ordenada con esos valores

#### Scenario: Lista vacía rechazada
- **WHEN** el modo es `discount` y la lista está vacía
- **THEN** la operación se rechaza

### Requirement: Margen único por defecto en cliente
En modalidad `margin`, el cliente SHALL persistir exactamente un
porcentaje de margen en `[0, 100]`. SHALL NOT usar lista de márgenes.

#### Scenario: Guardar margen
- **WHEN** se guarda margen 25 en modo margin
- **THEN** queda persistido ese único valor

#### Scenario: Margen ausente rechazado
- **WHEN** el modo es `margin` y no hay margen válido
- **THEN** la operación se rechaza

### Requirement: UI ficha cliente comercial
El sistema SHALL exponer listado y ficha/edición de clientes
comerciales del tenant con el selector de modalidad (radio) y los
campos de valores según modo, con i18n y autorización por permisos de
clientes.

#### Scenario: Editar modalidad
- **WHEN** un actor con permiso de update abre la ficha del cliente
- **THEN** puede cambiar el radio y los % y guardar

#### Scenario: Sin permiso
- **WHEN** un actor sin update intenta mutar
- **THEN** la operación se rechaza

### Requirement: Roadmap e invariantes de precios documentados
Docs de Admin/Catalog (o spec) SHALL describir el roadmap Fase 1–5 y
los invariantes acordados (ficha≠documento; herencia/sustitución
cliente↔CC; pactado; cascada en pedido; snapshot de valores; sin
margen nuevo en pedido), marcando Fases 3–5 como pendientes y Fase 2
como hecha tras este change.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** Fase 1 y Fase 2 aparecen hechas y Fase 3–5 + invariantes
  como contrato pendiente
