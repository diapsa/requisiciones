# Diagrama de flujo del sistema

Los colores dicen quién lo hace: azul, el solicitante; morado, el coordinador; naranja, el gerente; gris, el administrador, y turquesa, cualquiera de los tres últimos. El rojo es un rechazo y el verde, el cierre. El administrador también puede hacer lo del coordinador y lo del gerente. Las líneas punteadas son opcionales o solo avisan.

```mermaid
flowchart TD
    subgraph ACCESO["1. Usuarios y acceso"]
        A1[Administrador da de alta al usuario<br/>y le asigna un rol] --> A2[Llega la invitación por correo]
        A2 --> A3[El usuario crea su contraseña]
        A3 --> A4[Inicia sesión]
        A4 --> A5[Panel con los pendientes<br/>según su rol]
    end

    subgraph CATALOGOS["2. Catálogos del administrador"]
        C1[Unidades de negocio,<br/>departamentos y proyectos]
        C2[Tipos de gasto y tarifas]
        C3[Cuentas bancarias]
        C4[Vehículos]
    end

    subgraph CONTROL["3. Control de vehículos y equipos"]
        E1[Inventario del vehículo:<br/>qué lleva y en qué estado]
        E2[Mantenimientos y<br/>servicios programados]
        E3[Catálogo de equipos<br/>y sus artículos]
        E4[Revisión de los equipos<br/>cada 30 días]
        E3 --> E4
    end

    subgraph REQUISICION["4. Requisición"]
        R1[Solicitante crea el borrador:<br/>proyecto, fechas, cuenta y vehículo] --> R2[Agrega partidas y el sistema<br/>calcula los importes]
        R2 --> R3[Envía la requisición: su vehículo<br/>y equipos quedan ocupados]
    end

    subgraph AUTORIZACION["5. Autorizaciones"]
        U1{Coordinador:<br/>primera autorización} -->|Autoriza| U2{Gerente:<br/>autorización final}
        U1 -->|Rechaza| U3([Requisición rechazada])
        U2 -->|Rechaza| U3
        U2 -->|Autoriza| U4[Requisición autorizada]
    end

    subgraph DEPOSITO["6. Depósito"]
        D1[Aparece en Depósitos y saldos] --> D2[Gerente deposita<br/>fuera del sistema]
        D2 --> D3[Solicitante registra el depósito<br/>y su comprobante]
    end

    subgraph VEHICULO["7. Vehículo, solo si viaja en auto. No bloquea"]
        V1[Solicitante asigna responsable] --> V2[Revisión de salida: 18 puntos,<br/>inventario, km y combustible]
        V2 --> V3[Km al llegar y al salir<br/>del destino]
        V3 --> V4[Regreso: km, combustible,<br/>inventario y daños]
    end

    subgraph EQUIPO["8. Equipo, solo si lo lleva. No bloquea"]
        Q1[Solicitante elige<br/>los equipos del viaje] --> Q2[Se entrega y se revisa<br/>cómo sale]
        Q2 --> Q3[Solicitante confirma<br/>qué recibió]
        Q3 --> Q4[Se recibe y se revisa<br/>cómo regresó]
    end

    subgraph COMPROBACION["9. Comprobación de gastos"]
        G1[Solicitante captura<br/>facturas XML y tickets] --> G2[El sistema compara autorizado<br/>contra comprobado por rubro]
        G2 --> G3[Envía a revisión]
        G3 --> G4{Coordinador revisa}
        G4 -->|Aprueba| G5{Gerente revisa}
        G4 -->|Rechaza| G6[Comprobación rechazada]
        G5 -->|Rechaza| G6
        G6 -->|Captura una nueva| G1
    end

    subgraph CIERRE["10. Saldo y cierre"]
        S1{Anticipos menos gastos}
        S1 -->|Sobró| S2[Empleado regresa el dinero<br/>o se le descuenta]
        S1 -->|Faltó| S3[DIAPSA reembolsa]
        S1 -->|Cero| S4[Gerente liquida y cierra]
        S2 --> S4
        S3 --> S4
        S4 --> S5([Requisición cerrada])
    end

    subgraph DOCUMENTOS["11. Documentos y reportes"]
        P1[PDF de requisición<br/>y comprobación]
        P2[Reportes en Excel: gasto por<br/>proyecto y saldos pendientes]
    end

    A5 --> R1
    C1 --> R1
    C3 --> R1
    C2 --> R2
    C4 --> R2
    C4 --> E1
    C4 --> E2
    R3 --> U1
    U1 -->|Devuelve| R2
    U2 -->|Devuelve| R2
    U4 --> D1
    R2 -.->|Si hay traslado en vehículo| V1
    R2 -.->|Si lleva equipo| Q1
    E1 -.->|Se revisa en cada viaje| V2
    E3 -.-> Q1
    U4 -.->|Ya se puede entregar| Q2
    D3 --> G1
    U4 -.->|También sin depósito registrado| G1
    G5 -->|Aprueba, falta otra parte| G1
    G5 -->|Aprueba, ya es todo| S1
    V4 -.->|Avisa si faltan kilometrajes| S4
    Q4 -.->|Avisa si no ha regresado| S4
    R3 -.-> P1
    G3 -.-> P1
    S5 -.-> P2

    classDef solicitante fill:#dbeafe,stroke:#1e3a8a,color:#0f172a
    classDef coordinador fill:#ede9fe,stroke:#6d28d9,color:#0f172a
    classDef gerente fill:#ffedd5,stroke:#ea580c,color:#0f172a
    classDef admin fill:#e2e8f0,stroke:#334155,color:#0f172a
    classDef fin fill:#dcfce7,stroke:#15803d,color:#0f172a
    classDef rechazo fill:#fee2e2,stroke:#b91c1c,color:#0f172a
    classDef control fill:#ccfbf1,stroke:#0f766e,color:#0f172a

    class R1,R2,R3,D3,V1,Q1,Q3,G1,G3 solicitante
    class U1,G4 coordinador
    class U2,D2,G5,S4,P2 gerente
    class A1,C1,C2,C3,C4 admin
    class S5 fin
    class U3,G6 rechazo
    class E1,E2,E3,E4,Q2,Q4 control
```
