<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Strategies;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;

final class TarifaSeguroStrategy implements EstrategiaTarifaInterface
{
    private const MONTO_FIJO_SOLES = 30.00;

    public function modalidad(): string
    {
        return Cita::MODALIDAD_SEGURO;
    }

    public function descripcion(): string
    {
        return 'Tarifa Seguro (monto fijo de S/ 30.00)';
    }

    public function calcular(Dinero $tarifaBase): Dinero
    {
        return Dinero::desdeFloat(self::MONTO_FIJO_SOLES);
    }
}
