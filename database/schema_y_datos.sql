-- ============================================================================
-- CASO A: CLÍNICA MÉDICA SANTA ROSA DE CHINCHA
-- Script SQL completo (MySQL 8.0+) — Estructura, Restricciones y Datos de Prueba
-- Nota: En la aplicación PHP, Migrator.php ejecuta automáticamente la creación
-- e inserción inicial en el primer arranque (ideal para Railway y local).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `clinica_santa_rosa`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `clinica_santa_rosa`;

-- ----------------------------------------------------------------------------
-- 1. Tabla: especialidades
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `especialidades` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `descripcion` VARCHAR(255) NOT NULL DEFAULT '',
    `tarifa_base` DECIMAL(10, 2) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_especialidades_nombre` (`nombre`),
    CONSTRAINT `chk_especialidad_tarifa_positiva` CHECK (`tarifa_base` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla: medicos
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cmp` VARCHAR(20) NOT NULL,
    `nombres` VARCHAR(100) NOT NULL,
    `apellidos` VARCHAR(100) NOT NULL,
    `especialidad_id` INT UNSIGNED NOT NULL,
    `hora_inicio_jornada` VARCHAR(5) NOT NULL DEFAULT '08:00',
    `hora_fin_jornada` VARCHAR(5) NOT NULL DEFAULT '18:00',
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_medicos_cmp` (`cmp`),
    KEY `idx_medicos_especialidad` (`especialidad_id`),
    CONSTRAINT `fk_medicos_especialidad`
        FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_medico_jornada` CHECK (`hora_inicio_jornada` < `hora_fin_jornada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla: pacientes
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pacientes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `dni` CHAR(8) NOT NULL,
    `nombres` VARCHAR(100) NOT NULL,
    `apellidos` VARCHAR(100) NOT NULL,
    `telefono` VARCHAR(20) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `direccion` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_pacientes_dni` (`dni`),
    CONSTRAINT `chk_paciente_dni_8_digitos` CHECK (`dni` REGEXP '^[0-9]{8}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabla: citas
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `citas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(30) NOT NULL,
    `paciente_id` INT UNSIGNED NOT NULL,
    `medico_id` INT UNSIGNED NOT NULL,
    `fecha_hora_inicio` DATETIME NOT NULL,
    `fecha_hora_fin` DATETIME NOT NULL,
    `modalidad_atencion` VARCHAR(20) NOT NULL,
    `tarifa_base` DECIMAL(10, 2) NOT NULL,
    `monto_final` DECIMAL(10, 2) NOT NULL,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `observaciones` TEXT NULL,
    `motivo_cancelacion` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_citas_codigo` (`codigo`),
    KEY `idx_medico_horario_estado` (`medico_id`, `fecha_hora_inicio`, `estado`),
    KEY `idx_paciente_horario` (`paciente_id`, `fecha_hora_inicio`),
    CONSTRAINT `fk_citas_paciente`
        FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_citas_medico`
        FOREIGN KEY (`medico_id`) REFERENCES `medicos` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_citas_duracion_30_min`
        CHECK (TIMESTAMPDIFF(MINUTE, `fecha_hora_inicio`, `fecha_hora_fin`) = 30),
    CONSTRAINT `chk_citas_modalidad`
        CHECK (`modalidad_atencion` IN ('PARTICULAR', 'CONVENIO', 'SEGURO')),
    CONSTRAINT `chk_citas_estado`
        CHECK (`estado` IN ('PENDIENTE', 'CONFIRMADA', 'ATENDIDA', 'CANCELADA')),
    CONSTRAINT `chk_citas_montos`
        CHECK (`tarifa_base` >= 0 AND `monto_final` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: notificaciones_correo
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notificaciones_correo` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cita_id` INT UNSIGNED NULL,
    `evento` VARCHAR(40) NOT NULL,
    `destinatario_email` VARCHAR(150) NOT NULL,
    `destinatario_nombre` VARCHAR(150) NOT NULL,
    `asunto` VARCHAR(200) NOT NULL,
    `cuerpo` TEXT NOT NULL,
    `estado_envio` VARCHAR(40) NOT NULL,
    `detalle_error` TEXT NULL,
    `enviado_en` DATETIME NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notificaciones_cita` (`cita_id`),
    CONSTRAINT `fk_notificaciones_cita`
        FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_notificacion_evento`
        CHECK (`evento` IN ('CONFIRMACION', 'REPROGRAMACION', 'CANCELACION'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS DE PRUEBA INICIALES
-- ============================================================================

INSERT IGNORE INTO `especialidades` (`id`, `nombre`, `descripcion`, `tarifa_base`) VALUES
(1, 'Medicina General', 'Atención médica primaria, diagnóstico integral y control preventivo.', 60.00),
(2, 'Pediatría', 'Control de crecimiento, desarrollo infantil y atención pediátrica.', 80.00),
(3, 'Cardiología', 'Evaluación cardiovascular, hipertensión y control electrocardiográfico.', 120.00),
(4, 'Ginecología y Obstetricia', 'Salud integral de la mujer y control prenatal.', 100.00),
(5, 'Traumatología', 'Diagnóstico y tratamiento de lesiones óseas, articulares y musculares.', 110.00);

INSERT IGNORE INTO `medicos` (`id`, `cmp`, `nombres`, `apellidos`, `especialidad_id`, `hora_inicio_jornada`, `hora_fin_jornada`, `activo`) VALUES
(1, '045821', 'Carlos Alberto', 'Mendoza Yataco', 1, '08:00', '18:00', 1),
(2, '051290', 'Lucía Fernanda', 'Tasayco Pachas', 2, '08:00', '16:00', 1),
(3, '038914', 'Jorge Luis', 'Almeyda Saravia', 3, '09:00', '18:00', 1),
(4, '062340', 'María Elena', 'Quispe Carbajal', 4, '08:00', '17:00', 1),
(5, '049105', 'Ricardo Andrés', 'Castilla Muñoz', 5, '09:00', '18:00', 1),
(6, '057812', 'Patricia Isabel', 'Huamán Torres', 1, '08:00', '14:00', 1);

INSERT IGNORE INTO `pacientes` (`id`, `dni`, `nombres`, `apellidos`, `telefono`, `email`, `direccion`) VALUES
(1, '72345618', 'Juan Carlos', 'Ramos Magallanes', '956123456', 'juan.ramos@correo.pe', 'Av. Benavides 450, Chincha Alta'),
(2, '45891234', 'Ana Sofía', 'Torres Levano', '956789012', 'ana.torres@correo.pe', 'Calle Lima 218, Chincha Alta'),
(3, '70112233', 'Luis Miguel', 'Pachas Villegas', '944556677', 'luis.pachas@correo.pe', 'Jr. Santo Domingo 120, Pueblo Nuevo, Chincha'),
(4, '41223344', 'Carmen Rosa', 'Félix Napa', '987654321', 'carmen.felix@correo.pe', 'Av. Progreso 890, Sunampe, Chincha');

SET @hoy = CURDATE();
SET @manana = DATE_ADD(CURDATE(), INTERVAL 1 DAY);
SET @codigo_prefijo = DATE_FORMAT(CURDATE(), '%Y%m%d');

INSERT IGNORE INTO `citas`
(`id`, `codigo`, `paciente_id`, `medico_id`, `fecha_hora_inicio`, `fecha_hora_fin`, `modalidad_atencion`, `tarifa_base`, `monto_final`, `estado`, `observaciones`, `motivo_cancelacion`)
VALUES
(1, CONCAT('CIT-', @codigo_prefijo, '-DEMO1'), 1, 1, CONCAT(@hoy, ' 09:00:00'), CONCAT(@hoy, ' 09:30:00'), 'PARTICULAR', 60.00, 60.00, 'ATENDIDA', 'Control de presión arterial y chequeo general.', NULL),
(2, CONCAT('CIT-', @codigo_prefijo, '-DEMO2'), 2, 1, CONCAT(@hoy, ' 09:30:00'), CONCAT(@hoy, ' 10:00:00'), 'CONVENIO', 60.00, 48.00, 'CONFIRMADA', 'Evaluación por cuadro gripal.', NULL),
(3, CONCAT('CIT-', @codigo_prefijo, '-DEMO3'), 3, 1, CONCAT(@hoy, ' 10:00:00'), CONCAT(@hoy, ' 10:30:00'), 'SEGURO', 60.00, 30.00, 'CANCELADA', 'Consulta general.', 'Paciente solicitó cancelar por motivo laboral.'),
(4, CONCAT('CIT-', @codigo_prefijo, '-DEMO4'), 4, 3, CONCAT(@hoy, ' 11:00:00'), CONCAT(@hoy, ' 11:30:00'), 'CONVENIO', 120.00, 96.00, 'PENDIENTE', 'Chequeo cardiológico preventivo.', NULL),
(5, CONCAT('CIT-', @codigo_prefijo, '-DEMO5'), 1, 2, CONCAT(@manana, ' 09:00:00'), CONCAT(@manana, ' 09:30:00'), 'SEGURO', 80.00, 30.00, 'CONFIRMADA', 'Control pediátrico de rutina.', NULL);

INSERT IGNORE INTO `notificaciones_correo`
(`id`, `cita_id`, `evento`, `destinatario_email`, `destinatario_nombre`, `asunto`, `cuerpo`, `estado_envio`, `detalle_error`, `enviado_en`)
VALUES
(1, 2, 'CONFIRMACION', 'ana.torres@correo.pe', 'Ana Sofía Torres Levano',
 CONCAT('Confirmación de Cita CIT-', @codigo_prefijo, '-DEMO2 - Clínica Santa Rosa de Chincha'),
 CONCAT('Estimado(a) Ana Sofía Torres Levano, su cita con Dr(a). Carlos Alberto Mendoza Yataco ha sido CONFIRMADA para el ', @hoy, ' de 09:30 a 10:00. Importe: S/ 48.00 (CONVENIO).'),
 'SIMULADO_LOCAL', NULL, NOW()),
(2, 3, 'CANCELACION', 'luis.pachas@correo.pe', 'Luis Miguel Pachas Villegas',
 CONCAT('Cancelación de Cita CIT-', @codigo_prefijo, '-DEMO3 - Clínica Santa Rosa de Chincha'),
 CONCAT('Estimado(a) Luis Miguel Pachas Villegas, su cita del ', @hoy, ' (10:00 - 10:30) ha sido CANCELADA y el bloque horario fue liberado.'),
 'SIMULADO_LOCAL', NULL, NOW());
