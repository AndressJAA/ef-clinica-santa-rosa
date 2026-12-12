<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Strategies;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;

final class TarifaParticularStrategy implements EstrategiaTarifaInterface
{
    public function modalidad(): string
    {
        return Cita::MODALIDAD_PARTICULAR;
    }

    public function descripcion(): string
    {
        return 'Tarifa Particular (100% de la tarifa base)';
    }

    public function calcular(Dinero $tarifaBase): Dinero
    {
        return $tarifaBase;
    }
}
