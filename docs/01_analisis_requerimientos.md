# 01. Análisis de Requerimientos — Clínica Médica Santa Rosa de Chincha (Caso A)

## 1. Planteamiento del Problema
La **Clínica Médica Santa Rosa de Chincha** gestionaba sus citas ambulatorias mediante registros dispersos y hojas de cálculo, ocasionando problemas operativos críticos:
- **Cruces de horario (doble reserva):** Dos pacientes podían ser agendados en el mismo bloque de 30 minutos con el mismo médico.
- **Errores en el cálculo de tarifas:** Aplicación manual de tarifas según modalidad (`PARTICULAR`, `CONVENIO` o `SEGURO`), generando inconsistencias en caja.
- **Pérdida de trazabilidad de estados:** Citas canceladas que desaparecían del historial o se atendían sin confirmación previa.
- **Falta de notificación oportuna y cierre de caja lento:** Demoras para notificar confirmaciones, reprogramaciones o cancelaciones al paciente y dificultad para conciliar el cierre diario por médico.

El presente sistema web resuelve estos problemas centralizando la gestión clínica en una arquitectura en capas orientada al dominio (DDD) y lista para despliegue en **Railway (PHP 8.2 + MySQL)** y ejecución local.

---

## 2. Actores del Sistema

| Actor | Descripción | Responsabilidades principales |
| :--- | :--- | :--- |
| **Recepcionista / Admisión** | Personal de ventanilla de la clínica. | Buscar pacientes por DNI, registrar nuevos pacientes, actualizar datos de contacto, cotizar tarifas, reservar, confirmar, reprogramar y cancelar citas. |
| **Médico / Personal de Atención** | Profesional de salud por especialidad. | Consultar su agenda de bloques de 30 minutos y registrar la transición de citas `CONFIRMADA` a `ATENDIDA`. |
| **Paciente** | Usuario receptor del servicio médico. | Proporcionar su DNI de 8 dígitos, elegir especialidad/horario/modalidad, recibir el importe exacto previo a confirmar y recibir notificaciones por correo. |
| **Administración / Caja** | Responsable del control financiero diario. | Consultar el Reporte de Cierre del Día por médico y fecha (atendidas, canceladas y monto cobrado) y auditar la bandeja de notificaciones. |

---

## 3. Requerimientos Funcionales (RF)

- **RF-01 — Gestión de Pacientes por DNI:** Permitir localizar pacientes mediante DNI exacto de 8 dígitos (`GET /api/pacientes/dni/{dni}`), registrar nuevos pacientes evitando duplicidad (`POST /api/pacientes`), actualizar teléfono, correo y dirección (`PUT /api/pacientes/{id}`) y consultar su historial completo de citas (`GET /api/pacientes/{id}/citas`).
- **RF-02 — Catálogo de Especialidades y Médicos:** Listar especialidades con su tarifa base (`GET /api/especialidades`), médicos asociados a especialidad (`GET /api/medicos`) y su grilla de disponibilidad en bloques de 30 minutos para una fecha (`GET /api/medicos/{id}/disponibilidad`).
- **RF-03 — Cotización Previa de Tarifa:** Calcular e informar el importe exacto antes de confirmar la reserva según la especialidad del médico y modalidad de atención (`POST /api/citas/cotizar`).
- **RF-04 — Reserva de Cita sin Solapamientos:** Crear una cita de 30 minutos exactos en estado inicial `PENDIENTE` (`POST /api/citas`), rechazando con HTTP `409` cualquier solapamiento con otra cita `PENDIENTE` o `CONFIRMADA` del mismo médico.
- **RF-05 — Máquina de Estados Estricta:** Permitir únicamente transiciones válidas:
  - `PENDIENTE` $\rightarrow$ `CONFIRMADA` (`PUT /api/citas/{id}/confirmar`)
  - `CONFIRMADA` $\rightarrow$ `ATENDIDA` (`PUT /api/citas/{id}/atender`)
  - `PENDIENTE` o `CONFIRMADA` $\rightarrow$ `CANCELADA` (`DELETE /api/citas/{id}`)
  - Las citas `ATENDIDA` o `CANCELADA` quedan cerradas e inmutables en el historial (cualquier intento de modificación retorna HTTP `422`).
- **RF-06 — Reprogramación Segura:** Permitir cambiar fecha/hora o médico en citas `PENDIENTE` o `CONFIRMADA` (`PUT /api/citas/{id}/reprogramar`) verificando primero que el nuevo bloque de 30 minutos esté libre; si está ocupado, conservar intacta la cita original y retornar HTTP `409`.
- **RF-07 — Notificaciones por Correo y Bandeja Web:** Enviar correo al confirmar, reprogramar o cancelar una cita mediante SMTP si existen credenciales o registrando cada correo en la tabla `notificaciones_correo`, visible en la pestaña **Correos Enviados** (`GET /api/notificaciones`).
- **RF-08 — Reporte de Cierre del Día:** Generar el resumen por médico y fecha programada (`GET /api/reportes/cierre-dia`) con total de citas atendidas, total de canceladas y monto total cobrado por las citas atendidas.

---

## 4. Requerimientos No Funcionales (RNF)

- **RNF-01 — Arquitectura y Despliegue:** Backend en PHP 8.2+ con Composer (PSR-4), Eloquent ORM y MySQL, compatible con variables de entorno de Railway (`MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`) y configuración local (`.env`).
- **RNF-02 — Inicialización Automática:** `Migrator.php` crea las tablas y siembra datos iniciales automáticamente al arrancar la aplicación por primera vez.
- **RNF-03 — Integridad Transaccional:** Uso de transacciones InnoDB y bloqueo pesimista (`LOCK FOR UPDATE`) al reservar o reprogramar para prevenir condiciones de carrera.
- **RNF-04 — Interfaz Responsiva:** Frontend limpio en HTML5, TailwindCSS (CDN) y JavaScript (Fetch API) adaptable a escritorio y dispositivos móviles.
- **RNF-05 — Estándares RESTful:** Uso consistente de verbos `GET`, `POST`, `PUT`, `DELETE` y códigos de estado HTTP `200`, `201`, `400`, `404`, `409`, `422` y `500`.

---

## 5. Reglas de Negocio Formales

1. **RN-01 (DNI de 8 dígitos):** Todo paciente se identifica con un DNI único de exactamente 8 dígitos numéricos (`Dni`).
2. **RN-02 (Bloques de 30 minutos):** Toda consulta inicia en `:00` o `:30` y dura exactamente 30 minutos (`IntervaloTiempo`).
3. **RN-03 (No solapamiento):** Un médico no puede tener dos citas en estado `PENDIENTE` o `CONFIRMADA` cuyo intervalo cumpla `inicio_A < fin_B AND fin_A > inicio_B`.
4. **RN-04 (Estados y cierre):** Toda cita nace en `PENDIENTE`. Solo `CONFIRMADA` puede pasar a `ATENDIDA`. Una cita `CANCELADA` libera el bloque horario pero permanece en base de datos. `ATENDIDA` y `CANCELADA` son inmutables.
5. **RN-05 (Cálculo de tarifas):**
   - `PARTICULAR`: $100\%$ de la tarifa base.
   - `CONVENIO`: $20\%$ de descuento sobre la tarifa base ($\text{tarifaBase} \times 0.80$).
   - `SEGURO`: monto fijo de `S/ 30.00`.
6. **RN-06 (Integridad en reprogramación):** Validar disponibilidad del nuevo bloque antes de modificar la cita original; si falla, mantener intacta la cita previa.
7. **RN-07 (Cierre financiero):** Únicamente las citas en estado `ATENDIDA` suman al monto total cobrado en el reporte diario.
