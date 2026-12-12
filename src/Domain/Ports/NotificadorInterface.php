<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Ports;

use ClinicaSantaRosa\Domain\Entities\Cita;

/**
 * Puerto de salida del Dominio para notificaciones al paciente (DIP).
 */
interface NotificadorInterface
{
    public function notificarCitaConfirmada(Cita $cita): void;

    public function notificarCitaReprogramada(Cita $cita, string $horarioAnterior): void;

    public function notificarCitaCancelada(Cita $cita): void;
}
