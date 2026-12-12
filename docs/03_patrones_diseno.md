# 03. Patrones de Diseño Aplicados

El sistema incorpora tres patrones de diseño clásicos (GoF) integrados de manera explícita en la arquitectura DDD y conectados con la API RESTful.

---

## 1. Patrón Creacional: Factory (`CitaFactory`)

- **Ubicación:** `src/Domain/Factories/CitaFactory.php`
- **Problema que resuelve:** Crear una `Cita` requiere coordinar varias reglas de negocio previas a la persistencia: verificar que el `Medico` esté activo, comprobar que el `IntervaloTiempo` de 30 minutos pertenezca a su jornada laboral, resolver la estrategia de tarifa según la modalidad de atención, calcular el monto exacto, generar un código único (`CIT-YYYYMMDD-XXXXX`) y garantizar que toda cita nazca estrictamente en estado `PENDIENTE`.
- **Justificación:** Si los controladores o servicios instanciaran `new Cita(...)` directamente, duplicarían validaciones y podrían crear citas con estado inicial inválido (por ejemplo `CONFIRMADA` o `ATENDIDA` sin pasar por el flujo) o con tarifas inconsistentes.
- **Implementación:**
  - `CitaFactory::crear(Paciente $paciente, Medico $medico, IntervaloTiempo $intervalo, string $modalidadAtencion, ?string $observaciones = null): Cita`
  - Colabora con `ResolvedorEstrategiaTarifa` para determinar la `tarifaBase` y el `montoFinal` exacto.

---

## 2. Patrón Estructural: Adapter (`NotificadorCorreoAdapter`)

- **Ubicación:**
  - Puerto (Interfaz del Dominio): `src/Domain/Ports/NotificadorInterface.php`
  - Adaptador (Infraestructura): `src/Infrastructure/Notifications/NotificadorCorreoAdapter.php`
- **Problema que resuelve:** El dominio y los servicios de aplicación (`CitaService`) necesitan notificar al paciente cuando una cita es confirmada, reprogramada o cancelada, sin acoplarse a librerías externas (`PHPMailer`) ni sufrir fallos si un firewall institucional (como la red universitaria) bloquea puertos SMTP (`587`/`465`).
- **Justificación:** El patrón Adapter desacopla el puerto `NotificadorInterface` de la implementación concreta de mensajería. Además, `NotificadorCorreoAdapter` adapta un comportamiento dual resiliente:
  1. Si existen credenciales SMTP (`SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`), intenta el envío real mediante `PHPMailer` con timeout controlado (`5` segundos).
  2. Independientemente de si el envío fue `ENVIADO_SMTP`, `SIMULADO_LOCAL` o `FALLO_SMTP_REGISTRADO`, persiste siempre el registro completo en la tabla `notificaciones_correo` vía `NotificacionRepositoryInterface`, permitiendo auditar y demostrar las notificaciones al instante desde la interfaz web.

---

## 3. Patrón de Comportamiento: Strategy (`EstrategiaTarifaInterface`)

- **Ubicación:** `src/Domain/Strategies/`
  - Interfaz: `EstrategiaTarifaInterface.php`
  - Estrategias concretas:
    - `TarifaParticularStrategy.php` (100% de la tarifa base)
    - `TarifaConvenioStrategy.php` (20% de descuento sobre la tarifa base)
    - `TarifaSeguroStrategy.php` (monto fijo de `S/ 30.00`)
  - Resolvedor extensible: `ResolvedorEstrategiaTarifa.php`
- **Problema que resuelve:** El importe de una consulta médica varía dinámicamente según la modalidad de atención del paciente. Resolverlo con condicionales `if/elseif` o `switch` dentro de `CitaService` violaría el principio Open/Closed y dificultaría la incorporación de nuevos convenios o planes de seguro.
- **Justificación:** Cada regla de cálculo queda encapsulada en una clase independiente que opera sobre el Value Object `Dinero`, eliminando errores de redondeo flotante y permitiendo agregar nuevas modalidades registrando una nueva estrategia en `ResolvedorEstrategiaTarifa`.

---

## 4. Contrato API RESTful y Códigos de Estado HTTP

| Método | Endpoint | Descripción | Códigos HTTP |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/especialidades` | Lista especialidades y tarifas base | `200` |
| `GET` | `/api/medicos` | Lista médicos (filtro opcional `especialidad_id`) | `200` |
| `GET` | `/api/medicos/{id}/disponibilidad?fecha=YYYY-MM-DD` | Bloques de 30 min libres y ocupados | `200`, `400`, `404` |
| `GET` | `/api/pacientes/dni/{dni}` | Localiza paciente por DNI e incluye historial | `200`, `400`, `404` |
| `POST` | `/api/pacientes` | Registra nuevo paciente | `201`, `400`, `409` |
| `PUT` | `/api/pacientes/{id}` | Actualiza teléfono, correo y dirección | `200`, `400`, `404` |
| `POST` | `/api/citas/cotizar` | Calcula importe exacto previo a confirmar | `200`, `400`, `404` |
| `POST` | `/api/citas` | Reserva cita en estado `PENDIENTE` | `201`, `400`, `404`, `409` |
| `PUT` | `/api/citas/{id}/confirmar` | `PENDIENTE` $\rightarrow$ `CONFIRMADA` + correo | `200`, `404`, `422` |
| `PUT` | `/api/citas/{id}/atender` | `CONFIRMADA` $\rightarrow$ `ATENDIDA` (inmutable) | `200`, `404`, `422` |
| `PUT` | `/api/citas/{id}/reprogramar` | Reprograma verificando nuevo bloque antes | `200`, `400`, `404`, `409`, `422` |
| `DELETE` | `/api/citas/{id}` | Cancelación lógica (conserva historial) + correo | `200`, `404`, `422` |
| `GET` | `/api/notificaciones` | Bandeja de correos enviados | `200` |
| `GET` | `/api/reportes/cierre-dia?medico_id=&fecha=` | Reporte de cierre diario por médico | `200`, `400`, `404` |
