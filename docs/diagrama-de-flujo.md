# Diagrama de flujo del sistema

Los colores dicen quién lo hace: azul, el solicitante; morado, el coordinador; naranja, el gerente; gris, el administrador, y turquesa, el coordinador, el gerente o el administrador. El rojo es un rechazo o una cancelación y el verde, el cierre. Las líneas punteadas son opcionales o solo avisan.

- El administrador también puede hacer lo del coordinador y lo del gerente, pero nadie autoriza, revisa ni cierra lo propio, ni siquiera él. La excepción es el coordinador, que da también la primera autorización de sus propias requisiciones.
- Una [requisición NC](reglas-de-negocio.md#requisiciones-nc) sigue el mismo camino que la comprobable, pero sin vehículo, gasolina ni equipos.

```mermaid
flowchart TD
    subgraph ACCESO["1. Usuarios y acceso"]
        A1["Administrador da de alta al usuario<br/>y le asigna un rol"] -->|Invitación por correo| A2["El usuario activa su cuenta<br/>y sube su firma"]
        A2 --> A3["Inicia sesión: panel con<br/>los pendientes según su rol"]
    end

    subgraph CATALOGOS["2. Catálogos del administrador"]
        C1["Unidades de negocio,<br/>áreas y proyectos"]
        C2["Tipos de gasto y tarifas"]
        C3["Cuentas bancarias"]
        C4["Vehículos"]
    end

    subgraph CONTROL["3. Control de vehículos y equipos"]
        E1["Inventario del vehículo:<br/>qué lleva y en qué estado"]
        E2["Mantenimientos y servicios programados,<br/>con aviso por correo a las 8:00"]
        E3["Catálogo de equipos<br/>y sus artículos con serie"]
        E4["Revisión de los equipos<br/>cada 30 días"]
        E3 --> E4
    end

    subgraph REQUISICION["4. Requisición"]
        R1["Solicitante crea el borrador:<br/>proyecto, fechas y cuenta"] --> R2{"¿Es comprobable?"}
        R2 -->|Sí| R3["Elige el vehículo que se lleva,<br/>aunque no pida gasolina"]
        R2 -->|No, es NC| R4["Sin vehículo, gasolina ni equipos"]
        R3 --> R5["Agrega o corrige las partidas y<br/>el sistema calcula los importes"]
        R4 --> R5
        R5 --> R6["Envía la requisición: su vehículo y sus<br/>equipos quedan ocupados en esas fechas.<br/>La NC no aparta nada"]
    end

    subgraph AUTORIZACION["5. Autorizaciones"]
        U1{"Coordinador:<br/>primera autorización"} -->|Autoriza| U2{"Gerente:<br/>autorización final"}
        U1 -->|Rechaza| U3(["Requisición rechazada"])
        U2 -->|Rechaza| U3
        U2 -->|Autoriza| U4["Requisición autorizada"]
    end

    subgraph CANCELACION["Cancelación, con motivo"]
        X1["El solicitante cancela la suya, y el gerente<br/>o el administrador, cualquiera. Solo enviada<br/>o autorizada y sin comprobaciones"] --> X2(["Cancelada: libera el<br/>vehículo y los equipos"])
    end

    subgraph DEPOSITO["6. Depósito"]
        D1["Gerente deposita fuera del sistema.<br/>La ve en Depósitos y saldos"] --> D2["Solicitante registra el depósito<br/>y su comprobante"]
    end

    subgraph VEHICULO["7. Vehículo, solo si la comprobable sale en auto. No bloquea"]
        V1["Solicitante asigna quién<br/>revisa el vehículo"] --> V2["El responsable revisa: 18 puntos,<br/>inventario, km y combustible"]
        V2 --> V3["Km al llegar y al salir<br/>del destino"]
        V3 --> V4["Regreso: km, combustible,<br/>inventario y daños"]
    end

    subgraph EQUIPO["8. Equipo, solo en la comprobable. No bloquea"]
        Q1["Coordinador, gerente o administrador<br/>asignan los equipos del viaje"] --> Q2["Los entregan y revisan<br/>cómo sale cada artículo"]
        Q2 --> Q3["Solicitante confirma qué recibió,<br/>artículo por artículo"]
        Q3 --> Q4["Lo reciben y revisan<br/>cómo regresó"]
    end

    subgraph COMPROBACION["9. Comprobación de gastos"]
        G1["Solicitante captura facturas XML,<br/>tickets y notas. En la NC, sin<br/>factura y con justificación"] --> G2["El sistema compara autorizado<br/>contra comprobado por rubro"]
        G2 --> G3["Envía a revisión. Plazo: el fin del mes<br/>en que terminó el viaje. Solo avisa"]
        G3 --> G4{"Coordinador revisa"}
        G4 -->|Aprueba| G5{"Gerente revisa"}
        G4 -->|Rechaza| G6["Comprobación rechazada"]
        G5 -->|Rechaza| G6
        G6 -->|Captura una nueva| G1
    end

    subgraph CIERRE["10. Saldo y cierre"]
        S1{"Gerente revisa el saldo:<br/>anticipos menos comprobado"}
        S1 -->|Sobró| S2["Solicitante regresa el sobrante y registra<br/>la devolución con su comprobante,<br/>o se le descuenta"]
        S1 -->|Faltó| S3["DIAPSA reembolsa"]
        S1 -->|Cero| S4["Gerente registra la<br/>liquidación y cierra"]
        S2 --> S6{"Gerente revisa<br/>la devolución"}
        S6 -->|Rechaza, con motivo| S2
        S6 -->|Llegó bien| S4
        S3 --> S4
        S4 --> S5(["Requisición cerrada"])
    end

    subgraph DOCUMENTOS["11. Documentos y reportes"]
        P1["PDF de requisición y comprobación,<br/>con las firmas"]
        P2["Gerente o administrador: reportes en Excel,<br/>gasto por proyecto y saldos pendientes"]
    end

    A3 --> R1
    C1 --> R1
    C3 --> R1
    C2 --> R5
    C4 --> R3
    C4 --> E1
    C4 --> E2
    R6 --> U1
    U1 -->|Devuelve| R5
    U2 -->|Devuelve| R5
    U4 --> D1
    R6 -.->|Si el viaje no va| X1
    U4 -.->|Si el viaje no va| X1
    R3 -.->|Si sale en auto| V1
    R3 -.->|Si lleva equipo| Q1
    E1 -.->|Se revisa en cada viaje| V2
    E3 -.-> Q1
    U4 -.->|Ya se puede entregar| Q2
    D2 --> G1
    U4 -.->|También sin depósito registrado| G1
    G5 -->|Aprueba, falta otra parte| G1
    G5 -->|Aprueba, ya es todo| S1
    V4 -.->|Avisa si faltan kilometrajes| S4
    Q4 -.->|Avisa si no ha regresado| S4
    R6 -.-> P1
    G3 -.-> P1
    S5 -.-> P2

    classDef solicitante fill:#dbeafe,stroke:#1e3a8a,color:#0f172a
    classDef coordinador fill:#ede9fe,stroke:#6d28d9,color:#0f172a
    classDef gerente fill:#ffedd5,stroke:#ea580c,color:#0f172a
    classDef admin fill:#e2e8f0,stroke:#334155,color:#0f172a
    classDef fin fill:#dcfce7,stroke:#15803d,color:#0f172a
    classDef rechazo fill:#fee2e2,stroke:#b91c1c,color:#0f172a
    classDef control fill:#ccfbf1,stroke:#0f766e,color:#0f172a

    class A2,A3,R1,R2,R3,R4,R5,R6,D2,V1,V2,V3,V4,Q3,G1,G3,S2 solicitante
    class U1,G4 coordinador
    class U2,U4,D1,G5,S1,S4,S6,P2 gerente
    class A1,C1,C2,C3,C4 admin
    class S5 fin
    class U3,G6,X2 rechazo
    class E1,E2,E3,E4,Q1,Q2,Q4 control
```
