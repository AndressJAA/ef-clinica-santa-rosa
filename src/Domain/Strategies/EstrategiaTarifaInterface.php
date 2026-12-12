<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Strategies;

use ClinicaSantaRosa\Domain\ValueObjects\Dinero;

interface EstrategiaTarifaInterface
{
    public function modalidad(): string;

    public function descripcion(): string;

    public function calcular(Dinero $tarifaBase): Dinero;
}
