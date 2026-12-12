# 04. Diagramas de Arquitectura, Entidad-Relación y Máquina de Estados

## 1. Diagrama de Arquitectura en Capas + Patrones (DDD + MVC)

```mermaid
flowchart TB
    UI["Frontend SPA (public/app.html + app.js)<br/>HTML5 + TailwindCSS + Fetch API"]

    subgraph Presentacion["Capa de Presentación (MVC / REST)"]
        Router["Router &amp; Request / JsonResponse"]
        Controllers["Controladores: CitaController, PacienteController,<br/>CatalogoController, ReporteController"]
    end

    subgraph Aplicacion["Capa de Aplicación (Casos de Uso)"]
        Services["Servicios: CitaService, PacienteService,<br/>CatalogoClinicoService, ReporteService"]
    end

    subgraph Dominio["Capa de Dominio (DDD y Reglas de Negocio)"]
        Entities["Entidades: Cita, Paciente, Medico, Especialidad"]
        VOs["Objetos de Valor: Dni, Email, IntervaloTiempo, Dinero"]
        Factory["Creacional: CitaFactory"]
        Strategy["Comportamiento: EstrategiaTarifaInterface<br/>(Particular, Convenio, Seguro)"]
        Ports["Puertos: Repositorios + NotificadorInterface"]
    end

    subgraph Infraestructura["Capa de Infraestructura y Persistencia"]
        Eloquent["Eloquent ORM: EloquentCitaRepository,<br/>EloquentPacienteRepository, EloquentMedicoRepository"]
        Adapter["Estructural: NotificadorCorreoAdapter<br/>(PHPMailer SMTP + BD)"]
        Migrator["Auto-Setup: ConexionEloquent + Migrator"]
        DB[("MySQL 8<br/>(Railway / Local)")]
    end

    UI -->|JSON HTTP| Router
    Router --> Controllers
    Controllers --> Services
    Services --> Factory
    Services --> Ports
    Factory --> Entities
    Factory --> Strategy
    Entities --> VOs
    Ports -.->|Implementa| Eloquent
    Ports -.->|Implementa| Adapter
    Eloquent --> DB
    Adapter --> DB
    Migrator --> DB
```

---

## 2. Diagrama Entidad-Relación (Base de Datos MySQL)

```mermaid
erDiagram
    ESPECIALIDADES ||--o{ MEDICOS : "agrupa"
    MEDICOS ||--o{ CITAS : "atiende"
    PACIENTES ||--o{ CITAS : "solicita"
    CITAS ||--o{ NOTIFICACIONES_CORREO : "genera"

    ESPECIALIDADES {
        int id PK
        varchar nombre UK
        varchar descripcion
        decimal tarifa_base
    }

    MEDICOS {
        int id PK
        varchar cmp UK
        varchar nombres
        varchar apellidos
        int especialidad_id FK
        varchar hora_inicio_jornada
        varchar hora_fin_jornada
        tinyint activo
    }

    PACIENTES {
        int id PK
        char dni UK
        varchar nombres
        varchar apellidos
        varchar telefono
        varchar email
        varchar direccion
    }

    CITAS {
        int id PK
        varchar codigo UK
        int paciente_id FK
        int medico_id FK
        datetime fecha_hora_inicio
        datetime fecha_hora_fin
        varchar modalidad_atencion
        decimal tarifa_base
        decimal monto_final
        varchar estado
        text observaciones
        text motivo_cancelacion
    }

    NOTIFICACIONES_CORREO {
        int id PK
        int cita_id FK
        varchar evento
        varchar destinatario_email
        varchar destinatario_nombre
        varchar asunto
        text cuerpo
        varchar estado_envio
        text detalle_error
        datetime enviado_en
    }
```

---

## 3. Diagrama de Máquina de Estados de la Entidad `Cita`

```mermaid
stateDiagram-v2
    [*] --> PENDIENTE: "CitaFactory::crear()"
    PENDIENTE --> CONFIRMADA: "confirmar() + NotificadorCorreoAdapter"
    PENDIENTE --> CANCELADA: "cancelar() + libera bloque + correo"
    CONFIRMADA --> ATENDIDA: "atender() + suma a caja diaria"
    CONFIRMADA --> CANCELADA: "cancelar() + libera bloque + correo"
    ATENDIDA --> [*]: "Estado cerrado (inmutable)"
    CANCELADA --> [*]: "Estado cerrado (inmutable en historial)"
```
