# Spec Delta

## Purpose

Defaults de precio de venta en Worksite/CC (obra) del cliente
comercial: estado unset con herencia al cliente, sustitución cuando hay
valores propios, y CRUD mínimo de la obra sin resolver aún pedidos.

## ADDED Requirements

### Requirement: Worksite mínimo del cliente comercial
El sistema SHALL persistir Worksites vinculados a un
`CustomerProvider` del tenant (`provider_id`), con identidad mínima
(`name`, status) y aislamiento por tenant vendedor.

#### Scenario: Alta obra
- **WHEN** un actor autorizado crea un Worksite bajo un cliente
  comercial propio
- **THEN** existe la fila ligada a ese `CustomerProvider` y al
  `provider_id` de sesión

#### Scenario: Tenant
- **WHEN** se listan obras de clientes
- **THEN** solo se ven Worksites del `provider_id` de sesión

### Requirement: Unset hereda del cliente
Si el Worksite no tiene valores de pricing definidos (unset) y el
cliente tiene modalidad `discount` o `margin`, el pricing efectivo del
CC SHALL ser el del cliente. Si el cliente está en `none`, el efectivo
SHALL ser PVP (sin % ni margen).

#### Scenario: CC unset hereda discount
- **WHEN** el cliente está en `discount` y el Worksite está unset
- **THEN** el efectivo usa la lista de descuentos del cliente

#### Scenario: CC unset hereda margin
- **WHEN** el cliente está en `margin` y el Worksite está unset
- **THEN** el efectivo usa el margen del cliente

#### Scenario: Cliente none => PVP
- **WHEN** el cliente está en `none`
- **THEN** el efectivo es PVP aunque exista Worksite unset

### Requirement: Valores definidos en CC sustituyen al cliente
Si el cliente está en `discount` o `margin` y el Worksite define
valores para ese modo, esos valores SHALL sustituir los del cliente
(no concatenar).

#### Scenario: Sustitución discount
- **WHEN** el cliente tiene una lista de % y el Worksite guarda otra
  lista ordenada no vacía
- **THEN** el efectivo usa solo la lista del Worksite

#### Scenario: Sustitución margin
- **WHEN** el cliente tiene un margen y el Worksite guarda otro margen
- **THEN** el efectivo usa solo el margen del Worksite

### Requirement: UI obras bajo ficha cliente
El sistema SHALL permitir gestionar Worksites desde la ficha del
cliente comercial (listado/alta/edición nested), con i18n y
autorización. En cliente `none`, la UI SHALL NOT exigir ni persistir
overrides de tarifa del CC.

#### Scenario: Gestionar desde cliente
- **WHEN** un actor autorizado abre el cliente y gestiona sus obras
- **THEN** puede crear/editar Worksites y, si el modo del cliente lo
  permite, definir o limpiar overrides de pricing

### Requirement: Tests acumulativos Fase 1 + Fase 2
La suite del change SHALL incluir pruebas que combinen
`CustomerProvider` (Fase 1) con Worksite (Fase 2): herencia, sustitución
y reset al cambiar modalidad.

#### Scenario: Matriz herencia/sustitución
- **WHEN** se ejecuta la suite filtrada del change
- **THEN** pasan casos F1+F2 de unset/herencia, override y reset
