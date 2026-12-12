<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Strategies;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;

final class TarifaOtrosStrategy implements EstrategiaTarifaInterface
{
    public function modalidad(): string
    {
        return Cita::MODALIDAD_OTROS;
    }

    public function descripcion(): string
    {
        return 'Tarifa Otros ';
    }

    public function calcular(Dinero $tarifaBase): Dinero
    {
        return $tarifaBase;
    }
}
