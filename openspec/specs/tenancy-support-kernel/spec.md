## Purpose

Kernel transversal de tenancy y soporte: `BelongsToCompany`, `Auditable`, `CurrentCompany`, `NumberingService`, `TableRequest`/`TableBuilder`, middleware `EnsureModuleIsActive`.

## Requirements

### Requirement: Kernel de tenancy y soporte transversal
El sistema SHALL proporcionar los mecanismos base de tenancy y auditoría
(`BelongsToCompany`, `Auditable`, `CurrentCompany`, `NumberingService`,
`TableRequest`/`TableBuilder`) como piezas reutilizables según
`templates-backend.md` §12. `NumberingService` SHALL emitir el siguiente
número con bloqueo `FOR UPDATE` y, cuando exista un `NumberingPattern`
aplicable, SHALL formatear según sus segmentos JSON (R-BD-05); SHALL NOT
quedarse en el placeholder `DOC-{n}` para emisiones con patrón. Además
SHALL registrar el middleware `EnsureModuleIsActive` (alias de ruta
`module:`) listo para el change de Admin.

#### Scenario: Aislamiento de tenant verificado con fixture
- **WHEN** un test crea dos registros de un modelo de prueba con `BelongsToCompany`, cada
  uno perteneciente a una "empresa" distinta (fixture)
- **THEN** una consulta desde el contexto de una de las empresas solo devuelve sus
  propios registros

#### Scenario: Numeración concurrente sin duplicados
- **WHEN** dos procesos solicitan a la vez el siguiente número de un tipo de documento de
  prueba vía `NumberingService`
- **THEN** cada uno recibe un número distinto y consecutivo, sin colisiones (bloqueo
  `FOR UPDATE`)

#### Scenario: Helper de test fija el tenant
- **WHEN** un test Pest usa `withCurrentCompany($company)`
- **THEN** `CurrentCompany` resuelve ese tenant durante el test y el global scope de
  `BelongsToCompany` filtra en consecuencia

#### Scenario: Emisión con patrón JSON
- **WHEN** se solicita el siguiente número para un `NumberingPattern` con
  segmentos definidos
- **THEN** el valor formateado respeta esos segmentos y no usa el stub
  `DOC-{n}`
