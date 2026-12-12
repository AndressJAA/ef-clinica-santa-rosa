<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Domain\Exceptions;

class EntidadNoEncontradaException extends DominioException
{
    public function codigoHttp(): int
    {
        return 404;
    }
}
