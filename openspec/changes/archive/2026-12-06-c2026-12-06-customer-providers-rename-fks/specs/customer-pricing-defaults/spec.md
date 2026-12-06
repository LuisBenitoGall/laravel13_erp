# Spec Delta

## ADDED Requirements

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

## MODIFIED Requirements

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
