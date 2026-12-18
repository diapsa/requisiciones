# Base de datos

Esquema de `diapsa_requisitions` (MySQL 8.4), aprobado. Las migraciones están en `database/migrations`.

## Convenciones

- Tablas, campos y valores de estados en **inglés**; la interfaz se muestra en español.
- Tablas en plural y `snake_case`: `requisitions`, `requisition_items`.
- Llaves foráneas como `singular_id`: `requisition_id`, `expense_type_id`.
- Fechas sin hora terminan en `_on` (`requested_on`); fechas con hora en `_at` (`submitted_at`).
- Montos en `decimal(12,2)`, nunca `float`.
- Términos mexicanos sin traducción: `cfdi_uuid`, `issuer_rfc`, `clabe`.
- Todas las tablas llevan `created_at` y `updated_at`; las principales también `deleted_at` (borrado lógico).
- Los valores que se calculan **no se guardan** (ver [campos calculados](#campos-calculados)).

## Diagrama relacional

```mermaid
erDiagram
    users ||--o{ bank_accounts : "has"
    users |o--o{ users : "coordinates"
    users ||--o{ requisitions : "requests"
    users |o--o{ requisitions : "closes"
    users ||--o{ approvals : "approves"
    users ||--o{ document_exports : "requests"
    bank_accounts ||--o{ requisitions : "receives advance"
    departments ||--o{ requisitions : "classifies"
    business_units ||--o{ requisitions : "issues"
    projects ||--o{ requisitions : "charged to"
    requisitions ||--|{ requisition_items : "contains"
    requisitions ||--o{ payments : "has"
    requisitions ||--o{ expense_reports : "settled by"
    requisitions ||--o{ approvals : "approvable"
    expense_reports ||--o{ approvals : "approvable"
    payments ||--o{ approvals : "approvable"
    expense_reports ||--|{ expenses : "contains"
    expense_types ||--o{ requisition_items : "classifies"
    expense_types ||--o{ expenses : "classifies"
    expense_types ||--o{ expense_rates : "has"
    vehicles |o--o{ requisition_items : "used in"
    vehicles |o--o{ requisitions : "taken in"
    requisitions ||--o{ vehicle_inspections : "checks"
    vehicles ||--o{ vehicle_inspections : "inspected in"
    vehicles ||--o{ vehicle_maintenances : "serviced in"
    vehicles ||--o{ scheduled_services : "needs"
    vehicle_maintenances }o--o{ scheduled_services : "includes"
    users ||--o{ vehicle_inspections : "inspects"
    users ||--o{ vehicle_inspections : "assigns"
    vehicle_inspections ||--|{ vehicle_inspection_items : "contains"
    vehicles ||--o{ vehicle_items : "carries"
    vehicle_inspections ||--o{ vehicle_item_checks : "checks"
    vehicle_inspections ||--o{ vehicle_inspection_shots : "photographed in"
    vehicle_items ||--o{ vehicle_item_checks : "checked in"
    vehicles ||--o{ vehicle_item_events : "logs"
    vehicle_items ||--o{ vehicle_item_events : "logs"
    vehicle_inspections |o--o{ vehicle_item_events : "logs"
    users ||--o{ vehicle_item_events : "causes"
    business_units ||--o{ equipment : "keeps"
    business_units |o--o{ equipment : "keeps the case of"
    business_units ||--o{ equipment_items : "keeps"
    equipment ||--o{ equipment_items : "includes"
    requisitions ||--o{ equipment_loans : "takes"
    equipment ||--o{ equipment_loans : "goes out in"
    users |o--o{ equipment_loans : "hands out"
    users |o--o{ equipment_loans : "receives"
    equipment_loans ||--o{ equipment_loan_items : "contains"
    equipment_items |o--o{ equipment_loan_items : "goes out as"
    equipment ||--o{ equipment_events : "logs"
    equipment_items |o--o{ equipment_events : "logs"
    equipment_loans |o--o{ equipment_events : "logs"
    users ||--o{ equipment_events : "causes"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar signature_path
        timestamp deactivated_at
        bigint coordinator_id FK
    }
    bank_accounts {
        bigint id PK
        bigint user_id FK
        varchar bank_name
        varchar account_holder
        varchar account_type
        text account_number
        boolean is_active
    }
    departments {
        bigint id PK
        varchar name
    }
    business_units {
        bigint id PK
        varchar code UK
        varchar name
    }
    projects {
        bigint id PK
        varchar code UK
        varchar name
    }
    vehicles {
        bigint id PK
        varchar model
        varchar plate_number
        decimal tank_capacity_liters
        decimal km_per_liter
        boolean is_active
        date insurance_expires_on
        date verification_expires_on
        varchar insurance_last_notice
        varchar verification_last_notice
    }
    expense_types {
        bigint id PK
        varchar code UK
        varchar name
        varchar calculation_method
        varchar default_unit
        boolean is_requestable
        smallint sort_order
    }
    expense_rates {
        bigint id PK
        bigint expense_type_id FK
        varchar name
        decimal amount
        date valid_from
        date valid_until
    }
    requisitions {
        bigint id PK
        varchar number UK
        int sequence
        bigint requester_id FK
        bigint bank_account_id FK
        bigint department_id FK
        bigint business_unit_id FK
        bigint project_id FK
        bigint vehicle_id FK
        boolean is_deductible
        text service_description
        varchar service_location
        date requested_on
        date starts_on
        date ends_on
        varchar status
        decimal approved_amount
        timestamp submitted_at
        timestamp terms_accepted_at
        timestamp closed_at
        bigint closed_by FK
    }
    requisition_items {
        bigint id PK
        bigint requisition_id FK
        bigint expense_type_id FK
        bigint vehicle_id FK
        varchar description
        tinyint people_count
        varchar origin
        varchar destination
        decimal distance_km
        decimal tank_capacity_liters
        decimal km_per_liter
        decimal fuel_price_per_liter
        smallint days
        tinyint meals_per_day
        decimal unit_price
        decimal quantity
        varchar unit
        decimal amount
    }
    payments {
        bigint id PK
        bigint requisition_id FK
        varchar type
        varchar payment_method
        varchar source_account
        date paid_on
        decimal amount
        varchar reference
        varchar proof_path
    }
    expense_reports {
        bigint id PK
        bigint requisition_id FK
        smallint sequence
        varchar status
        text notes
        timestamp submitted_at
    }
    expenses {
        bigint id PK
        bigint expense_report_id FK
        bigint expense_type_id FK
        smallint line_number
        varchar receipt_type
        varchar invoice_number
        char cfdi_uuid UK
        varchar issuer_rfc
        varchar vendor_name
        date incurred_on
        decimal subtotal
        decimal tax_amount
        decimal total_amount
        text justification
        varchar xml_path
        varchar receipt_path
    }
    approvals {
        bigint id PK
        varchar approvable_type
        bigint approvable_id
        bigint approver_id FK
        varchar stage
        varchar decision
        text comments
        timestamp decided_at
    }
    document_exports {
        bigint id PK
        bigint user_id FK
        varchar type
        varchar exportable_type
        bigint exportable_id
        json filters
        varchar status
        varchar file_name
        varchar path
        text error
        timestamp completed_at
    }
    vehicle_inspections {
        bigint id PK
        bigint requisition_id FK
        bigint vehicle_id FK
        bigint inspector_id FK
        bigint assigned_by FK
        int departure_km
        varchar departure_fuel_level
        int arrival_km
        varchar arrival_fuel_level
        text arrival_damage
        text notes
        timestamp inspected_at
        timestamp arrived_at
    }
    vehicle_inspection_items {
        bigint id PK
        bigint vehicle_inspection_id FK
        varchar check_point
        varchar result
        text comment
        varchar photo_path
    }
    vehicle_inspection_shots {
        bigint id PK
        bigint vehicle_inspection_id FK
        varchar moment
        varchar shot
        varchar path
    }
    vehicle_items {
        bigint id PK
        bigint vehicle_id FK
        varchar name
        smallint number
        varchar serial_number
        varchar status
        text comments
        timestamp deleted_at
    }
    vehicle_item_checks {
        bigint id PK
        bigint vehicle_inspection_id FK
        bigint vehicle_item_id FK
        varchar name
        varchar departure_status
        text departure_comment
        varchar arrival_status
        text arrival_comment
    }
    vehicle_item_events {
        bigint id PK
        bigint vehicle_id FK
        bigint vehicle_item_id FK
        varchar item_name
        bigint vehicle_inspection_id FK
        bigint user_id FK
        varchar type
        json changes
        text reason
    }
    equipment {
        bigint id PK
        varchar name
        varchar description
        varchar serial_number UK
        varchar brand
        varchar model
        bigint business_unit_id FK
        varchar place
        bigint case_business_unit_id FK
        varchar condition
        date purchased_on
        varchar supplier
        varchar calibration_path
        text comments
        boolean is_active
        timestamp reviewed_at
    }
    equipment_items {
        bigint id PK
        bigint equipment_id FK
        varchar name
        varchar serial_number
        varchar brand
        varchar model
        bigint business_unit_id FK
        varchar place
        varchar condition
        text comments
        timestamp deleted_at
    }
    equipment_loans {
        bigint id PK
        bigint requisition_id FK
        bigint equipment_id FK
        bigint handed_out_by FK
        timestamp handed_out_at
        varchar departure_condition
        timestamp confirmed_at
        text confirmation_notes
        bigint received_by FK
        timestamp returned_at
        varchar return_condition
        text return_notes
    }
    equipment_loan_items {
        bigint id PK
        bigint equipment_loan_id FK
        bigint equipment_item_id FK
        varchar name
        varchar serial_number
        varchar condition_out
        boolean was_received
        varchar condition_in
        text comment
    }
    equipment_events {
        bigint id PK
        bigint equipment_id FK
        bigint equipment_item_id FK
        varchar item_name
        bigint equipment_loan_id FK
        bigint user_id FK
        varchar type
        json changes
        varchar condition
        text reason
    }
```

`approvals` es una relación polimórfica: `approvable_type` indica si el registro es de una requisición (`requisition`), de una comprobación (`expense_report`) o de un pago (`payment`, el depósito o la devolución del sobrante que registra el solicitante), y `approvable_id` cuál. Los alias están en el morph map de `AppServiceProvider`.

`document_exports` también es polimórfica: `exportable_type` es `requisition` o `expense_report` y queda vacío en el reporte general, que se arma con `filters`. Por eso no aparece en el diagrama su relación con requisiciones ni comprobaciones.

Los roles y permisos usan las tablas de `spatie/laravel-permission` (`roles`, `permissions`, `model_has_roles`, `model_has_permissions` y `role_has_permissions`), que no aparecen en el diagrama.

## Diccionario de datos

La columna **Origen** indica de qué parte de los formatos de Excel viene cada dato.

### users

Tabla de Laravel; se le agregan `signature_path`, `deactivated_at` y `coordinator_id`.

| Campo          | Tipo                              | Descripción                                                                                        | Origen               |
| -------------- | --------------------------------- | -------------------------------------------------------------------------------------------------- | -------------------- |
| id             | bigint unsigned, PK               |                                                                                                    |                      |
| name           | varchar(255)                      | Nombre completo                                                                                    | Solicitante          |
| email          | varchar(255), único               | Correo para iniciar sesión                                                                         |                      |
| signature_path | varchar(255), nulo                | Imagen de su firma en el disco privado; se imprime en el PDF cuando envía o autoriza               |                      |
| deactivated_at | timestamp, nulo                   | Cuándo se le quitó el acceso; vacío si puede entrar                                                |                      |
| coordinator_id | bigint unsigned, FK → users, nulo | **Sin uso**: cualquier coordinador autoriza, basta con el rol. Pendiente de eliminar con el senior | Autoriza coordinador |

### bank_accounts

Cuentas del empleado para depósitos y reembolsos. No se editan: si cambia la cuenta se da de alta una nueva y la anterior se desactiva, para que las requisiciones viejas conserven a qué cuenta se depositó.

| Campo          | Tipo                        | Descripción                              | Origen                   |
| -------------- | --------------------------- | ---------------------------------------- | ------------------------ |
| id             | bigint unsigned, PK         |                                          |                          |
| user_id        | bigint unsigned, FK → users | Dueño de la cuenta                       |                          |
| bank_name      | varchar(100)                | Banco                                    | Banco                    |
| account_holder | varchar(150)                | Titular                                  | Nombre (datos bancarios) |
| account_type   | varchar(20)                 | `debit_card`, `account` o `clabe`        | "(No. de tarjeta)"       |
| account_number | text, cifrado               | Número de tarjeta, cuenta o CLABE        | Cuenta / Cta. bancaria   |
| is_active      | boolean, por defecto true   | Si se puede usar en nuevas requisiciones |                          |

### departments

| Campo | Tipo                | Descripción                            | Origen |
| ----- | ------------------- | -------------------------------------- | ------ |
| id    | bigint unsigned, PK |                                        |        |
| name  | varchar(100)        | Nombre del área (por ejemplo, Técnico) | Área   |

### business_units

| Campo | Tipo                | Descripción                       | Origen            |
| ----- | ------------------- | --------------------------------- | ----------------- |
| id    | bigint unsigned, PK |                                   |                   |
| code  | varchar(10), único  | Clave que va en el folio (`SALT`) | Folio             |
| name  | varchar(100)        | Nombre (Saltillo)                 | Unidad de negocio |

### projects

| Campo | Tipo                | Descripción              | Origen   |
| ----- | ------------------- | ------------------------ | -------- |
| id    | bigint unsigned, PK |                          |          |
| code  | varchar(50), único  | Clave que va en el folio | Folio    |
| name  | varchar(150)        | Nombre del proyecto      | Proyecto |

### vehicles

| Campo                    | Tipo                      | Descripción                                                         | Origen                         |
| ------------------------ | ------------------------- | ------------------------------------------------------------------- | ------------------------------ |
| id                       | bigint unsigned, PK       |                                                                     |                                |
| model                    | varchar(100)              | Modelo del vehículo                                                 | Etiqueta del concepto Traslado |
| plate_number             | varchar(20), nulo         | Placas                                                              |                                |
| tank_capacity_liters     | decimal(6,2)              | Capacidad del tanque                                                | Auto litros del tanque         |
| km_per_liter             | decimal(6,2)              | Rendimiento                                                         | Eficiencia km/L                |
| is_active                | boolean, por defecto true | Si se puede elegir                                                  |                                |
| insurance_expires_on     | date, nulo                | Último día en que vale el seguro. Obligatorio en el formulario      |                                |
| verification_expires_on  | date, nulo                | Último día en que vale la verificación                              |                                |
| insurance_last_notice    | varchar(30), nulo         | Último aviso del seguro que se mandó por correo (`soon:2027-01-15`) |                                |
| verification_last_notice | varchar(30), nulo         | Último aviso de la verificación que se mandó por correo             |                                |

### expense_types

Un solo catálogo para los conceptos de la requisición y las categorías de la comprobación (ver el catálogo inicial en [reglas de negocio](reglas-de-negocio.md#tipos-de-gasto)).

| Campo              | Tipo                      | Descripción                                                         | Origen                          |
| ------------------ | ------------------------- | ------------------------------------------------------------------- | ------------------------------- |
| id                 | bigint unsigned, PK       |                                                                     |                                 |
| code               | varchar(30), único        | Clave interna (`fuel`, `meals`…)                                    |                                 |
| name               | varchar(100)              | Nombre que se muestra                                               | Concepto / columna de categoría |
| calculation_method | varchar(30)               | Cómo se calcula el importe en la requisición                        | Fórmulas del Excel              |
| default_unit       | varchar(20)               | Unidad por defecto                                                  | Unidad                          |
| cap_per_person     | decimal(12,2), nulo       | Tope por persona con factura al comprobar; si se pasa, se justifica | Compromisos                     |
| is_requestable     | boolean, por defecto true | Si se puede pedir en una requisición                                |                                 |
| sort_order         | smallint unsigned         | Orden en pantalla, igual al de las columnas del Excel               |                                 |

### expense_rates

Tarifas con vigencia, para que un cambio no altere requisiciones anteriores.

| Campo           | Tipo                                | Descripción                      | Origen                                    |
| --------------- | ----------------------------------- | -------------------------------- | ----------------------------------------- |
| id              | bigint unsigned, PK                 |                                  |                                           |
| expense_type_id | bigint unsigned, FK → expense_types | Tipo de gasto                    |                                           |
| name            | varchar(100)                        | Por ejemplo "Comida con factura" | Compromisos                               |
| amount          | decimal(12,2)                       | Monto                            | Autorizado por comida, costo de gasolina… |
| valid_from      | date                                | Inicio de vigencia               |                                           |
| valid_until     | date, nulo                          | Fin de vigencia; nulo = vigente  |                                           |

### requisitions

| Campo               | Tipo                                 | Descripción                                                         | Origen                                          |
| ------------------- | ------------------------------------ | ------------------------------------------------------------------- | ----------------------------------------------- |
| id                  | bigint unsigned, PK                  |                                                                     |                                                 |
| number              | varchar(50), único                   | Folio completo, generado por el sistema                             | No. de requisición                              |
| sequence            | int unsigned                         | Consecutivo del folio                                               | Folio                                           |
| requester_id        | bigint unsigned, FK → users          | Solicitante                                                         | Solicitante                                     |
| bank_account_id     | bigint unsigned, FK → bank_accounts  | Cuenta donde se deposita                                            | Datos bancarios                                 |
| department_id       | bigint unsigned, FK → departments    | Área                                                                | Área                                            |
| business_unit_id    | bigint unsigned, FK → business_units | Unidad de negocio                                                   | Folio / unidad de negocio                       |
| project_id          | bigint unsigned, FK → projects       | Proyecto                                                            | Proyecto                                        |
| vehicle_id          | bigint unsigned, FK → vehicles, nulo | Vehículo de la empresa que se lleva, aunque no pida gasolina        | No está en el Excel                             |
| is_deductible       | boolean, default true                | Falso en la [requisición NC](reglas-de-negocio.md#requisiciones-nc) | Requisición aparte para lo que no tiene factura |
| service_description | text                                 | Qué se va a hacer                                                   | Descripción del servicio                        |
| service_location    | varchar(100), nulo                   | Ciudad del servicio                                                 | Ciudad sin etiqueta en la comprobación          |
| requested_on        | date                                 | Fecha de solicitud                                                  | Fecha de solicitud                              |
| starts_on / ends_on | date                                 | Fechas del servicio                                                 | Duración de servicio                            |
| status              | varchar(30)                          | Estado (ver [reglas de negocio](reglas-de-negocio.md#estados))      |                                                 |
| approved_amount     | decimal(12,2), nulo                  | Total autorizado; nulo hasta que se aprueba                         | Total depósito aprobado                         |
| submitted_at        | timestamp, nulo                      | Cuándo el solicitante la envió                                      | Firma del solicitante                           |
| terms_accepted_at   | timestamp, nulo                      | Cuándo aceptó los compromisos                                       | Compromisos                                     |
| closed_at           | timestamp, nulo                      | Cuándo se cerró el saldo                                            |                                                 |
| closed_by           | bigint unsigned, FK → users, nulo    | Quién cerró el saldo (gerente o administrador)                      |                                                 |
| cancelled_at        | timestamp, nulo                      | Cuándo se canceló                                                   |                                                 |
| cancelled_by        | bigint unsigned, FK → users, nulo    | Quién la canceló (solicitante, gerente o administrador)             |                                                 |
| cancellation_reason | varchar(500), nulo                   | Por qué se canceló                                                  |                                                 |

### requisition_items

Cada renglón de la tabla de conceptos. Cada concepto usa solo los campos que le aplican; los demás quedan nulos.

| Campo                | Tipo                                 | Descripción                            | Origen                             |
| -------------------- | ------------------------------------ | -------------------------------------- | ---------------------------------- |
| id                   | bigint unsigned, PK                  |                                        |                                    |
| requisition_id       | bigint unsigned, FK → requisitions   | Requisición                            |                                    |
| expense_type_id      | bigint unsigned, FK → expense_types  | Tipo de gasto                          | Concepto                           |
| vehicle_id           | bigint unsigned, FK → vehicles, nulo | Vehículo (solo traslado)               | Etiqueta del concepto              |
| description          | varchar(255), nulo                   | Descripción libre                      | Descripción                        |
| people_count         | tinyint unsigned, nulo               | Número de personas                     | # de personas                      |
| origin / destination | varchar(150), nulo                   | Origen y destino                       | Origen / Destino                   |
| distance_km          | decimal(8,2), nulo                   | Distancia                              | Distancia (km)                     |
| tank_capacity_liters | decimal(6,2), nulo                   | Copia del vehículo al momento de pedir | Auto litros del tanque             |
| km_per_liter         | decimal(6,2), nulo                   | Copia del vehículo al momento de pedir | Eficiencia km/L                    |
| fuel_price_per_liter | decimal(8,2), nulo                   | Precio del litro                       | Costo de gasolina                  |
| days                 | smallint unsigned, nulo              | Días                                   | Cantidad de días / días este viaje |
| meals_per_day        | tinyint unsigned, nulo               | Comidas por día                        | Veces por día                      |
| unit_price           | decimal(12,2)                        | Precio unitario                        | Precio unitario                    |
| quantity             | decimal(8,2)                         | Cantidad                               | Cantidad                           |
| unit                 | varchar(20)                          | Unidad                                 | Unidad                             |
| amount               | decimal(12,2)                        | Importe; se calcula y se guarda        | Cantidad final por concepto        |

### payments

Movimientos de dinero entre DIAPSA y el empleado.

| Campo          | Tipo                               | Descripción                                                | Origen                              |
| -------------- | ---------------------------------- | ---------------------------------------------------------- | ----------------------------------- |
| id             | bigint unsigned, PK                |                                                            |                                     |
| requisition_id | bigint unsigned, FK → requisitions | Requisición                                                |                                     |
| type           | varchar(30)                        | `advance`, `reimbursement`, `refund` o `payroll_deduction` | Depósito / pago recibido / sobrante |
| payment_method | varchar(20)                        | `card`, `transfer` o `cash`                                | Tarjeta                             |
| source_account | varchar(100), nulo                 | Cuenta de la empresa de donde sale                         | Renglón de depósito                 |
| paid_on        | date                               | Fecha                                                      | Renglón de depósito                 |
| amount         | decimal(12,2)                      | Importe                                                    | Importe abonado                     |
| reference      | varchar(100), nulo                 | Referencia bancaria                                        |                                     |
| proof_path     | varchar(255), nulo                 | Archivo del comprobante de pago                            |                                     |

### expense_reports

| Campo          | Tipo                               | Descripción                                                    | Origen                                        |
| -------------- | ---------------------------------- | -------------------------------------------------------------- | --------------------------------------------- |
| id             | bigint unsigned, PK                |                                                                |                                               |
| requisition_id | bigint unsigned, FK → requisitions | Requisición que se comprueba                                   | No. de requisición                            |
| sequence       | smallint unsigned                  | Número de comprobación parcial                                 | No. de partida o partidas                     |
| status         | varchar(30)                        | Estado (ver [reglas de negocio](reglas-de-negocio.md#estados)) |                                               |
| notes          | text, nulo                         | Observaciones                                                  | Observaciones                                 |
| submitted_at   | timestamp, nulo                    | Cuándo se envió                                                | Fecha de comprobación / firma del solicitante |

### expenses

Cada factura o ticket es un renglón, con su tipo de gasto. Sustituye a las columnas por categoría del Excel.

| Campo             | Tipo                                  | Descripción                                                   | Origen                     |
| ----------------- | ------------------------------------- | ------------------------------------------------------------- | -------------------------- |
| id                | bigint unsigned, PK                   |                                                               |                            |
| expense_report_id | bigint unsigned, FK → expense_reports | Comprobación                                                  |                            |
| expense_type_id   | bigint unsigned, FK → expense_types   | Categoría                                                     | Columna de categoría       |
| people_count      | tinyint unsigned, nulo                | Para cuántas personas fue; solo en tipos con tope por persona | Compromisos                |
| line_number       | smallint unsigned                     | Número de renglón                                             | Consecutivo                |
| receipt_type      | varchar(30)                           | `cfdi_invoice`, `non_fiscal_receipt` o `no_receipt`           |                            |
| invoice_number    | varchar(100), nulo                    | Serie y folio de la factura                                   | No. de factura             |
| cfdi_uuid         | char(36), único, nulo                 | UUID del CFDI; evita comprobar dos veces la misma factura     |                            |
| issuer_rfc        | varchar(13), nulo                     | RFC del emisor                                                |                            |
| vendor_name       | varchar(200)                          | Establecimiento                                               | Nombre del establecimiento |
| incurred_on       | date                                  | Fecha del gasto                                               |                            |
| subtotal          | decimal(12,2)                         | Subtotal                                                      |                            |
| tax_amount        | decimal(12,2)                         | IVA                                                           | IVA                        |
| total_amount      | decimal(12,2)                         | Total                                                         | Total                      |
| justification     | text, nulo                            | Justificación (excesos o gastos sin factura)                  | Compromisos                |
| xml_path          | varchar(255), nulo                    | Archivo XML del CFDI                                          |                            |
| receipt_path      | varchar(255), nulo                    | PDF o foto del comprobante                                    |                            |

### approvals

| Campo           | Tipo                        | Descripción                                                                                                                                 | Origen                                                                        |
| --------------- | --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| id              | bigint unsigned, PK         |                                                                                                                                             |                                                                               |
| approvable_type | varchar(50)                 | `requisition`, `expense_report` o `payment`                                                                                                 |                                                                               |
| approvable_id   | bigint unsigned             | Id de la requisición, comprobación o pago                                                                                                   |                                                                               |
| approver_id     | bigint unsigned, FK → users | Quién autoriza o confirma; el depósito y la devolución los registra el solicitante                                                          | Autoriza coordinador / administración / firma de autorización / pago recibido |
| stage           | varchar(30)                 | `coordinator`, `manager`, `deposit_confirmation` o `refund`                                                                                 |                                                                               |
| decision        | varchar(20)                 | `approved`, `rejected` o `returned`; en la confirmación del depósito, `confirmed`; en la devolución del sobrante, `registered` o `rejected` |                                                                               |
| comments        | text, nulo                  | Comentario                                                                                                                                  |                                                                               |
| decided_at      | timestamp                   | Cuándo se registró                                                                                                                          |                                                                               |

### document_exports

PDF que alguien pidió. Se genera en la cola y solo lo descarga quien lo pidió. El archivo se borra al descargarse y el registro a las 24 horas (`PDF_TTL_HOURS`). No viene de los formatos de Excel.

| Campo           | Tipo                        | Descripción                                                   | Origen |
| --------------- | --------------------------- | ------------------------------------------------------------- | ------ |
| id              | bigint unsigned, PK         |                                                               |        |
| user_id         | bigint unsigned, FK → users | Quién lo pidió y el único que lo descarga                     |        |
| type            | varchar(30)                 | `requisition`, `expense_report` o `requisitions_report`       |        |
| exportable_type | varchar(50), nulo           | `requisition` o `expense_report`; vacío en el reporte general |        |
| exportable_id   | bigint unsigned, nulo       | Id de la requisición o comprobación                           |        |
| filters         | json, nulo                  | Periodo y proyecto del reporte general                        |        |
| status          | varchar(20)                 | `pending`, `processing`, `completed` o `failed`               |        |
| file_name       | varchar(255), nulo          | Nombre con el que se descarga                                 |        |
| path            | varchar(255), nulo          | Ruta en el disco privado; vacía cuando ya se descargó         |        |
| error           | text, nulo                  | Por qué falló                                                 |        |
| completed_at    | timestamp, nulo             | Cuándo quedó listo                                            |        |

### vehicle_inspections

Revisión del vehículo antes de un viaje en auto: una por cada vehículo que usa la requisición en sus partidas de traslado (ver [reglas](reglas-de-negocio.md#revisión-del-vehículo)). Se crea cuando el solicitante asigna al responsable y queda pendiente mientras `inspected_at` está vacío. Índice único en `(requisition_id, vehicle_id)`.

| Campo                    | Tipo                               | Descripción                                                                                      | Origen |
| ------------------------ | ---------------------------------- | ------------------------------------------------------------------------------------------------ | ------ |
| id                       | bigint unsigned, PK                |                                                                                                  |        |
| requisition_id           | bigint unsigned, FK → requisitions | Requisición del viaje                                                                            |        |
| vehicle_id               | bigint unsigned, FK → vehicles     | Vehículo revisado                                                                                |        |
| inspector_id             | bigint unsigned, FK → users        | Responsable de la revisión: llena el checklist y sube las fotos                                  |        |
| assigned_by              | bigint unsigned, FK → users        | Quién asignó al responsable (el solicitante)                                                     |        |
| departure_km             | int unsigned, nulo                 | Kilometraje al salir; obligatorio al llenar la revisión                                          |        |
| departure_fuel_level     | varchar(20), nulo                  | Combustible al salir: `reserve`, `quarter`, `half`, `three_quarters` o `full` (enum `FuelLevel`) |        |
| destination_arrival_km   | int unsigned, nulo                 | Kilometraje al llegar al destino                                                                 |        |
| destination_departure_km | int unsigned, nulo                 | Kilometraje al salir del destino para regresar                                                   |        |
| arrival_km               | int unsigned, nulo                 | Kilometraje al volver al punto de partida                                                        |        |
| arrival_fuel_level       | varchar(20), nulo                  | Combustible al regresar, con los mismos valores; obligatorio al registrar el regreso             |        |
| arrival_damage           | text, nulo                         | Daño con el que regresó; vacío = sin daños. Sus fotos están en `vehicle_inspection_shots`        |        |
| notes                    | text, nulo                         | Observaciones generales                                                                          |        |
| inspected_at             | timestamp, nulo                    | Cuándo la guardó el responsable por última vez; vacío = pendiente                                |        |
| arrived_at               | timestamp, nulo                    | Cuándo se registró el regreso                                                                    |        |

Cada kilometraje es igual o mayor que el anterior del viaje, sin contar los que falten. Los recorridos no se guardan, se calculan al mostrarlos:

- **Ida**: `destination_arrival_km − departure_km`.
- **En el destino**: `destination_departure_km − destination_arrival_km`.
- **Regreso**: `arrival_km − destination_departure_km`.
- **Total**: `arrival_km − departure_km`.

### vehicle_maintenances

Historial de mantenimientos de cada vehículo (ver [reglas](reglas-de-negocio.md#mantenimientos)). Índice en `(vehicle_id, performed_on)`.

| Campo         | Tipo                           | Descripción                                                               |
| ------------- | ------------------------------ | ------------------------------------------------------------------------- |
| id            | bigint unsigned, PK            |                                                                           |
| vehicle_id    | bigint unsigned, FK → vehicles | Vehículo                                                                  |
| registered_by | bigint unsigned, FK → users    | Quién lo registró                                                         |
| type          | varchar(20)                    | `preventive` o `corrective` (enum `MaintenanceType`)                      |
| performed_on  | date                           | Fecha del servicio; no puede ser posterior a hoy                          |
| odometer_km   | int unsigned                   | Kilometraje del vehículo en el servicio                                   |
| description   | text                           | Qué se le hizo                                                            |
| workshop      | varchar(150), nulo             | Taller                                                                    |
| cost          | decimal(12,2), nulo            | Costo                                                                     |
| receipt_path  | varchar(255), nulo             | Factura o foto (PDF, JPG, PNG o WEBP de hasta 10 MB), en el disco privado |
| created_at    | timestamp                      |                                                                           |
| updated_at    | timestamp                      |                                                                           |

### scheduled_services

Servicios que le tocan a cada vehículo cada cierto tiempo (ver [reglas](reglas-de-negocio.md#mantenimientos)). Único por `(vehicle_id, name)`. Se borran con el vehículo. Cuándo toca cada uno no se guarda: se calcula.

| Campo           | Tipo                           | Descripción                                                                               |
| --------------- | ------------------------------ | ----------------------------------------------------------------------------------------- |
| id              | bigint unsigned, PK            |                                                                                           |
| vehicle_id      | bigint unsigned, FK → vehicles | Vehículo                                                                                  |
| name            | varchar(100)                   | Servicio, por ejemplo «Cambio de aceite»                                                  |
| interval_km     | int unsigned, nulo             | Cada cuántos kilómetros toca; obligatorio si no hay meses                                 |
| interval_months | smallint unsigned, nulo        | Cada cuántos meses toca                                                                   |
| baseline_on     | date                           | Cuándo se hizo por última vez antes de llevar el historial aquí                           |
| baseline_km     | int unsigned                   | Con qué kilometraje se hizo esa vez                                                       |
| last_notice     | varchar(50), nulo              | Último aviso enviado por correo: estado, fecha y kilometraje de la última vez que se hizo |
| created_at      | timestamp                      |                                                                                           |
| updated_at      | timestamp                      |                                                                                           |

### maintenance_services

Qué servicios programados se hicieron en cada mantenimiento. Llave primaria: las dos columnas. Se borra con cualquiera de los dos.

| Campo                  | Tipo                                       | Descripción         |
| ---------------------- | ------------------------------------------ | ------------------- |
| vehicle_maintenance_id | bigint unsigned, FK → vehicle_maintenances | Mantenimiento       |
| scheduled_service_id   | bigint unsigned, FK → scheduled_services   | Servicio programado |

### vehicle_inspection_items

Un renglón por cada uno de los 17 puntos de la revisión. Índice único en `(vehicle_inspection_id, check_point)`.

| Campo                 | Tipo                                      | Descripción                                                                     | Origen |
| --------------------- | ----------------------------------------- | ------------------------------------------------------------------------------- | ------ |
| id                    | bigint unsigned, PK                       |                                                                                 |        |
| vehicle_inspection_id | bigint unsigned, FK → vehicle_inspections | Revisión                                                                        |        |
| check_point           | varchar(40)                               | Punto revisado; valores del enum `VehicleCheckPoint` (ver tabla abajo)          |        |
| result                | varchar(20)                               | `ok` (bien o sí), `needs_attention` (requiere atención o no) o `not_applicable` |        |
| comment               | text, nulo                                | Comentario; obligatorio con `needs_attention`, excepto en Documentos            |        |
| photo_path            | varchar(255), nulo                        | Foto opcional (JPG, PNG o WEBP de hasta 10 MB), en el disco privado             |        |

Los puntos son un enum y no un catálogo: la lista es fija y viene de la política de DIAPSA, el orden en pantalla es el del enum y agregar uno no requiere migración. En pantalla se agrupan para llenarlos más rápido en el celular. El grupo Documentos pregunta si el vehículo lo lleva (`VehicleCheckPoint::isCarried()`); los demás, en qué estado está. Dos grupos ya no se preguntan (`VehicleCheckPoint::asked()`) y solo los tienen las revisiones anteriores: Equipo a bordo, que ahora es el inventario del vehículo (`vehicle_item_checks`), y Ruta. Si el vehículo de una de esas revisiones se vuelve a revisar, esas respuestas se quitan; las de Equipo a bordo, solo si se revisa el inventario.

| Grupo               | `check_point`           | En pantalla                                          |
| ------------------- | ----------------------- | ---------------------------------------------------- |
| Documentos          | `registration_card`     | Tarjeta de circulación                               |
| Documentos          | `insurance_policy`      | Póliza de seguro vigente                             |
| Documentos          | `emissions_certificate` | Verificación vigente                                 |
| Equipo a bordo      | `spare_tire`            | Llanta de refacción                                  |
| Equipo a bordo      | `jack`                  | Gato                                                 |
| Equipo a bordo      | `lug_wrench`            | Llave de cruz                                        |
| Equipo a bordo      | `warning_triangles`     | Triángulos de seguridad                              |
| Equipo a bordo      | `jumper_cables`         | Cables pasacorriente                                 |
| Equipo a bordo      | `fire_extinguisher`     | Extintor                                             |
| Equipo a bordo      | `first_aid_kit`         | Botiquín                                             |
| Seguridad           | `brakes`                | Frenos y nivel de líquido de frenos                  |
| Seguridad           | `lights`                | Luces delanteras, traseras, direccionales y de freno |
| Seguridad           | `tires`                 | Presión y desgaste de los neumáticos                 |
| Seguridad           | `suspension`            | Suspensión y amortiguadores                          |
| Motor y fluidos     | `engine_oil`            | Nivel y estado del aceite del motor                  |
| Motor y fluidos     | `coolant`               | Nivel de líquido refrigerante                        |
| Motor y fluidos     | `transmission_fluid`    | Nivel de líquido de transmisión                      |
| Motor y fluidos     | `fluid_leaks`           | Posibles fugas de líquidos                           |
| Motor y fluidos     | `engine_belts`          | Estado de las bandas del motor                       |
| Motor y fluidos     | `hoses_clamps`          | Mangueras y abrazaderas                              |
| Motor y fluidos     | `spark_plugs_filters`   | Bujías, cables y filtros                             |
| Eléctrico y confort | `battery`               | Batería y estado de los bornes                       |
| Eléctrico y confort | `wipers`                | Limpiaparabrisas y líquido limpiaparabrisas          |
| Eléctrico y confort | `air_conditioning`      | Aire acondicionado y climatización                   |
| Ruta                | `planned_route`         | Ruta planeada                                        |

### vehicle_inspection_shots

Fotos del vehículo de cada revisión, al salir y al regresar (ver [reglas](reglas-de-negocio.md#fotos-del-vehículo)): una por toma en cada momento y hasta 6 de daños por momento. Se borran con la revisión. Índice en `(vehicle_inspection_id, moment, shot)`.

| Campo                 | Tipo                                      | Descripción                                                                             |
| --------------------- | ----------------------------------------- | --------------------------------------------------------------------------------------- |
| id                    | bigint unsigned, PK                       |                                                                                         |
| vehicle_inspection_id | bigint unsigned, FK → vehicle_inspections | Revisión                                                                                |
| moment                | varchar(20)                               | `departure` (al salir) o `arrival` (al regresar) (enum `InspectionMoment`)              |
| shot                  | varchar(30)                               | Toma, del enum `VehicleShot`: una de las 8 obligatorias o `damage`, que puede repetirse |
| path                  | varchar(255)                              | Foto (JPG, PNG o WEBP de hasta 10 MB), en el disco privado                              |
| created_at            | timestamp                                 |                                                                                         |
| updated_at            | timestamp                                 |                                                                                         |

| `shot`             | En pantalla                |
| ------------------ | -------------------------- |
| `front`            | Delantera                  |
| `rear`             | Posterior                  |
| `right_side`       | Lateral derecha            |
| `left_side`        | Lateral izquierda          |
| `instrument_panel` | Panel (vehículo encendido) |
| `dashboard`        | Tablero                    |
| `trunk`            | Cajuela                    |
| `engine`           | Motor                      |
| `damage`           | Daño                       |

### vehicle_items

Lo que lleva cada vehículo, una fila por pieza (ver [reglas](reglas-de-negocio.md#inventario-del-vehículo)). Los que se dan de baja no se borran (`deleted_at`).

| Campo         | Tipo                           | Descripción                                                         |
| ------------- | ------------------------------ | ------------------------------------------------------------------- |
| id            | bigint unsigned, PK            |                                                                     |
| vehicle_id    | bigint unsigned, FK → vehicles | Vehículo                                                            |
| name          | varchar(150)                   | Artículo                                                            |
| number        | smallint unsigned, nulo        | Qué pieza es; vacío si es la única                                  |
| serial_number | varchar(60), nulo              | Número de serie                                                     |
| status        | varchar(20)                    | `good` (bueno), `fair` (regular), `poor` (malo) o `missing` (falta) |
| comments      | text, nulo                     | Comentarios                                                         |
| created_at    | timestamp                      |                                                                     |
| updated_at    | timestamp                      |                                                                     |
| deleted_at    | timestamp, nulo                | Cuándo se dio de baja                                               |

### vehicle_item_checks

Cómo se encontró cada artículo del vehículo al salir a un viaje y al regresar. Único por `(vehicle_inspection_id, vehicle_item_id)`.

| Campo                 | Tipo                                      | Descripción                                                |
| --------------------- | ----------------------------------------- | ---------------------------------------------------------- |
| id                    | bigint unsigned, PK                       |                                                            |
| vehicle_inspection_id | bigint unsigned, FK → vehicle_inspections | Revisión                                                   |
| vehicle_item_id       | bigint unsigned, FK → vehicle_items       | Artículo                                                   |
| name                  | varchar(150)                              | Cómo se llamaba en ese viaje                               |
| departure_status      | varchar(20)                               | Estado al salir: `good`, `fair`, `poor` o `missing`        |
| departure_comment     | text, nulo                                | Qué pasó, si faltaba o estaba malo                         |
| arrival_status        | varchar(20), nulo                         | Estado al regresar; vacío si no ha regresado o si no salió |
| arrival_comment       | text, nulo                                | Qué pasó en el viaje                                       |
| created_at            | timestamp                                 |                                                            |
| updated_at            | timestamp                                 |                                                            |

### vehicle_item_events

El historial de lo que lleva cada vehículo. No se edita ni se borra.

| Campo                 | Tipo                                            | Descripción                                                              |
| --------------------- | ----------------------------------------------- | ------------------------------------------------------------------------ |
| id                    | bigint unsigned, PK                             |                                                                          |
| vehicle_id            | bigint unsigned, FK → vehicles                  | Vehículo                                                                 |
| vehicle_item_id       | bigint unsigned, FK → vehicle_items             | Artículo                                                                 |
| item_name             | varchar(150)                                    | Cómo se llamaba                                                          |
| vehicle_inspection_id | bigint unsigned, FK → vehicle_inspections, nulo | Viaje en el que pasó                                                     |
| user_id               | bigint unsigned, FK → users                     | Quién lo hizo                                                            |
| type                  | varchar(20)                                     | `added`, `edited`, `departure`, `arrival`, `replaced` o `retired`        |
| changes               | json                                            | Qué cambió: `[{"field", "from", "to"}]`, con las palabras de ese momento |
| reason                | text, nulo                                      | Por qué                                                                  |
| created_at            | timestamp                                       | Cuándo                                                                   |

### equipment

Los equipos de trabajo (ver [reglas](reglas-de-negocio.md#equipos)). **Origen**: los renglones en azul del Excel de control de inventario.

| Campo                 | Tipo                                       | Descripción                                                       | Origen          |
| --------------------- | ------------------------------------------ | ----------------------------------------------------------------- | --------------- |
| id                    | bigint unsigned, PK                        |                                                                   | No. artículo    |
| name                  | varchar(100)                               | Nombre (`UP15000`)                                                | Nombre          |
| description           | varchar(150)                               | Qué equipo es                                                     | Descripción     |
| serial_number         | varchar(60), nulo, único                   | Número de serie                                                   | N° de serie     |
| brand                 | varchar(100), nulo                         | Marca                                                             | Marca           |
| model                 | varchar(100), nulo                         | Modelo                                                            | Modelo          |
| business_unit_id      | bigint unsigned, FK → business_units       | Ciudad donde se guarda                                            | Departamento    |
| place                 | varchar(20)                                | `safe` (caja fuerte), `office` (oficina) o `case` (maletín)       | Lugar           |
| case_business_unit_id | bigint unsigned, FK → business_units, nulo | Ciudad donde está su maletín                                      | Maletín         |
| condition             | varchar(20)                                | `good` (buena), `fair` (media), `poor` (mala) o `missing` (falta) | Condición       |
| purchased_on          | date, nulo                                 | Fecha de compra                                                   | Fecha de compra |
| supplier              | varchar(150), nulo                         | Proveedor                                                         | Proveedor       |
| calibration_path      | varchar(255), nulo                         | Calibración (PDF o imagen), en el disco privado                   | Calibración     |
| comments              | text, nulo                                 | Comentarios                                                       | Comentarios     |
| is_active             | boolean, por defecto true                  | Si se puede elegir                                                |                 |
| reviewed_at           | timestamp, nulo                            | Última vez que se revisó con todos sus artículos                  |                 |

### equipment_items

Los artículos que incluye cada equipo, una pieza por renglón. Los que se dan de baja se conservan con `deleted_at` (soft delete). **Origen**: los renglones debajo de cada equipo en el mismo Excel.

| Campo            | Tipo                                 | Descripción                                                                      | Origen       |
| ---------------- | ------------------------------------ | -------------------------------------------------------------------------------- | ------------ |
| id               | bigint unsigned, PK                  |                                                                                  | No. artículo |
| equipment_id     | bigint unsigned, FK → equipment      | Equipo                                                                           |              |
| name             | varchar(150)                         | Qué artículo es                                                                  | Descripción  |
| serial_number    | varchar(60), nulo                    | Número de serie; obligatorio y único al guardar, vacío solo en piezas anteriores | N° de serie  |
| brand            | varchar(100), nulo                   | Marca                                                                            | Marca        |
| model            | varchar(100), nulo                   | Modelo                                                                           | Modelo       |
| business_unit_id | bigint unsigned, FK → business_units | Ciudad donde se guarda                                                           | Departamento |
| place            | varchar(20)                          | `safe`, `office` o `case`                                                        | Lugar        |
| condition        | varchar(20)                          | `good`, `fair`, `poor` o `missing` (falta)                                       | Condición    |
| comments         | text, nulo                           | Comentarios                                                                      | Comentarios  |
| deleted_at       | timestamp, nulo                      | Cuándo se dio de baja                                                            |              |

### equipment_loans

Un equipo que pide una requisición, desde que se elige hasta que regresa. Índice único en `(requisition_id, equipment_id)`. De aquí salen el responsable, el proyecto y la disponibilidad del equipo.

| Campo               | Tipo                               | Descripción                                                     |
| ------------------- | ---------------------------------- | --------------------------------------------------------------- |
| id                  | bigint unsigned, PK                |                                                                 |
| requisition_id      | bigint unsigned, FK → requisitions | Viaje que lo pide                                               |
| equipment_id        | bigint unsigned, FK → equipment    | Equipo                                                          |
| handed_out_by       | bigint unsigned, FK → users, nulo  | Quién lo entregó                                                |
| handed_out_at       | timestamp, nulo                    | Cuándo salió; vacío si todavía no sale                          |
| departure_condition | varchar(20), nulo                  | Condición en que salió: `good` o `fair`                         |
| confirmed_at        | timestamp, nulo                    | Cuándo confirmó quien se lo llevó                               |
| confirmation_notes  | text, nulo                         | Qué dice que no recibió, u observaciones                        |
| received_by         | bigint unsigned, FK → users, nulo  | Quién lo recibió                                                |
| returned_at         | timestamp, nulo                    | Cuándo regresó; vacío si sigue en campo                         |
| return_condition    | varchar(20), nulo                  | Condición en que regresó: `good`, `fair`, `poor` o `missing`    |
| return_notes        | text, nulo                         | Observaciones al recibirlo; obligatorias con `poor` o `missing` |

### equipment_loan_items

Los artículos con los que salió el equipo. Guarda el nombre y el número de serie de ese momento, para que el historial no cambie si después se edita o se borra el artículo.

| Campo             | Tipo                                        | Descripción                                                          |
| ----------------- | ------------------------------------------- | -------------------------------------------------------------------- |
| id                | bigint unsigned, PK                         |                                                                      |
| equipment_loan_id | bigint unsigned, FK → equipment_loans       | Salida                                                               |
| equipment_item_id | bigint unsigned, FK → equipment_items, nulo | Artículo                                                             |
| name              | varchar(150)                                | Qué artículo era                                                     |
| serial_number     | varchar(60), nulo                           | Número de serie de la pieza que salió                                |
| condition_out     | varchar(20)                                 | Condición al salir                                                   |
| was_received      | boolean, nulo                               | Si quien se lo llevó dice que lo recibió; vacío mientras no confirma |
| condition_in      | varchar(20), nulo                           | Condición al regresar: `good`, `fair`, `poor` o `missing`            |
| comment           | text, nulo                                  | Qué pasó; obligatorio con `poor` o `missing`                         |

### equipment_events

El historial de los equipos y sus artículos (ver [reglas](reglas-de-negocio.md#equipos)). No se edita ni se borra; solo desaparece con un equipo registrado por error.

| Campo             | Tipo                                        | Descripción                                                                                     |
| ----------------- | ------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| id                | bigint unsigned, PK                         |                                                                                                 |
| equipment_id      | bigint unsigned, FK → equipment             | Equipo                                                                                          |
| equipment_item_id | bigint unsigned, FK → equipment_items, nulo | Artículo; vacío si es del equipo                                                                |
| item_name         | varchar(150), nulo                          | Cómo se llamaba el artículo                                                                     |
| equipment_loan_id | bigint unsigned, FK → equipment_loans, nulo | Salida en la que pasó                                                                           |
| user_id           | bigint unsigned, FK → users                 | Quién lo hizo                                                                                   |
| type              | varchar(20)                                 | `added`, `edited`, `handed_out`, `not_received`, `returned`, `reviewed`, `replaced` o `retired` |
| changes           | json                                        | Qué cambió: `[{"field", "from", "to"}]`, con las palabras de ese momento                        |
| condition         | varchar(20), nulo                           | Condición en que quedó, si cambió                                                               |
| reason            | text, nulo                                  | Por qué                                                                                         |
| created_at        | timestamp                                   | Cuándo                                                                                          |

## Campos calculados

No se guardan; el sistema los calcula al mostrarlos.

| Dato del Excel                                 | Cálculo                                                                   |
| ---------------------------------------------- | ------------------------------------------------------------------------- |
| Km por tanque                                  | `tank_capacity_liters × km_per_liter`                                     |
| Litros consumidos                              | `distance_km ÷ km_per_liter`                                              |
| Tanques estimados                              | litros consumidos ÷ `tank_capacity_liters`                                |
| Suma de comprobación y diferencia por concepto | Suma de `expenses.total_amount` del mismo tipo de gasto, contra lo pedido |
| Presupuesto por categoría (comprobación)       | Suma de `requisition_items.amount` por `expense_type_id`                  |
| Gastado por categoría                          | Suma de `expenses.total_amount` por `expense_type_id`                     |
| Disponible                                     | Presupuesto − gastado                                                     |
| Total a pagar                                  | Ver [saldo](reglas-de-negocio.md#saldo-y-cierre)                          |
| Recorrido del vehículo                         | `vehicle_inspections.arrival_km − departure_km`                           |

## Equivalencias español → inglés

| Excel / español                            | Tabla                      |
| ------------------------------------------ | -------------------------- |
| Requisición                                | `requisitions`             |
| Partida / concepto de la requisición       | `requisition_items`        |
| Concepto y categoría de gasto              | `expense_types`            |
| Tarifa                                     | `expense_rates`            |
| Depósito, reembolso, sobrante              | `payments`                 |
| Comprobación de gastos                     | `expense_reports`          |
| Gasto (factura o ticket)                   | `expenses`                 |
| Autorización / firma / pago recibido       | `approvals`                |
| Área                                       | `departments`              |
| Unidad de negocio                          | `business_units`           |
| Proyecto                                   | `projects`                 |
| Vehículo                                   | `vehicles`                 |
| Datos bancarios                            | `bank_accounts`            |
| PDF de requisición, comprobación o reporte | `document_exports`         |
| Revisión del vehículo                      | `vehicle_inspections`      |
| Punto de la revisión del vehículo          | `vehicle_inspection_items` |
| Foto del vehículo (toma o daño)            | `vehicle_inspection_shots` |
| Artículo del vehículo                      | `vehicle_items`            |
| Revisión de un artículo del vehículo       | `vehicle_item_checks`      |
| Equipo                                     | `equipment`                |
| Artículo del equipo                        | `equipment_items`          |
| Salida y devolución de un equipo           | `equipment_loans`          |
| Artículo que salió con un equipo           | `equipment_loan_items`     |
