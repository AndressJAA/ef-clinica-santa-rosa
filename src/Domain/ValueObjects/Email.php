<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\ValueObjects;

use ClinicaSantaRosa\Domain\Exceptions\ValidacionDominioException;

final class Email
{
    private string $valor;

    public function __construct(string $valor)
    {
        $normalizado = strtolower(trim($valor));
        if ($normalizado === '' || filter_var($normalizado, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidacionDominioException('El correo electrónico proporcionado no es válido.');
        }

        $this->valor = $normalizado;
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
