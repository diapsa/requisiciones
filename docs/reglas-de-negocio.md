# Reglas de negocio

Reglas tomadas de los formatos de Excel actuales. Las marcadas como **por confirmar** tienen datos contradictorios en los archivos y deben validarse con administración antes de programarlas.

## Roles

Se manejan con `spatie/laravel-permission`. No hay registro público: el administrador da de alta a los usuarios.

| Rol           | En pantalla   | Qué hace                                                                                                                                                                             |
| ------------- | ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `requester`   | Solicitante   | Rol base. Captura requisiciones, registra el depósito que recibió, captura sus comprobaciones y registra la devolución del sobrante                                                  |
| `coordinator` | Coordinador   | Lo del solicitante, más la primera autorización de las requisiciones y comprobaciones, ver todas las requisiciones, atender los mantenimientos de los vehículos y llevar los equipos |
| `manager`     | Gerente       | Lo del solicitante, más la autorización final, revisar comprobaciones, cerrar saldos, ver todas las requisiciones, atender los mantenimientos de los vehículos y llevar los equipos  |
| `admin`       | Administrador | Todo, incluidos usuarios y catálogos                                                                                                                                                 |

- Basta con el rol: no se asigna un coordinador a cada solicitante. Cualquier coordinador puede dar la primera autorización y cualquier gerente la final.
- El coordinador da también la primera autorización de sus propias requisiciones; la autorización final siempre es de un gerente distinto. Fuera de eso, nadie autoriza sus propias requisiciones ni comprobaciones.
- Una requisición solo se puede enviar si hay al menos un coordinador que no esté desactivado, sea o no el solicitante.
- El gerente deposita fuera del sistema; quien lo registra es el solicitante, porque el gerente no siempre tiene tiempo.

### Desactivar usuarios

A quien ya tiene historial no se le borra, se le desactiva (`users.deactivated_at`). Lo hace el administrador desde «Usuarios»; nadie se desactiva a sí mismo.

- **Acceso**: no puede entrar, recuperar su contraseña ni usar su invitación, y si tenía una sesión abierta se cierra. Al activarlo de nuevo entra con la misma contraseña.
- **Dónde deja de aparecer**: no se puede elegir como responsable de revisar un vehículo ni para una cuenta bancaria nueva, y no recibe los avisos de vehículos. Su historial se conserva y sigue en los filtros.
- **Requisiciones sin cerrar**: solo el solicitante captura sus comprobaciones, así que lo que le falte comprobar queda detenido hasta activarlo. La pantalla avisa cuántas tiene autorizadas sin cerrar, pero no lo impide.

## Estados

### Requisición (`requisitions.status`)

| Valor              | Significado                                     |
| ------------------ | ----------------------------------------------- |
| `draft`            | Borrador; el solicitante la está llenando       |
| `submitted`        | Enviada; espera autorizaciones                  |
| `approved`         | Autorizada por coordinador y gerente            |
| `rejected`         | Rechazada                                       |
| `advance_received` | El solicitante registró el depósito que recibió |
| `closed`           | Comprobada y con saldo liquidado                |
| `cancelled`        | Cancelada                                       |

Mientras está en `submitted`, la etapa en la que va (coordinador o gerente) se sabe por los registros de `approvals` (ver [autorizaciones](#autorizaciones-approvals)). Si alguien la devuelve (`returned`), regresa a `draft` para corregirla.

### Comprobación (`expense_reports.status`)

`draft` → `submitted` → `approved` o `rejected`.

### Autorizaciones (`approvals`)

| Etapa (`stage`)        | Quién la registra                                                    | Cuándo                                                 | Decisiones (`decision`)             |
| ---------------------- | -------------------------------------------------------------------- | ------------------------------------------------------ | ----------------------------------- |
| `coordinator`          | Cualquier coordinador                                                | Al enviarse la requisición                             | `approved`, `rejected` o `returned` |
| `manager`              | Cualquier gerente                                                    | Después del coordinador                                | `approved`, `rejected` o `returned` |
| `deposit_confirmation` | **El solicitante**                                                   | Cuando recibe un depósito del gerente                  | `confirmed`                         |
| `refund`               | **El solicitante** la registra y cualquier gerente la puede rechazar | Cuando regresa el [sobrante](#devolución-del-sobrante) | `registered` o `rejected`           |

La confirmación del depósito equivale al "Pago recibido" del Excel. El solicitante registra el depósito en `payments` (`type` = `advance`, con su comprobante) y su confirmación en `approvals` (`approvable_type` = `payment`). Se hace por cada depósito, porque una requisición puede tener más de uno. Al registrar el primero, la requisición pasa a `advance_received`. No hay opción de «no recibí»: en la práctica siempre se deposita el monto completo, y si llegara a hacer falta otro depósito, se registra aparte.

- Solo se registran depósitos de requisiciones `approved` o `advance_received`, y solo los registra el solicitante, ni siquiera el administrador por otra persona.
- El anticipo nunca se entrega en efectivo: se registra como transferencia o depósito a tarjeta, siempre con su comprobante (PDF o imagen de hasta 10 MB). Se guarda en el disco privado y solo lo abre quien puede ver la requisición. El efectivo solo vale al liquidar el saldo, cuando el empleado regresa el sobrante o DIAPSA le reembolsa.
- Se pueden registrar depósitos que sumen más de lo autorizado; la diferencia se aclara en la comprobación.
- La cuenta de depósito lleva banco, titular y la CLABE o el número de tarjeta; no se piden plaza ni sucursal.

En `approvable_type` se guardan alias cortos (`requisition`, `expense_report`, `payment`) y no el nombre de la clase; están definidos en el morph map de `AppServiceProvider`.

## Cancelación

- **Quién**: el solicitante cancela la suya; el gerente y el administrador, cualquiera. El coordinador no cancela: rechaza o devuelve mientras autoriza.
- **Cuándo**: solo requisiciones enviadas (`submitted`) o autorizadas (`approved`) sin comprobaciones. Un borrador se elimina. Con el depósito registrado el dinero ya salió, así que no se cancela: se comprueba y se cierra el saldo.
- **Motivo**: obligatorio. Se guarda quién la canceló, cuándo y por qué (`cancelled_by`, `cancelled_at`, `cancellation_reason`), y se muestra en la requisición.
- **Vehículos y equipos**: quedan libres para otros viajes, y el equipo que no ha salido se quita del viaje. El que ya se entregó sigue pendiente de devolver; se avisa al cancelar y aparece en los pendientes de Equipos.
- Una requisición cancelada no se reactiva: si el viaje vuelve, se hace una nueva.

## Requisiciones NC

Lo que no tiene factura (fondas, Airbnb…) se paga desde otra cuenta de la empresa, así que va en una requisición aparte, marcada como **NC** (no comprobable). Se guarda en `requisitions.is_deductible`, que es falso en la NC.

- **Cuándo**: al crear la requisición se pregunta «¿Es comprobable?». Un viaje puede llevar dos requisiciones en el mismo proyecto, la comprobable y la NC, o solo una cuando todo es de un tipo.
- **Igual que las demás**: los mismos tipos de gasto, autorizaciones, comprobación, saldo y cierre. Cada una lleva su propio depósito, desde su cuenta.
- **Sin vehículo, gasolina ni equipos**: los aparta la comprobable. La NC no pregunta qué vehículo se lleva, no ofrece el traslado con gasolina y no se le asignan equipos, así que no [ocupa](#vehículos-y-equipos-ocupados) nada en sus fechas.
- **Cambiarla**: mientras es borrador se puede pasar de comprobable a NC y al revés. Al pasarla a NC se le quita el vehículo y, si nadie lo ha revisado, también a quien lo iba a revisar. Si ya tiene partidas de gasolina, primero las quita el solicitante; si tiene equipos asignados, los quita quien administra los equipos. Si el vehículo ya se revisó, la NC se hace en una requisición aparte.
- **Al comprobar**: sus gastos se registran como nota o sin comprobante, con su justificación, igual que cualquier gasto sin factura.
- **Dónde se ve**: la etiqueta «NC» junto al folio en las listas, el detalle, las autorizaciones y comprobaciones por revisar, los depósitos y saldos, el reporte de saldos pendientes y la comprobación. En el PDF el título dice «Requisición de viáticos · NC» o «Comprobación de gastos N · NC».

## Tipos de gasto

Catálogo inicial de `expense_types`. Cada concepto de la requisición corresponde a una columna de la comprobación, por eso es un solo catálogo.

| `code`            | Nombre                     | Concepto en la requisición | Columna en la comprobación | `calculation_method` | Unidad   |
| ----------------- | -------------------------- | -------------------------- | -------------------------- | -------------------- | -------- |
| `fuel`            | Combustibles y lubricantes | Traslado                   | Combustibles y lubricantes | `fuel_by_distance`   | CARGA    |
| `tolls`           | Casetas                    | Peajes                     | Caseta                     | `fixed`              | TICKET   |
| `meals`           | Comida                     | Alimentos (comida y cena)  | Comida                     | `per_person_meals`   | CONSUMO  |
| `breakfast`       | Desayuno                   | Desayunos                  | Desayuno (despensa)        | `per_person_daily`   | DESAYUNO |
| `pantry`          | Despensa                   | Despensa (Airbnb)          | Desayuno (despensa)        | `per_person_daily`   | DÍA      |
| `lodging`         | Hospedaje                  | Hospedaje / Airbnb         | Hospedaje                  | `per_night`          | NOCHE    |
| `materials`       | Materiales                 | Materiales                 | Materiales                 | `fixed`              | ÚNICO    |
| `airfare`         | Boletos de avión           | —                          | Boletos de avión           | `fixed`              | ÚNICO    |
| `bus_fare`        | Boletos de autobús         | —                          | Boleto de autobús          | `fixed`              | ÚNICO    |
| `taxi`            | Taxis                      | —                          | Taxis                      | `fixed`              | ÚNICO    |
| `parking`         | Estacionamiento            | —                          | Estacionamiento            | `fixed`              | ÚNICO    |
| `office_supplies` | Papelería                  | —                          | Papelería                  | `fixed`              | ÚNICO    |
| `courier`         | Mensajería                 | —                          | Mensajería                 | `fixed`              | ÚNICO    |
| `other`           | Otros                      | Renglones libres           | Otros                      | `fixed`              | ÚNICO    |

## Cálculo de cada partida

### `fuel_by_distance` (traslado)

```
litros_consumidos = distance_km ÷ km_per_liter
unit_price        = litros_consumidos × fuel_price_per_liter
amount            = unit_price × quantity        (quantity = número de viajes)
```

Ejemplo: 650 km, 15 km/L, $25.00 por litro, 1 viaje → 43.33 L → $1,083.33.

Solo informativos: km por tanque (`tank_capacity_liters × km_per_liter`) y tanques estimados (`litros_consumidos ÷ tank_capacity_liters`).

### `per_person_meals` (alimentos)

```
quantity = days × meals_per_day
amount   = people_count × unit_price × quantity
```

Ejemplo: 2 personas, 3 días, 2 comidas al día, $170 → 2 × $170 × 6 = $2,040.

### `per_person_daily` (desayuno y despensa)

```
quantity = days
amount   = people_count × unit_price × days
```

Son dos tipos de gasto, y en cada requisición se pide el que aplique: desayuno si se hospedan en hotel y despensa si es Airbnb. Las tarifas están en el catálogo de tarifas: $80 por persona al día para el desayuno y $47.16 para la despensa.

Ejemplo: 4 personas, 7 días de despensa a $47.16 → 4 × $47.16 × 7 = $1,320.48. El Excel daba $1,320.40 porque su tabla de referencia redondeaba distinto; además siempre usaba la columna de 4 personas.

### `per_night` (hospedaje)

```
amount = unit_price × quantity        (quantity = noches)
```

### `fixed` (casetas, materiales y otros)

```
amount = unit_price × quantity
```

### Total de la requisición

`approved_amount` = suma de `requisition_items.amount`. Se fija al autorizarse; los cambios posteriores de tarifas no la modifican.

## Comprobación

- Cada factura o ticket se registra con su tipo de gasto.
- Por cada tipo de gasto se compara:
    - **Presupuesto**: suma de lo pedido en la requisición.
    - **Gastado**: suma de lo comprobado.
    - **Disponible**: presupuesto − gastado. Si es negativo, se excedió.
- Una requisición puede comprobarse en varias partes (`expense_reports.sequence`).
- Solo el solicitante abre las comprobaciones de su requisición; ni siquiera el administrador abre la de otra persona.
- Una factura con el mismo `cfdi_uuid` no puede registrarse dos veces.
- **Proyecto**: el del catálogo «Proyectos» que se eligió en la requisición.
- **Ciudad**: la ciudad del servicio de la requisición (`requisitions.service_location`); la comprobación no la pide de nuevo.

## Saldo y cierre

```
saldo = anticipos (payments.type = advance) − total comprobado
```

| Saldo    | Qué pasa                                                                              | Registro en `payments`         |
| -------- | ------------------------------------------------------------------------------------- | ------------------------------ |
| Positivo | El empleado regresa el sobrante, o se le descuenta de nómina o del siguiente anticipo | `refund` o `payroll_deduction` |
| Negativo | DIAPSA le reembolsa la diferencia                                                     | `reimbursement`                |
| Cero     | Se cierra la requisición                                                              | —                              |

### Devolución del sobrante

- **Quién la registra**: el solicitante, porque él tiene el comprobante. Lo hace en «Liquidación», en el detalle de su requisición, cuando sus comprobaciones ya están resueltas, hay al menos una aprobada y le sobró dinero.
- **Qué captura**: la fecha, cómo lo regresó, la referencia y el comprobante (PDF o imagen de hasta 10 MB). El comprobante es obligatorio salvo en efectivo. El importe no se captura: es todo el sobrante.
- **Revisión**: el gerente revisa el comprobante y que el dinero haya llegado. Si está bien, cierra la requisición; con eso la acepta. Si algo está mal, la rechaza con un motivo.
- **Si se rechaza**: queda en el historial con su motivo, pero ya no cuenta para el saldo ni sale en el PDF. El sobrante vuelve a estar pendiente y el solicitante la registra otra vez. Con la requisición cerrada ya no se puede rechazar.
- **Lo que registra el gerente al cerrar**: el descuento de nómina, el reembolso de DIAPSA y la devolución que el solicitante no haya registrado, por ejemplo si se la entregó en efectivo.
- **Nadie por otro**: ni el administrador registra la devolución de otra persona con esta opción, y nadie rechaza la suya.
- **Avisos**: el solicitante ve en el panel que le falta regresar el sobrante o que se la rechazaron. El gerente ve en «Depósitos y saldos» cuáles tienen una devolución por revisar.

## Políticas (compromisos del solicitante)

### Topes por comida

| Caso                                       | Tope                                          |
| ------------------------------------------ | --------------------------------------------- |
| Comida o cena **con factura**, por persona | $170. Si se excede, se justifica              |
| Comida o cena **sin factura**, por persona | $80, presentando ticket o nota y justificando |

El tope con factura se puede cambiar en el catálogo de tipos de gasto (`cap_per_person`). Al comprobar un gasto de un tipo con tope, se pide para cuántas personas fue; si la factura pasa del tope por el número de personas, se pide justificación. No bloquea.

### Gastos sin factura permitidos

| Duración del viaje | Gastos sin factura permitidos |
| ------------------ | ----------------------------- |
| 1 a 3 días         | Ninguno                       |
| Más de 3 días      | 1 por evento por persona      |
| 10 días o más      | 2 por evento por persona      |

Excepción: lugares donde no es posible obtener factura ni ticket, avisando antes a administración.

### Plazo para comprobar

La comprobación se entrega durante el mes en que termina el viaje, a más tardar su último día. Por ejemplo, un viaje que termina el 27 de noviembre se comprueba a más tardar el 30 de noviembre. La requisición muestra el plazo y avisa cuando ya venció, pero no bloquea: una comprobación tarde se sigue aceptando.

Este plazo sustituye a la tabla del Excel (5 días, 3 días o comprobación diaria según el día del regreso).

El Excel dice "del 23 al 30"; falta confirmar qué pasa con el día 31.

### Otras reglas

- El monto para alimentos es un máximo; lo que no se use sigue siendo de DIAPSA.
- Se comprueba por rubro (gasolina con gasolina, alimentos con alimentos).
- Se prefieren facturas; los tickets o notas sin factura se aceptan solo dentro de los límites anteriores.
- Prohibido comprar con viáticos cerveza, cigarros, artículos personales o comida fuera de lo permitido.
- Si se excede lo entregado y no se comprueba, se descuenta del siguiente anticipo.
- Si no se comprueba en el plazo, se descuenta del siguiente pago de nómina.
- La cantidad autorizada no es limitativa: se puede pedir más con una requisición nueva, justificando con facturas lo ya gastado. El sufijo `_B` de los folios del Excel no se usa.

### Avisos fijos (solo texto)

- Las estimaciones de gasolina suponen una velocidad máxima de 110 km/h; ni DIAPSA ni el seguro responden por velocidades mayores.

## Revisión del vehículo

Cuando una requisición sale en auto, se registra una revisión por cada vehículo que usa: 17 puntos y su [inventario](#inventario-del-vehículo). Tablas: `vehicle_inspections`, `vehicle_inspection_items` y `vehicle_inspection_shots` (ver [base de datos](base-de-datos.md#vehicle_inspections)).

- **Flujo**: el solicitante asigna, por cada vehículo, a un **responsable de la revisión**, que elige de la lista de usuarios activos (cualquiera que ya activó su cuenta, él mismo incluido). El responsable llena los 17 puntos, revisa el inventario y sube las fotos. Mientras no lo haga, la revisión queda **pendiente**.
- **Correo al responsable**: al asignarlo o cambiarlo, el responsable recibe un correo con el vehículo, el folio, el servicio y la fecha de salida, con un botón a la requisición. No se envía si el solicitante se asigna a sí mismo ni si el responsable no cambió. Si el correo falla, la asignación se queda igual.
- **Quién ve y quién cambia**: solo el responsable llena el checklist y puede volver a revisar el vehículo. El responsable ve la requisición aunque no sea suya, y en «Mis requisiciones» le aparecen los vehículos que tiene por revisar. El solicitante puede cambiar de responsable mientras la revisión siga pendiente. Coordinadores, gerentes y administrador la consultan. Las reglas están en `VehicleInspectionPolicy`.
- **Cuándo**: en cualquier momento desde el borrador hasta antes de cerrar: requisiciones `draft`, `submitted`, `approved` o `advance_received`. No se asigna ni se cambia en `rejected`, `cancelled` ni `closed`, ni siquiera el administrador.
- **Qué vehículos**: el que se eligió en los datos del viaje y los de las partidas de gasolina. Hay una revisión por vehículo; si se vuelve a revisar, se edita la misma.
- **Al salir**: al llenar la revisión, el responsable anota el **kilometraje de salida** y el **nivel de combustible** (Reserva, 1/4, 1/2, 3/4 o Lleno) y toma las [fotos del vehículo](#fotos-del-vehículo); todo es obligatorio.
- **En el destino**: el responsable o el solicitante anotan el **kilometraje al llegar al destino** y, cuando emprenden el regreso, el **kilometraje al salir del destino**. La diferencia son los movimientos en el destino (hospedaje, planta, comidas); no se anota cada vuelta. Si se olvidan, el regreso se puede registrar de todos modos y el destino se captura después.
- **Al regresar**: el responsable o el solicitante registran con «Registrar regreso» el **kilometraje de regreso** al punto de partida, el **nivel de combustible** y si el vehículo **regresó con algún daño**; los tres son obligatorios y se pueden corregir. También toma de nuevo las [fotos del vehículo](#fotos-del-vehículo). Si hay daño, se describe y se pueden agregar fotos del daño. El daño se resalta en la requisición, pero no bloquea nada. Si se corrige a «No», se borran la descripción y las fotos del daño.
- **Kilometrajes**: son cuatro por viaje: salida, llegada al destino, salida del destino y regreso. Los tres últimos se registran solo cuando la revisión ya está llena y en los mismos estados de la requisición. Ninguno puede ser menor que el anterior ni mayor que el siguiente ya registrado. La ida, los movimientos en el destino, el regreso y el recorrido total se calculan solos. Son informativos: no cambian el cálculo de gasolina de las partidas.
- **Avisos**: ninguno bloquea. Desde el día de regreso, el responsable y el solicitante ven en el panel y en «Requisiciones» los vehículos sin regreso registrado. Al cerrar la requisición se avisa si falta algún kilometraje del destino o del regreso, porque después ya no se puede registrar. Al anotar el kilometraje de salida se muestra el último registrado del vehículo en su viaje anterior y se avisa si el nuevo es menor.
- **Qué se revisa**: documentos (tarjeta de circulación, póliza de seguro y verificación vigentes), el inventario del vehículo y su estado (14 puntos mecánicos). La ruta planeada ya no se pregunta; las revisiones anteriores conservan esa respuesta hasta que el vehículo se vuelva a revisar. La lista completa está en [base de datos](base-de-datos.md#vehicle_inspection_items).
- **Documentos**: responden a «¿El vehículo lo lleva?» con **Sí** (`ok`), **No** (`needs_attention`) o **No aplica** (`not_applicable`), uno por uno: el botón que marca lo pendiente como Bien no incluye ni los documentos ni el inventario. El comentario es opcional, también cuando la respuesta es No. Un documento vencido se marca como No.
- **El estado del vehículo** se marca como **Bien** (`ok`), **Requiere atención** (`needs_attention`) o **No aplica** (`not_applicable`). El comentario es obligatorio cuando requiere atención y opcional en los demás.
- **Todos los puntos** son obligatorios. Cada punto admite una foto opcional (JPG, PNG o WEBP de hasta 10 MB) que se guarda en el disco privado y solo la abre quien puede ver la requisición. Al cambiar la foto se borra la anterior.
- **No bloquea nada**: la requisición se envía, se autoriza y se comprueba con o sin revisión, y aunque falte algo o haya puntos que requieren atención. Esos puntos se resaltan en la requisición para que el coordinador y el gerente los vean al autorizar.
- **Un solo documento**: el PDF de la requisición agrega al final la revisión de cada vehículo, con los cuatro kilometrajes, el combustible de salida y de regreso, los daños al regresar, el recorrido de cada tramo y el total, los puntos, el inventario, sus comentarios, las fotos de cada punto y las fotos del vehículo: cada toma con la de salida y la de regreso lado a lado y, después, las fotos de daños de cada momento. Si todavía está pendiente o sin responsable, el PDF lo indica.
- **Historial por vehículo**: en «Vehículos», cada vehículo tiene la pestaña «Revisiones» con las revisiones ya llenas de todos sus viajes, la más reciente primero: fecha, folio con enlace a la requisición, quién revisó, kilometrajes de salida y regreso, recorrido, puntos que requirieron atención, artículos que faltaron o estaban en mal estado y daños al regresar. La ven quienes atienden los mantenimientos.

### Fotos del vehículo

Como al contratar un seguro de auto, la revisión pide una foto por toma al salir y otra vez al regresar. Tabla: `vehicle_inspection_shots` (ver [base de datos](base-de-datos.md#vehicle_inspection_shots)).

- **Las tomas**: delantera, posterior, lateral derecha, lateral izquierda, panel (con el vehículo encendido), tablero, cajuela y motor. Cada una tiene su marco con el nombre y cómo tomarla; la siguiente que falta se resalta.
- **Cuándo son obligatorias**: las ocho, la primera vez que se llena la revisión y la primera vez que se registra el regreso. Al corregir, una foto nueva reemplaza a la guardada y borra la anterior; una toma no se puede quitar. Las revisiones y los regresos registrados antes de que se pidieran las fotos no las exigen al corregirse.
- **Daños**: aparte de las tomas, se pueden agregar hasta 6 fotos de daños al salir (los que ya tenía) y hasta 6 al regresar, solo si regresó con daño. Se pueden quitar una por una. Las fotos del daño que se registraban antes, una por regreso, pasaron a ser la primera foto de daños al regresar.
- **Cámara**: en el celular, cada marco abre directamente la cámara trasera; en la computadora se elige el archivo. La foto se ve antes de guardar y la pantalla dice cuántas faltan y cuál sigue.
- **Tamaño**: el navegador reduce cada foto a 1920 px por lado como máximo antes de subirla, también las de los puntos. El servidor acepta JPG, PNG o WEBP de hasta 10 MB. Se suben al guardar, junto con la revisión o el regreso, hasta 20 fotos nuevas a la vez; si son más, la pantalla pide guardar con menos y agregar las demás después.
- **Quién las ve**: se guardan en el disco privado y solo las abre quien puede ver la requisición.
- **Dónde se ven**: en el detalle de la revisión, cada toma con la de salida y la de regreso lado a lado, y en el PDF de la requisición.

## Inventario del vehículo

Lo que lleva cada vehículo: llanta de refacción, gato, extintor… Se revisa en cada viaje para saber en cuál se perdió o se dañó algo. Tablas: `vehicle_items`, `vehicle_item_checks` y `vehicle_item_events` (ver [base de datos](base-de-datos.md#vehicle_items)).

- **Quién**: lo administran quienes atienden los mantenimientos (permiso `manage vehicle maintenances`), en la pestaña «Inventario» de cada vehículo. Quien revisa el vehículo en un viaje solo dice qué lleva y cómo está.
- **Con qué empieza**: todo vehículo nuevo lleva llanta de refacción, gato, llave de cruz, triángulos de seguridad, cables pasacorriente, extintor y botiquín. Después cada uno tiene su propia lista. Antes eran siete puntos fijos del checklist; las revisiones de entonces los conservan.
- **Artículo**: nombre y estado (Bueno, Regular, Malo o Falta) son obligatorios. «Regular» es algo gastado que todavía sirve: no cuenta como problema ni hay que reponerlo; el número de serie y los comentarios, opcionales.
- **Piezas**: si lleva dos llantas, es un solo artículo con dos piezas, «Llanta 1» y «Llanta 2», cada una con su estado, su número de serie y su historial. En la tabla es un solo renglón que se despliega; cerrado muestra un punto por pieza con el color de su estado. Al agregar se indica la cantidad, hasta 20, y se numeran solas; para sumar piezas después, se sube la cantidad al editarlo o se agrega otra vez. Para quitar una, se da de baja. Cambiar el nombre lo cambia en todas, y no puede ser el de otro artículo del vehículo.
- **Al salir**: el responsable de la revisión marca el estado de cada pieza: Bueno, Regular, Malo o Falta. Si algo falta o está malo y antes no, explica qué pasó.
- **Al regresar**: al registrar el regreso se revisa todo lo que salió; lo que ya faltaba al salir no se pregunta. Lo que se perdió o se dañó en el viaje se explica. «Todo regresó como salió» responde todo de una vez.
- **Qué cambia**: lo que se encuentra en la revisión actualiza el inventario y queda en el historial con el viaje. Guardar otra vez la misma respuesta no lo cambia, y corregir la salida de un viaje que ya regresó tampoco.
- **No bloquea nada**: lo que falta o está malo se resalta en la requisición, junto con los puntos que requieren atención, y en «Vehículos» como «por reponer».
- **Reponer y dar de baja**: al reponer un artículo vuelve a quedar «Bueno»; al darlo de baja deja de pedirse en las revisiones. Los dos piden el motivo, igual que cambiar el estado.
- **Historial**: quién hizo cada cambio, cuándo, qué cambió, por qué y en qué viaje. No se edita ni se borra. Un vehículo con historial no se puede borrar; se desactiva.
- **Sin inventario revisado**: si el vehículo salió antes de que existiera el inventario, su regreso no lo pide.

## Mantenimientos

Cada vehículo del catálogo lleva sus servicios programados y su historial de mantenimientos. Tablas: `scheduled_services`, `vehicle_maintenances` y `maintenance_services` (ver [base de datos](base-de-datos.md#scheduled_services)).

- **Quién**: los programan, registran, corrigen y borran el administrador, los gerentes y los coordinadores (permiso `manage vehicle maintenances`), desde «Vehículos» en el menú de Operación. Dar de alta, editar, desactivar o borrar vehículos sigue siendo solo del administrador.
- **Servicios programados**: cada uno dice qué es (cambio de aceite, frenos, llantas…), cada cuántos kilómetros, cada cuántos meses o ambos, y cuándo se hizo por última vez. Cada servicio lleva su propia cuenta.
- **Mantenimiento**: tipo (preventivo o correctivo), fecha, kilometraje y qué se le hizo, obligatorios; taller, costo y una factura o foto, opcionales. El archivo se guarda en el disco privado y uno nuevo reemplaza al anterior.
- **Cuándo toca**: se calcula desde el mantenimiento más reciente en el que se marcó el servicio; si no hay, o si es anterior, desde la última vez que se anotó al programarlo. Corregir o borrar un mantenimiento vuelve a calcularlo.
- **Kilometraje actual**: el mayor entre la última lectura de un viaje (la más reciente de los cuatro kilometrajes), el del último mantenimiento y el que se anotó al programar los servicios.
- **Avisos**: cuando faltan 15 días o 500 km, y cuando ya venció: se llegó al kilometraje o pasó la fecha, lo que se cumpla primero. Se ven en el panel de quienes atienden los mantenimientos, en «Vehículos», en la pantalla de mantenimientos y al elegir el vehículo de una partida de traslado. No bloquean nada. En el panel y en «Vehículos» no se avisa de los vehículos inactivos.
- **Correo**: cada día a las 8:00 se revisan los vehículos activos y se escribe a quienes atienden los mantenimientos (administrador, gerentes y coordinadores) y ya activaron su cuenta. Cada servicio se avisa una vez cuando está por vencer y otra cuando vence; al registrarlo, vuelve a empezar. Si el correo no se pudo enviar a nadie, se intenta al día siguiente. Lo envía `php artisan vehicles:notify-due-services`, que necesita el programador de tareas de Laravel (`php artisan schedule:run` cada minuto) y un servidor de correo configurado.
- **Borrar**: al borrar un servicio programado, sus mantenimientos se quedan en el historial. Un vehículo con mantenimientos no se puede borrar; se desactiva.

## Seguro y verificación

Cada vehículo guarda cuándo vence su seguro y su verificación (`vehicles.insurance_expires_on` y `vehicles.verification_expires_on`). La fecha es el último día en que el documento vale.

- **Quién**: los captura el administrador al dar de alta o editar el vehículo. El seguro es obligatorio; la verificación, opcional. A los vehículos que ya existían se les pide el seguro la próxima vez que se editen.
- **Avisos**: cuando faltan 15 días o menos, y cuando ya venció (desde el día siguiente a la fecha). El día en que vence todavía cuenta como «vence hoy». Se ven en «Vehículos» y en el panel de quienes atienden los vehículos (administrador, gerentes y coordinadores). No bloquean nada ni se avisa de los vehículos inactivos.
- **Correo**: cada día a las 8:00 se escribe a esas mismas personas, si ya activaron su cuenta. Cada documento se avisa una vez cuando está por vencer y otra cuando vence; al cambiar la fecha, vuelve a empezar. Si el correo no se pudo enviar a nadie, se intenta al día siguiente. Lo envía `php artisan vehicles:notify-expiring-documents`, con el programador de tareas, igual que el de [mantenimientos](#mantenimientos).

## Vehículos y equipos ocupados

Para que dos viajes no cuenten con lo mismo, al **enviar** una requisición sus vehículos y equipos quedan ocupados en las fechas del viaje.

- **Qué vehículo se lleva**: se pregunta en los datos del viaje (`requisitions.vehicle_id`), aunque no se pida gasolina. Los vehículos de las partidas de gasolina también cuentan.
- **Quién se lo queda**: el que envía primero. Los borradores no apartan nada. Si alguien más lo quiere en esas fechas, no lo puede elegir; si ya lo tenía en su borrador, no puede enviarlo hasta elegir otro o cambiar las fechas. Ve quién lo tiene y hasta cuándo.
- **Qué días**: del inicio al fin del viaje, los dos completos. Quien sale el mismo día en que otro regresa no lo puede pedir, salvo que ya se haya registrado el regreso.
- **Cuándo se libera**: al terminar las fechas, al registrar el regreso del vehículo o recibir el equipo, o si la requisición se rechaza, se cancela, se cierra o se devuelve a borrador. El equipo que ya se entregó sigue con su viaje hasta que se recibe, aunque la requisición se cierre.
- **Si no ha regresado**: si el viaje terminó y no se ha registrado el regreso, quien lo elige ve un aviso en pantalla, pero puede pedirlo. No se manda correo.
- **Dónde se ve**: al elegirlo, en la requisición y en los catálogos de vehículos y de equipos. Lo calcula `ListBookings`; no se guarda en ninguna tabla.

## Equipos

Los equipos de trabajo (ultrasonido, cámaras, alineadores…), lo que incluye cada uno y quién lo tiene. Sustituye al Excel de control de inventario. Tablas: `equipment`, `equipment_items`, `equipment_loans`, `equipment_loan_items` y `equipment_events` (ver [base de datos](base-de-datos.md#equipment)).

- **Quién**: los registran, editan, entregan y reciben el administrador, los gerentes y los coordinadores (permiso `manage equipment`), desde «Equipos» en el menú de Operación. El solicitante solo elige los que se lleva, en su requisición.
- **Equipo**: nombre y descripción, ciudad (una unidad de negocio), lugar (Caja fuerte, Oficina o Maletín) y estado (Bueno, Regular, Malo o Falta) son obligatorios. Además puede llevar marca, modelo, número de serie, en qué ciudad está su maletín, fecha de compra, proveedor, comentarios y la calibración: un PDF o imagen de hasta 10 MB en el disco privado; uno nuevo reemplaza al anterior.
- **Artículos**: lo que incluye el equipo (baterías, cargadores, sensores…). Cada artículo es **una sola pieza** con su **número de serie obligatorio** y único entre los artículos; si la pieza no trae serie, se le pone una etiqueta con un número propio. Así, al entregar, confirmar y recibir se sabe exactamente qué pieza salió, y nadie puede decir que no se llevó una batería que aparece con su serie. Cada uno lleva además su ciudad, su lugar y su estado. Los artículos registrados antes sin serie siguen pudiendo salir, pero aparecen como pendientes de capturarla.
- **Responsable, proyecto y disponibilidad** no se capturan: salen de la requisición con la que se fue el equipo. Está **Disponible**, **En campo** o **No disponible** (inactivo, en mal estado o faltante).
- **Asignar**: el coordinador, el gerente o el administrador (permiso `manage equipment`) asignan los equipos del viaje desde el borrador hasta antes de cerrar la requisición, también en su propio viaje. El solicitante no los elige: ve los que le asignaron. No se pueden asignar los que están en mal estado, los que faltan ni los inactivos. Tampoco los que otro viaje tiene [ocupados](#vehículos-y-equipos-ocupados) en esas fechas.
- **Entregar**: con la requisición ya autorizada, se revisa cómo está el equipo y cada artículo, se corrige lo que haya cambiado desde la última vez y se marca con qué sale. Así, un daño que nadie avisó se detecta antes de salir y no se le carga a quien se lo lleva. Lo que se encuentre dañado o faltante hay que explicarlo. Si el equipo está en mal estado o falta, no se entrega y queda como no disponible. Lo que falta no se puede entregar; lo que está en mal estado se queda, a menos que se marque. Un equipo solo puede estar en un viaje a la vez. Lo que ya se entregó no se puede quitar de la requisición.
- **Confirmar**: quien se lo lleva dice en su cuenta, artículo por artículo, qué recibió; lo que no, lo explica. Solo puede hacerlo esa persona y una sola vez, mientras el equipo está en campo. No bloquea la salida ni la devolución, pero queda pendiente hasta que lo haga.
- **Recibir**: al regresar se anota cómo viene el equipo y cada artículo que salió con él. Si algo viene en mal estado o falta, hay que explicarlo. El catálogo se queda con el estado en que regresó. Se puede recibir aunque la requisición ya esté cerrada.
- **Nadie entrega ni recibe los equipos de su propio viaje**, ni siquiera el administrador. Las reglas están en `EquipmentLoanPolicy`.
- **No bloquea el cierre**: al cerrar la requisición se avisa qué equipos no han regresado.
- **En el PDF**: la requisición agrega al final el anexo «Equipo del viaje», con cada equipo, quién lo entregó y lo recibió, y sus artículos. Antes de entregarlo se listan los que incluye según su catálogo; ya entregado, los que salieron, con su estado al salir, si quien lo llevó los recibió y cómo regresaron.
- **Revisar el inventario**: se busca el equipo y cada artículo donde se guarda y se anota cómo está; lo que esté dañado o falte hay que explicarlo. Toca cada 30 días (`Equipment::ReviewIntervalDays`) a los equipos activos que no están en campo. Entregarlo cuenta como revisión, porque se revisa todo; recibirlo no, porque solo se revisa lo que se llevó.
- **Historial**: cada alta, edición, entrega, devolución, revisión, reposición y baja queda con quién, cuándo, qué decía antes y por qué. Cambiar el estado o el número de serie que ya tenía un artículo, o el estado de un equipo o si está activo, exige un motivo. Nadie puede editar ni borrar el historial.
- **Pendientes**: lo que no ha regresado aunque el viaje ya terminó, las entregas sin confirmar o en las que alguien dice que no recibió algo, lo que falta o está en mal estado con quién lo tuvo por última vez y quién lo reportó, y lo que toca revisar. El Panel muestra cuántos hay.
- **Reponer**: cuando llega la pieza nueva, el artículo vuelve a buen estado con su nuevo número de serie y se explica cómo se repuso.
- **Dar de baja y borrar**: un artículo no se borra, se da de baja con un motivo y conserva su historial. Un equipo solo se puede borrar si se registró por error: sin artículos, salidas ni revisiones; los demás se desactivan. Una unidad de negocio con equipos o artículos, aunque estén dados de baja, no se puede borrar.

## Firmas

Las requisiciones y comprobaciones casi nunca se imprimen, así que la firma es electrónica: en el PDF, cada recuadro de firma dice quién envió o autorizó en el sistema y cuándo. No hay espacio para firmar a mano.

- Cada persona sube la imagen de su firma en **Ajustes → Perfil** (PNG o JPG de hasta 2 MB, de preferencia con fondo transparente). Solo la ve y la cambia esa persona; se guarda en un disco privado.
- La imagen se imprime sobre la línea solo cuando esa persona ya envió o autorizó; mientras no, su recuadro queda vacío.
- Quien no ha subido su firma aparece igual, con su nombre y la fecha en que envió o autorizó.

## Reportes

Desde «Reportes» en el menú de Operación. Se descargan en Excel (.xlsx) con los montos en pesos.

- **Quién**: los gerentes y el administrador (permiso `view reports`).
- **Gasto por proyecto**: por cada proyecto, cuántas requisiciones hubo y cuánto se autorizó, se depositó (solo anticipos) y se comprobó (solo gastos de comprobaciones aprobadas), y la diferencia entre lo autorizado y lo comprobado; también por tipo de gasto. El periodo es por la fecha en que se pidió la requisición (`requested_on`) y, si no se elige, es el mes en curso. Cuentan las requisiciones autorizadas, con depósito o cerradas; las borradores, enviadas, rechazadas y canceladas no.
- **Saldos pendientes**: al día de hoy, las requisiciones sin cerrar que tienen el anticipo depositado o alguna comprobación, con lo depositado, lo comprobado y el saldo. Dice si están sin comprobar, en revisión o listas para cerrar, y marca como vencidas las que siguen sin comprobar después del [plazo](#plazo-para-comprobar). Las que solo esperan el depósito están en «Depósitos y saldos».
