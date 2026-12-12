# Clínica Médica Santa Rosa — Sistema de Gestión de Citas (Caso A)

Sistema web monolítico desarrollado en **PHP 8.2** bajo arquitectura en 4 capas (**DDD, MVC y principios SOLID**) con **Eloquent ORM** y **MySQL**, diseñado para resolver el control de agendas médicas en bloques exactos de 30 minutos, cálculo dinámico de tarifas y trazabilidad del ciclo de vida de citas en la **Clínica Médica Santa Rosa de Chincha**.

---

## Arquitectura y Patrones Implementados

El proyecto sigue una separación estricta de responsabilidades en cuatro capas:

- **`src/Domain/`**: Núcleo de negocio puro sin dependencias de framework.
  - **Entidades:** `Cita`, `Paciente`, `Medico`, `Especialidad`, `Notificacion`.
  - **Value Objects:** `Dni` (validación estricta de 8 dígitos), `IntervaloTiempo` (bloques exactos de 30 minutos).
  - **Patrón Creacional (`Factory`):** `CitaFactory` encapsula la creación de citas válidas en estado inicial `PENDIENTE`, aplicando validación de bloque horario y cálculo tarifario.
  - **Patrón de Comportamiento (`Strategy`):** `EstrategiaTarifaInterface` con `TarifaParticularStrategy` (100% tarifa base), `TarifaConvenioStrategy` (20% de descuento) y `TarifaSeguroStrategy` (copago fijo de S/ 30.00), resueltas mediante `ResolvedorEstrategiaTarifa`.
  - **Contratos de Repositorio:** Interfaces de persistencia (`CitaRepositoryInterface`, `PacienteRepositoryInterface`, `MedicoRepositoryInterface`, etc.) cumpliendo Inversión de Dependencias (DIP).
- **`src/Application/`**: Orquestación de casos de uso y transacciones (`CitaService`, `PacienteService`, `CatalogoClinicoService`, `ReporteService`) y DTOs.
- **`src/Infrastructure/`**:
  - **Persistencia:** Repositorios implementados con **Eloquent ORM** (`illuminate/database`) y control de concurrencia mediante `LOCK FOR UPDATE` para impedir reservas o reprogramaciones solapadas.
  - **Patrón Estructural (`Adapter`):** `NotificadorCorreoAdapter` implementa `NotificadorInterface` del dominio y adapta el envío mediante `PHPMailer` / SMTP y el registro en bandeja de notificaciones.
  - **Migraciones automáticas:** `Migrator` verifica e inicializa el esquema y datos base en MySQL al arrancar.
- **`src/Presentation/`**: Controladores REST (`CitaController`, `PacienteController`, `CatalogoController`, `ReporteController`) y enrutador frontal en `public/index.php`.
- **`public/`**: Interfaz web (`app.html` y `js/app.js`) con cálculo de tarifas en tiempo real, validación visual de disponibilidad e inspector de respuestas HTTP REST.
- **`database/schema_y_datos.sql`**: Script DDL completo con las 5 tablas (`especialidades`, `medicos`, `pacientes`, `citas`, `notificaciones`) y datos iniciales de prueba.
- **`docs/`**: Documentación técnica completa:
  - `01_analisis_requerimientos.md`
  - `02_arquitectura_y_solid.md`
  - `03_patrones_diseno.md`
  - `04_diagramas.md`

---

## Instalación y Ejecución Local

1. Clonar o descomprimir el proyecto en una carpeta local.
2. Copiar `.env.example` a `.env` y configurar las credenciales de MySQL (`MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`).
3. Instalar dependencias con Composer:
   ```bash
   composer install
   ```
4. Iniciar el servidor integrado de PHP:
   ```bash
   php -S localhost:8000 -t public public/index.php
   ```
5. Abrir en el navegador `http://localhost:8000`. *(La base de datos se migra y puebla automáticamente en la primera ejecución, o puede importarse manualmente `database/schema_y_datos.sql`)*.

---

## Despliegue en Vivo y Repositorio

- **Aplicación Web (Render):** https://ef-clinica-santa-rosa.onrender.com
- **Código Fuente (GitHub):** https://github.com/AndressJAA/ef-clinica-santa-rosa

---

## Autor

- **Estudiante:** Andrés Jacobo Almeyda
- **Curso:** Evaluación Final — Caso A (Clínica Médica Santa Rosa)