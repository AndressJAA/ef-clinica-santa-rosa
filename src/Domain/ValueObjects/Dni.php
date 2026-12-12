<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\ValueObjects;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;

final class Dni
{
    private string $valor;

    public function __construct(string $valor)
    {
        $limpio = trim($valor);
        if (!preg_match('/^\d{8}$/', $limpio)) {
            throw new ValidacionDominioException('El DNI debe tener exactamente 8 dígitos numéricos.');
        }

        $this->valor = $limpio;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function equals(self $otro): bool
    {
        return $this->valor === $otro->valor;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
