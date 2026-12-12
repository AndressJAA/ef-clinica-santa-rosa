<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Strategies;

use ClinicaSantaRosa\Domain\Entities\Cita;
use ClinicaSantaRosa\Domain\ValueObjects\Dinero;

final class TarifaConvenioStrategy implements EstrategiaTarifaInterface
{
    private const PORCENTAJE_DESCUENTO = 20.0;

    public function modalidad(): string
    {
        return Cita::MODALIDAD_CONVENIO;
    }

    public function descripcion(): string
    {
        return 'Tarifa Convenio (20% de descuento sobre la tarifa base)';
    }

    public function calcular(Dinero $tarifaBase): Dinero
    {
        return $tarifaBase->aplicarDescuentoPorcentaje(self::PORCENTAJE_DESCUENTO);
    }
}
