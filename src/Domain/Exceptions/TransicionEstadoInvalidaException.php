<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Exceptions;

class TransicionEstadoInvalidaException extends DominioException
{
    public function codigoHttp(): int
    {
        return 422;
    }
}
