# 02. Arquitectura del Sistema, DDD y Principios SOLID

## 1. Arquitectura Monolítica en Capas + MVC + DDD

El sistema implementa una **arquitectura monolítica modular en cuatro capas** combinada con el patrón **MVC** y principios tácticos de **Domain-Driven Design (DDD)**:

1. **Capa de Presentación (`src/Presentation/` y `public/`)**
   - **Controladores MVC / REST:** `CatalogoController`, `PacienteController`, `CitaController`, `ReporteController`.
   - **Enrutamiento y HTTP:** `Router`, `Request`, `JsonResponse`.
   - **Vista:** Interfaz SPA ligera en `public/app.html` y `public/js/app.js` servida desde `public/index.php`.
   - *Responsabilidad:* Traducir peticiones HTTP/JSON en llamadas a los servicios de aplicación y mapear excepciones de dominio a códigos HTTP (`400`, `404`, `409`, `422`).

2. **Capa de Aplicación (`src/Application/Services/`)**
   - **Servicios:** `PacienteService`, `CatalogoClinicoService`, `CitaService`, `ReporteService`.
   - *Responsabilidad:* Orquestar casos de uso, coordinar transacciones (`ejecutarEnTransaccion`), invocar fábricas, repositorios y puertos de notificación sin contener reglas de negocio puras que pertenecen al dominio.

3. **Capa de Dominio (`src/Domain/`)**
   - **Entidades (Lenguaje Ubicuo):** `Paciente`, `Medico`, `Especialidad`, `Cita`.
   - **Objetos de Valor (Value Objects):** `Dni`, `Email`, `IntervaloTiempo`, `Dinero`.
   - **Fábricas y Estrategias:** `CitaFactory`, `EstrategiaTarifaInterface`, `TarifaParticularStrategy`, `TarifaConvenioStrategy`, `TarifaSeguroStrategy`, `ResolvedorEstrategiaTarifa`.
   - **Puertos e Interfaces de Repositorio:** `NotificadorInterface`, `PacienteRepositoryInterface`, `MedicoRepositoryInterface`, `EspecialidadRepositoryInterface`, `CitaRepositoryInterface`, `NotificacionRepositoryInterface`.
   - **Excepciones de Dominio:** `DominioException`, `ValidacionDominioException`, `EntidadNoEncontradaException`, `ConflictoHorarioException`, `TransicionEstadoInvalidaException`.

4. **Capa de Infraestructura (`src/Infrastructure/`)**
   - **Persistencia (Eloquent ORM):** Modelos `EspecialidadModel`, `MedicoModel`, `PacienteModel`, `CitaModel`, `NotificacionCorreoModel` y repositorios concretos `Eloquent*Repository` + `DominioMapper`.
   - **Base de Datos y Auto-Setup:** `ConexionEloquent` (lee Railway env vars o `.env` local) y `Migrator` (crea tablas y datos de prueba al iniciar).
   - **Notificaciones:** `NotificadorCorreoAdapter` (PHPMailer SMTP + persistencia en `notificaciones_correo`).
   - **Composición de Dependencias:** `Container`.

### Justificación del Diseño
Para una clínica ambulatoria regional con despliegue directo en Railway, un **monolito modular en capas con DDD** evita la complejidad operativa de red de los microservicios (latencia, consistencia eventual en reservas concurrentes) y permite ejecutar transacciones ACID locales (`LOCK FOR UPDATE`) sobre el mismo motor MySQL, manteniendo un desacoplamiento total entre el Dominio y el ORM Eloquent.

---

## 2. Principios SOLID Aplicados en el Código

### S — Single Responsibility Principle (Responsabilidad Única)
Cada clase tiene una única razón para cambiar:
- `Dni`, `Email`, `IntervaloTiempo` y `Dinero` encapsulan exclusivamente la validación e invariantes de su tipo de dato.
- `Cita` concentra únicamente las reglas de su ciclo de vida y máquina de estados (`confirmar()`, `atender()`, `cancelar()`, `reprogramar()`).
- `Migrator` se encarga solo del esquema y carga inicial de tablas.
- `CitaController` solo maneja entrada/salida HTTP, delegando la lógica a `CitaService`.

### O — Open/Closed Principle (Abierto/Cerrado)
- El cálculo de tarifas está abierto a extensión y cerrado a modificación mediante `EstrategiaTarifaInterface` y `ResolvedorEstrategiaTarifa`.
- Si la clínica incorpora una nueva modalidad (por ejemplo `TarifaAdultoMayorStrategy` con 30% de descuento), basta crear la clase implementando `EstrategiaTarifaInterface` y registrarla en `ResolvedorEstrategiaTarifa` sin modificar `CitaFactory` ni `CitaService`.

### L — Liskov Substitution Principle (Sustitución de Liskov)
- `TarifaParticularStrategy`, `TarifaConvenioStrategy` y `TarifaSeguroStrategy` son completamente intercambiables bajo el contrato `EstrategiaTarifaInterface`: todas reciben un `Dinero $tarifaBase` y devuelven un objeto `Dinero` válido no negativo.
- Del mismo modo, cualquier subclase de `DominioException` (`ConflictoHorarioException`, `TransicionEstadoInvalidaException`, `EntidadNoEncontradaException`, `ValidacionDominioException`) cumple el contrato `codigoHttp(): int` esperado por `Router`.

### I — Interface Segregation Principle (Segregación de Interfaces)
- En lugar de un repositorio genérico monolítico, los contratos están segregados por agregado y necesidad: `EspecialidadRepositoryInterface`, `MedicoRepositoryInterface`, `PacienteRepositoryInterface`, `CitaRepositoryInterface` y `NotificacionRepositoryInterface`.
- El puerto `NotificadorInterface` expone exclusivamente los eventos clínicos del dominio (`notificarCitaConfirmada`, `notificarCitaReprogramada`, `notificarCitaCancelada`) sin exponer detalles SMTP de `PHPMailer`.

### D — Dependency Inversion Principle (Inversión de Dependencias)
- La capa de Aplicación (`CitaService`, `PacienteService`, `CatalogoClinicoService`, `ReporteService`) y la capa de Dominio (`CitaFactory`) **dependen únicamente de abstracciones** (`CitaRepositoryInterface`, `PacienteRepositoryInterface`, `MedicoRepositoryInterface`, `NotificadorInterface`), nunca de Eloquent ni de PHPMailer directamente.
- En tiempo de ejecución, `Container` inyecta las implementaciones concretas de Infraestructura (`EloquentCitaRepository`, `NotificadorCorreoAdapter`, etc.).
